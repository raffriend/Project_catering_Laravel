<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Services\ActivityLogService;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $query = Payment::with(['order', 'verifier'])->latest();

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
        $pendingCount = Payment::where('status', 'menunggu_konfirmasi')->count();

        return view('admin.payments.index', compact('payments', 'pendingCount'));
    }

    public function show(Payment $payment)
    {
        $payment->load(['order.items', 'order.customer', 'verifier']);
        return view('admin.payments.show', compact('payment'));
    }

    public function verify(Request $request, Payment $payment)
    {
        $validated = $request->validate([
            'status' => 'required|in:diterima,ditolak',
            'notes' => 'nullable|string|max:500',
        ]);

        DB::transaction(function () use ($payment, $validated) {
            $freshPayment = Payment::whereKey($payment->getKey())->lockForUpdate()->firstOrFail();
            $freshOrder = Order::whereKey($freshPayment->order_id)->lockForUpdate()->firstOrFail();
            $previousStatus = $freshPayment->status;

            $freshPayment->update([
                'status' => $validated['status'],
                'verified_by' => Auth::id(),
                'verified_at' => Carbon::now(),
                'notes' => $validated['notes'] ?? $freshPayment->notes,
            ]);

            // Recalculate order's payment_status based on all accepted payments
            $totalPaid = (float) Payment::where('order_id', $freshOrder->id)
                ->where('status', 'diterima')
                ->sum('amount');

            if ($totalPaid >= (float) $freshOrder->total_amount && (float) $freshOrder->total_amount > 0) {
                $freshOrder->update(['payment_status' => 'lunas']);
            } elseif ($totalPaid > 0) {
                $freshOrder->update(['payment_status' => 'dp']);
            } else {
                $freshOrder->update(['payment_status' => 'belum_bayar']);
            }

            app(ActivityLogService::class)->log(
                'payment.verified',
                "Pembayaran {$freshPayment->payment_number} diverifikasi dengan status {$validated['status']}.",
                $freshPayment,
                ['status' => $previousStatus],
                ['status' => $validated['status'], 'amount' => (string) $freshPayment->amount]
            );

            DB::afterCommit(function () use ($freshOrder, $freshPayment, $validated) {
                app(NotificationService::class)->notifyPaymentVerified($freshOrder, $freshPayment, $validated['status']);
            });
        });

        return redirect()->route('admin.payments.index')
            ->with('success', 'Status pembayaran ' . $payment->payment_number . ' berhasil di-' . $validated['status'] . '.');
    }
}

