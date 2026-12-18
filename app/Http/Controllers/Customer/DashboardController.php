<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Payment;
use App\Models\QrisSetting;
use App\Models\Testimonial;
use App\Services\ActivityLogService;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();

        // Ambil semua pesanan milik user
        $orders = Order::with(['items.menu', 'items.cateringPackage', 'payments', 'promotion', 'statusHistories'])
            ->where('user_id', $user->id)
            ->latest()
            ->paginate(10);

        // Statistik pesanan pelanggan
        $totalOrders = Order::where('user_id', $user->id)->count();
        $processingOrders = Order::where('user_id', $user->id)
            ->whereIn('status', [
                Order::STATUS_MENUNGGU_KONFIRMASI,
                'masuk',
                Order::STATUS_DIKONFIRMASI,
                Order::STATUS_DIPROSES,
                Order::STATUS_SIAP,
                Order::STATUS_SEDANG_DIANTAR,
                'dikirim',
                Order::STATUS_DISERAHKAN,
                Order::STATUS_DIAMBIL_PELANGGAN,
            ])
            ->count();
        $completedOrders = Order::where('user_id', $user->id)
            ->where('status', 'selesai')
            ->count();
        $unpaidOrders = Order::where('user_id', $user->id)
            ->whereIn('payment_status', ['belum_bayar', 'dp'])
            ->count();

        // Ambil testimoni milik user
        $myTestimonials = Testimonial::where('user_id', $user->id)->latest()->get();

        return view('customer.dashboard', compact(
            'user',
            'orders',
            'totalOrders',
            'processingOrders',
            'completedOrders',
            'unpaidOrders',
            'myTestimonials'
        ));
    }

    public function updateProfile(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:25',
            'address' => 'required|string|max:500',
            'password' => 'nullable|string|min:6|confirmed',
        ], [
            'name.required' => 'Nama wajib diisi.',
            'phone.required' => 'Nomor HP/WhatsApp wajib diisi.',
            'address.required' => 'Alamat pengiriman wajib diisi.',
            'password.min' => 'Password minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $userData = [
            'name' => $validated['name'],
            'phone' => $validated['phone'],
            'address' => $validated['address'],
        ];

        if (!empty($validated['password'])) {
            $userData['password'] = Hash::make($validated['password']);
        }

        $user->update($userData);

        // Sinkronisasi dengan tabel customers jika ada
        Customer::updateOrCreate(
            ['user_id' => $user->id],
            [
                'name' => $user->name,
                'phone' => $user->phone,
                'email' => $user->email,
                'address' => $user->address,
            ]
        );

        return back()->with('success', 'Data profil Anda berhasil diperbarui!');
    }

    public function storeTestimonial(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'customer_title' => 'nullable|string|max:100',
            'comment' => 'required|string|min:10|max:1000',
            'photo' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ], [
            'rating.required' => 'Silakan pilih bintang rating (1 - 5).',
            'comment.required' => 'Ulasan / testimoni wajib diisi.',
            'comment.min' => 'Ulasan minimal 10 karakter.',
        ]);

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $fileName = 'TESTI_' . time() . '_' . Str::random(5) . '.' . $request->file('photo')->getClientOriginalExtension();
            $request->file('photo')->move(public_path('uploads/testimonials'), $fileName);
            $photoPath = 'uploads/testimonials/' . $fileName;
        }

        Testimonial::create([
            'user_id' => $user->id,
            'customer_name' => $user->name,
            'customer_title' => $validated['customer_title'] ?: 'Pelanggan CV. Kedai Agung',
            'rating' => $validated['rating'],
            'comment' => $validated['comment'],
            'photo' => $photoPath,
            'is_active' => true,
        ]);

        return back()->with('success', 'Terima kasih atas ulasan & testimoni Anda! Ulasan Anda kini tampil di halaman utama kami.');
    }

    public function destroyTestimonial(Testimonial $testimonial)
    {
        if ($testimonial->user_id !== Auth::id()) {
            abort(403);
        }

        $testimonial->delete();

        return back()->with('success', 'Testimoni Anda berhasil dihapus.');
    }

    /**
     * Pelunasan / Pembayaran sisa tagihan pesanan katering oleh pelanggan
     */
    public function payOrder(Request $request, Order $order)
    {
        if ($order->user_id !== Auth::id()) {
            abort(403, 'Akses pesanan tidak diizinkan.');
        }

        if ($order->payment_status === 'lunas' || in_array(Order::normalizeStatus($order->status), [Order::STATUS_DIBATALKAN, Order::STATUS_DITOLAK], true)) {
            return back()->with('error', 'Pesanan ini tidak dapat menerima unggahan pembayaran baru.');
        }

        $validated = $request->validate([
            'amount' => 'nullable|numeric|min:1',
            'payment_method' => 'required|in:transfer,qris,cash',
            'payment_type' => 'required|in:pelunasan,dp,full',
            'proof_image' => 'required|image|mimes:jpeg,png,jpg,webp|max:3072',
            'notes' => 'nullable|string|max:500',
        ], [
            'proof_image.required' => 'Unggah foto struk / bukti transfer pembayaran.',
            'proof_image.image' => 'File harus berupa gambar.',
        ]);

        $remaining = $order->remainingPayment();
        if ($validated['payment_type'] === 'dp') {
            $minDp = ceil($remaining * 0.5);
            $submittedAmount = (float) ($validated['amount'] ?? 0);
            if ($submittedAmount < $minDp || $submittedAmount > $remaining) {
                return back()->withInput()->with('error', 'Nominal DP harus antara Rp ' . number_format($minDp, 0, ',', '.') . ' hingga Rp ' . number_format($remaining, 0, ',', '.') . '.');
            }
            $enforcedAmount = $submittedAmount;
        } else {
            $enforcedAmount = $remaining;
        }

        $storedPath = Storage::disk('public')->putFile('payments', $request->file('proof_image'));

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

        return back()->with('success', "Bukti {$validated['payment_type']} untuk pesanan {$order->order_number} berhasil dikirim! Menunggu konfirmasi manager/kasir.");
    }

    /**
     * Pengajuan pembatalan pesanan oleh pelanggan (hanya untuk pesanan menunggu konfirmasi).
     */
    public function requestCancellation(Request $request, Order $order)
    {
        if ($order->user_id !== Auth::id()) {
            abort(403, 'Akses pesanan tidak diizinkan.');
        }

        if (Order::normalizeStatus($order->status) !== Order::STATUS_MENUNGGU_KONFIRMASI) {
            $message = 'Pengajuan pembatalan hanya dapat dilakukan untuk pesanan yang masih menunggu konfirmasi.';
            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 422);
            }
            return back()->with('error', $message);
        }

        if ($order->cancellation_status === 'pending') {
            $message = 'Pengajuan pembatalan untuk pesanan ini sudah dikirim dan menunggu persetujuan.';
            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 422);
            }
            return back()->with('error', $message);
        }

        $validated = $request->validate([
            'cancellation_reason' => 'required|string|min:5|max:500',
        ], [
            'cancellation_reason.required' => 'Alasan pembatalan wajib diisi.',
            'cancellation_reason.min' => 'Alasan pembatalan minimal 5 karakter.',
        ]);

        DB::transaction(function () use ($order, $validated) {
            $freshOrder = Order::whereKey($order->getKey())->lockForUpdate()->firstOrFail();
            $previousCancellationStatus = $freshOrder->cancellation_status;

            $freshOrder->update([
                'cancellation_status' => 'pending',
                'cancellation_reason' => $validated['cancellation_reason'],
                'cancellation_requested_at' => Carbon::now(),
                'cancellation_reviewed_by' => null,
                'cancellation_reviewed_at' => null,
                'cancellation_review_note' => null,
            ]);

            app(ActivityLogService::class)->log(
                'order.cancellation_requested',
                "Pelanggan mengajukan pembatalan untuk pesanan {$freshOrder->order_number}.",
                $freshOrder,
                ['cancellation_status' => $previousCancellationStatus],
                [
                    'cancellation_status' => 'pending',
                    'cancellation_reason' => $validated['cancellation_reason'],
                ]
            );

            DB::afterCommit(function () use ($freshOrder) {
                app(NotificationService::class)->notifyCancellationRequested($freshOrder);
            });
        });

        return back()->with('success', "Pengajuan pembatalan untuk pesanan {$order->order_number} telah dikirim dan menunggu persetujuan Owner/Admin/Kasir.");
    }
}

