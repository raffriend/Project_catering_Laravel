<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BankAccount;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentMethodSetting;
use App\Models\QrisSetting;
use App\Services\ActivityLogService;
use App\Services\NotificationService;
use App\Services\OrderStatusTransitionService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $query = Payment::with(['order', 'verifier', 'qrisSetting'])->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('payment_method')) {
            $query->where('payment_method', $request->payment_method);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('payment_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('payment_date', '<=', $request->date_to);
        }

        $payments = $query->paginate(15)->withQueryString();
        $pendingCount = Payment::where('status', Payment::STATUS_WAITING_VERIFICATION)->count();
        $waitingPaymentCount = Payment::where('status', Payment::STATUS_WAITING_PAYMENT)->count();
        $qrisSetting = QrisSetting::latestSetting();
        $activeQris = QrisSetting::active();
        $bankAccounts = BankAccount::orderBy('id')->get();
        $isCashEnabled = PaymentMethodSetting::isCashEnabled();

        return view('admin.payments.index', compact(
            'payments',
            'pendingCount',
            'waitingPaymentCount',
            'qrisSetting',
            'activeQris',
            'bankAccounts',
            'isCashEnabled'
        ));
    }

    public function show(Payment $payment)
    {
        $payment->load(['order.items', 'order.customer', 'verifier', 'qrisSetting']);
        return view('admin.payments.show', compact('payment'));
    }

    public function verify(Request $request, Payment $payment, OrderStatusTransitionService $transitionService)
    {
        $validated = $request->validate([
            'status' => 'required|in:diterima,ditolak',
            'notes' => 'nullable|string|max:500',
            'rejection_reason' => 'nullable|string|max:500',
        ]);

        DB::transaction(function () use ($payment, $validated, $transitionService) {
            $freshPayment = Payment::whereKey($payment->getKey())->lockForUpdate()->firstOrFail();
            $freshOrder = Order::whereKey($freshPayment->order_id)->lockForUpdate()->firstOrFail();
            $previousStatus = $freshPayment->status;

            $isAccepted = $validated['status'] === Payment::STATUS_VERIFIED;
            $rejectionReason = $isAccepted
                ? null
                : (trim((string) ($validated['rejection_reason'] ?? $validated['notes'] ?? '')) ?: 'Bukti pembayaran ditolak. Silakan unggah ulang bukti pembayaran yang jelas dan valid.');

            $freshPayment->update([
                'status' => $validated['status'],
                'verified_by' => Auth::id(),
                'verified_at' => Carbon::now(),
                'notes' => $validated['notes'] ?? $freshPayment->notes,
                'rejection_reason' => $rejectionReason,
            ]);

            // Recalculate order's payment_status based on all accepted payments
            $totalPaid = (float) Payment::where('order_id', $freshOrder->id)
                ->where('status', Payment::STATUS_VERIFIED)
                ->sum('amount');

            if ($totalPaid >= (float) $freshOrder->total_amount && (float) $freshOrder->total_amount > 0) {
                $freshOrder->update(['payment_status' => 'lunas']);
            } elseif ($totalPaid > 0) {
                $freshOrder->update(['payment_status' => 'dp']);
            } else {
                $freshOrder->update(['payment_status' => 'belum_bayar']);
            }

            // When payment is verified, advance order from menunggu_konfirmasi -> dikonfirmasi so it enters production queue
            if ($isAccepted && Order::normalizeStatus($freshOrder->status) === Order::STATUS_MENUNGGU_KONFIRMASI) {
                $transitionService->transition(
                    $freshOrder,
                    Order::STATUS_DIKONFIRMASI,
                    Auth::user(),
                    "Pembayaran {$freshPayment->payment_number} terverifikasi."
                );
            }

            app(ActivityLogService::class)->log(
                'payment.verified',
                "Pembayaran {$freshPayment->payment_number} diverifikasi dengan status {$freshPayment->status_label}.",
                $freshPayment,
                ['status' => $previousStatus],
                [
                    'status' => $validated['status'],
                    'amount' => (string) $freshPayment->amount,
                    'rejection_reason' => $rejectionReason,
                ]
            );

            DB::afterCommit(function () use ($freshOrder, $freshPayment, $validated) {
                app(NotificationService::class)->notifyPaymentVerified($freshOrder, $freshPayment, $validated['status']);
            });
        });

        $label = $validated['status'] === Payment::STATUS_VERIFIED ? 'terverifikasi' : 'ditolak';

        return redirect()->route('admin.payments.index')
            ->with('success', 'Status pembayaran ' . $payment->payment_number . ' berhasil diperbarui menjadi ' . $label . '.');
    }

    public function updateQris(Request $request)
    {
        if (!Auth::user()->isOwner()) {
            abort(403, 'Hanya Manager yang memiliki izin mengubah pengaturan QRIS.');
        }

        $validated = $request->validate([
            'title' => 'nullable|string|max:120',
            'qris_image' => 'required|image|mimes:jpeg,png,jpg,webp|max:2048',
            'is_active' => 'nullable|boolean',
        ], [
            'qris_image.required' => 'Silakan pilih file gambar QRIS terlebih dahulu.',
            'qris_image.image' => 'File QRIS harus berupa gambar yang valid.',
            'qris_image.mimes' => 'Format gambar QRIS harus JPG, JPEG, PNG, atau WEBP.',
            'qris_image.max' => 'Ukuran gambar QRIS maksimal 2MB.',
        ]);

        $storedPath = Storage::disk('public')->putFile('qris', $request->file('qris_image'));
        $isActive = $request->has('is_active') ? $request->boolean('is_active') : true;

        $qris = DB::transaction(function () use ($validated, $storedPath, $isActive) {
            $previous = QrisSetting::latestSetting();

            if ($isActive) {
                QrisSetting::where('is_active', true)->update(['is_active' => false]);
            }

            // Preserve previous QRIS records & files when referenced by existing payments
            $newSetting = QrisSetting::create([
                'title' => !empty($validated['title']) ? $validated['title'] : 'QRIS CV. Kedai Agung',
                'image_path' => $storedPath,
                'is_active' => $isActive,
                'updated_by' => Auth::id(),
            ]);

            if ($previous && $previous->image_path && $previous->image_path !== $storedPath) {
                $isReferenced = Payment::where('qris_setting_id', $previous->id)
                    ->orWhere('qris_image_snapshot', $previous->image_path)
                    ->exists();
                if (!$isReferenced && QrisSetting::where('image_path', $previous->image_path)->where('id', '!=', $previous->id)->doesntExist()) {
                    Storage::disk('public')->delete($previous->image_path);
                }
            }

            app(ActivityLogService::class)->log(
                'qris.updated',
                'Pengaturan QRIS pembayaran diperbarui oleh Manager.',
                $newSetting,
                $previous ? ['image_path' => $previous->image_path, 'is_active' => $previous->is_active] : null,
                ['image_path' => $newSetting->image_path, 'is_active' => $newSetting->is_active]
            );

            return $newSetting;
        });

        return redirect()->route('admin.payments.index')
            ->with('success', "QRIS pembayaran ({$qris->title}) berhasil disimpan dan diperbarui.");
    }

    public function toggleQris(Request $request)
    {
        if (!Auth::user()->isOwner()) {
            abort(403, 'Hanya Manager yang memiliki izin mengubah status QRIS.');
        }

        $qris = QrisSetting::latestSetting();
        if (!$qris) {
            return redirect()->route('admin.payments.index')
                ->with('error', 'Belum ada gambar QRIS yang tersimpan. Silakan unggah QRIS terlebih dahulu.');
        }

        DB::transaction(function () use ($qris) {
            $previousStatus = (bool) $qris->is_active;
            $newStatus = !$previousStatus;

            if ($newStatus) {
                QrisSetting::where('id', '!=', $qris->id)->update(['is_active' => false]);
            }

            $qris->update([
                'is_active' => $newStatus,
                'updated_by' => Auth::id(),
            ]);

            app(ActivityLogService::class)->log(
                'qris.toggled',
                'Status QRIS diubah menjadi ' . ($newStatus ? 'Aktif' : 'Nonaktif') . '.',
                $qris,
                ['is_active' => $previousStatus],
                ['is_active' => $newStatus]
            );
        });

        return redirect()->route('admin.payments.index')
            ->with('success', 'Status QRIS berhasil diubah menjadi ' . ($qris->fresh()->is_active ? 'Aktif' : 'Nonaktif') . '.');
    }

    public function storeBank(Request $request)
    {
        if (!Auth::user()->isOwner()) {
            abort(403, 'Hanya Pemilik yang memiliki izin mengelola rekening bank.');
        }

        $validated = $request->validate([
            'bank_name' => 'required|string|max:80',
            'account_number' => 'required|string|max:60',
            'account_holder' => 'required|string|max:120',
            'is_active' => 'nullable|boolean',
        ], [
            'bank_name.required' => 'Nama bank wajib diisi.',
            'account_number.required' => 'Nomor rekening wajib diisi.',
            'account_holder.required' => 'Nama pemilik rekening wajib diisi.',
        ]);

        $bank = BankAccount::create([
            'bank_name' => trim($validated['bank_name']),
            'account_number' => trim($validated['account_number']),
            'account_holder' => trim($validated['account_holder']),
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
        ]);

        app(ActivityLogService::class)->log(
            'payment.bank_created',
            "Rekening bank {$bank->bank_name} ({$bank->account_number}) ditambahkan oleh Pemilik.",
            $bank
        );

        return redirect()->route('admin.payments.index')
            ->with('success', "Rekening {$bank->bank_name} ({$bank->account_number}) berhasil ditambahkan.");
    }

    public function updateBank(Request $request, BankAccount $bankAccount)
    {
        if (!Auth::user()->isOwner()) {
            abort(403, 'Hanya Pemilik yang memiliki izin mengubah rekening bank.');
        }

        $validated = $request->validate([
            'bank_name' => 'required|string|max:80',
            'account_number' => 'required|string|max:60',
            'account_holder' => 'required|string|max:120',
        ], [
            'bank_name.required' => 'Nama bank wajib diisi.',
            'account_number.required' => 'Nomor rekening wajib diisi.',
            'account_holder.required' => 'Nama pemilik rekening wajib diisi.',
        ]);

        $bankAccount->update([
            'bank_name' => trim($validated['bank_name']),
            'account_number' => trim($validated['account_number']),
            'account_holder' => trim($validated['account_holder']),
        ]);

        app(ActivityLogService::class)->log(
            'payment.bank_updated',
            "Rekening bank {$bankAccount->bank_name} ({$bankAccount->account_number}) diperbarui.",
            $bankAccount
        );

        return redirect()->route('admin.payments.index')
            ->with('success', "Rekening {$bankAccount->bank_name} berhasil diperbarui.");
    }

    public function toggleBank(BankAccount $bankAccount)
    {
        if (!Auth::user()->isOwner()) {
            abort(403, 'Hanya Pemilik yang memiliki izin mengubah status rekening bank.');
        }

        $bankAccount->update(['is_active' => !$bankAccount->is_active]);

        return redirect()->route('admin.payments.index')
            ->with('success', "Rekening {$bankAccount->bank_name} berhasil " . ($bankAccount->is_active ? 'diaktifkan' : 'dinonaktifkan') . '.');
    }

    public function destroyBank(BankAccount $bankAccount)
    {
        if (!Auth::user()->isOwner()) {
            abort(403, 'Hanya Pemilik yang memiliki izin menghapus rekening bank.');
        }

        $label = "{$bankAccount->bank_name} ({$bankAccount->account_number})";
        $bankAccount->delete();

        app(ActivityLogService::class)->log(
            'payment.bank_deleted',
            "Rekening bank {$label} dihapus oleh Pemilik."
        );

        return redirect()->route('admin.payments.index')
            ->with('success', "Rekening {$label} berhasil dihapus.");
    }

    public function toggleCash()
    {
        if (!Auth::user()->isOwner()) {
            abort(403, 'Hanya Pemilik yang memiliki izin mengubah status Cash / COD.');
        }

        $setting = PaymentMethodSetting::firstOrCreate(
            ['method_key' => 'cash'],
            ['label' => 'Cash / COD (Bayar di Tempat)', 'is_active' => true]
        );

        $newStatus = !$setting->is_active;
        $setting->update([
            'is_active' => $newStatus,
            'updated_by' => Auth::id(),
        ]);

        app(ActivityLogService::class)->log(
            'payment.cash_toggled',
            'Status metode Cash / COD diubah menjadi ' . ($newStatus ? 'Aktif' : 'Nonaktif') . '.',
            $setting
        );

        return redirect()->route('admin.payments.index')
            ->with('success', 'Metode pembayaran Cash / COD berhasil ' . ($newStatus ? 'diaktifkan' : 'dinonaktifkan') . '.');
    }
}
