<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\BankAccount;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentMethodSetting;
use App\Models\QrisSetting;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class OrderTrackingController extends Controller
{
    public function index(Request $request, ?string $orderNumber = null)
    {
        // Pengunjung tanpa akun diarahkan ke login
        if (!Auth::check()) {
            return redirect()->guest(route('login'))
                ->with('info', 'Silakan masuk ke akun Anda untuk melacak dan melihat status pesanan Anda.');
        }

        $searchedOrderNumber = strtoupper(trim((string) ($orderNumber ?? $request->query('order_number', ''))));
        $order = null;
        $trackingError = null;

        if ($searchedOrderNumber !== '') {
            if (!Order::isValidOrderNumberFormat($searchedOrderNumber)) {
                $trackingError = 'Format nomor pesanan tidak valid. Gunakan format seperti KA-20261205-000001.';
            } else {
                $order = Order::with(['items', 'promotion', 'payments', 'statusHistories.changedBy'])
                    ->where('order_number', $searchedOrderNumber)
                    ->first();

                if ($order && !Auth::user()->isManager() && $order->user_id !== Auth::id()) {
                    abort(403, 'Anda tidak memiliki hak akses pada pesanan ini.');
                }

                if (!$order) {
                    $trackingError = "Nomor pesanan {$searchedOrderNumber} tidak ditemukan dalam database kami. Silakan periksa kembali nomor pesanan Anda.";
                }
            }
        }

        // Jika user adalah customer dan tidak memasukkan order_number, default ambil pesanan terakhirnya
        if (!$order && $searchedOrderNumber === '' && Auth::user()->isCustomer()) {
            $order = Order::with(['items', 'promotion', 'payments', 'statusHistories.changedBy'])
                ->where('user_id', Auth::id())
                ->latest()
                ->first();
        }

        $bankAccounts = BankAccount::activeList();
        $isCashEnabled = PaymentMethodSetting::isCashEnabled();
        $isQrisEnabled = (bool) QrisSetting::active();

        return view('public.order-tracking', compact(
            'order',
            'searchedOrderNumber',
            'trackingError',
            'bankAccounts',
            'isCashEnabled',
            'isQrisEnabled'
        ));
    }

    public function uploadPayment(Request $request, $orderNumber)
    {
        if (!Auth::check()) {
            return redirect()->route('login')->with('error', 'Silakan login terlebih dahulu untuk mengunggah bukti pembayaran.');
        }

        $order = Order::where('order_number', $orderNumber)->firstOrFail();

        // Validasi kepemilikan pesanan jika bukan manager
        if (!Auth::user()->isManager() && $order->user_id !== Auth::id()) {
            abort(403, 'Anda tidak memiliki hak akses pada pesanan ini.');
        }

        if ($order->payment_status === 'lunas' || in_array(Order::normalizeStatus($order->status), [Order::STATUS_DIBATALKAN, Order::STATUS_DITOLAK], true)) {
            return redirect()->back()->with('error', 'Pesanan ini tidak dapat menerima unggahan pembayaran baru.');
        }

        $method = $request->input('payment_method');

        $validated = $request->validate([
            'amount' => 'nullable|numeric|min:1',
            'payment_method' => 'required|in:transfer,qris,cash',
            'payment_type' => 'required|in:full,dp,pelunasan',
            'proof_image' => [
                Rule::requiredIf(fn () => $method !== 'cash'),
                'nullable',
                'image',
                'mimes:jpeg,png,jpg,webp',
                'max:3072',
            ],
            'notes' => 'nullable|string|max:500',
        ], [
            'amount.numeric' => 'Nominal harus berupa angka.',
            'proof_image.required' => 'Unggah foto struk / bukti transfer Anda.',
            'proof_image.image' => 'File harus berupa gambar.',
            'proof_image.max' => 'Ukuran file bukti maksimal 3MB.',
        ]);

        if ($validated['payment_method'] === 'transfer' && BankAccount::where('is_active', true)->doesntExist()) {
            return redirect()->back()->withInput()->with('error', 'Metode Transfer Bank sedang tidak tersedia.');
        }
        if ($validated['payment_method'] === 'cash' && !PaymentMethodSetting::isCashEnabled()) {
            return redirect()->back()->withInput()->with('error', 'Metode Cash / COD sedang dinonaktifkan.');
        }
        if ($validated['payment_method'] === 'qris' && !QrisSetting::active()) {
            return redirect()->back()->withInput()->with('error', 'Metode QRIS sedang dinonaktifkan.');
        }

        $remaining = $order->remainingPayment();
        if ($validated['payment_type'] === 'dp') {
            $minDp = ceil($remaining * 0.5);
            $submittedAmount = (float) ($validated['amount'] ?? 0);
            if ($submittedAmount < $minDp || $submittedAmount > $remaining) {
                return redirect()->back()->withInput()->with('error', 'Nominal DP harus antara Rp ' . number_format($minDp, 0, ',', '.') . ' hingga Rp ' . number_format($remaining, 0, ',', '.') . '.');
            }
            $enforcedAmount = $submittedAmount;
        } else {
            // Full & pelunasan always enforced from server remaining balance
            $enforcedAmount = $remaining;
        }

        $storedPath = $request->hasFile('proof_image')
            ? Storage::disk('public')->putFile('payments', $request->file('proof_image'))
            : null;

        DB::transaction(function () use ($order, $validated, $storedPath, $enforcedAmount) {
            $freshOrder = Order::whereKey($order->getKey())->lockForUpdate()->firstOrFail();
            $activeQris = $validated['payment_method'] === 'qris' ? QrisSetting::active() : null;

            $existingPending = Payment::where('order_id', $freshOrder->id)
                ->whereIn('status', [Payment::STATUS_WAITING_PAYMENT, Payment::STATUS_REJECTED])
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if ($existingPending) {
                $existingPending->update([
                    'amount' => $enforcedAmount,
                    'payment_method' => $validated['payment_method'],
                    'qris_setting_id' => $activeQris?->id ?? $existingPending->qris_setting_id,
                    'qris_image_snapshot' => $activeQris?->image_path ?? $existingPending->qris_image_snapshot,
                    'payment_type' => $validated['payment_type'],
                    'proof_image' => $storedPath,
                    'status' => Payment::STATUS_WAITING_VERIFICATION,
                    'payment_date' => Carbon::now('Asia/Jakarta'),
                    'notes' => $validated['notes'] ?? $existingPending->notes,
                    'rejection_reason' => null,
                ]);
                $payment = $existingPending;
            } else {
                $payment = Payment::create([
                    'order_id' => $freshOrder->id,
                    'payment_number' => 'PAY-' . date('Ymd') . '-' . strtoupper(Str::random(5)),
                    'amount' => $enforcedAmount,
                    'payment_method' => $validated['payment_method'],
                    'qris_setting_id' => $activeQris?->id,
                    'qris_image_snapshot' => $activeQris?->image_path,
                    'payment_type' => $validated['payment_type'],
                    'proof_image' => $storedPath,
                    'status' => Payment::STATUS_WAITING_VERIFICATION,
                    'payment_date' => Carbon::now('Asia/Jakarta'),
                    'notes' => $validated['notes'] ?? null,
                ]);
            }

            DB::afterCommit(function () use ($freshOrder, $payment) {
                app(NotificationService::class)->notifyPaymentSubmitted($freshOrder, $payment);
            });
        });

        return redirect()->back()
            ->with('success', 'Bukti pembayaran berhasil diunggah! Manager/Kasir akan segera memverifikasi pembayaran Anda.');
    }
}
