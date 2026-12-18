<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Services\OrderStatusTransitionService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class DashboardController extends Controller
{
    public function index()
    {
        // 1. Bagian Pesanan & Pembayaran (Fungsi Kasir)
        $pendingOrdersCount = Order::whereIn('status', [Order::STATUS_MENUNGGU_KONFIRMASI, 'masuk'])->count();
        $pendingPaymentsCount = Payment::where('status', 'menunggu_konfirmasi')->count();
        $unpaidOrdersCount = Order::whereNotIn('status', [Order::STATUS_DIBATALKAN, Order::STATUS_DITOLAK, Order::STATUS_SELESAI])
            ->whereIn('payment_status', ['belum_bayar', 'dp'])
            ->count();

        $pendingOrdersList = Order::whereIn('status', [Order::STATUS_MENUNGGU_KONFIRMASI, 'masuk'])
            ->orderBy('delivery_date')
            ->latest()
            ->take(10)
            ->get();

        $pendingPaymentsList = Payment::with('order')
            ->where('status', 'menunggu_konfirmasi')
            ->latest()
            ->take(10)
            ->get();

        // 2. Bagian Produksi & Persiapan Pesanan (Fungsi Cook)
        $productionOrders = Order::with(['items.menu', 'items.cateringPackage'])
            ->where('order_type', 'like', 'catering%')
            ->whereIn('status', [Order::STATUS_DIKONFIRMASI, Order::STATUS_DIPROSES])
            ->orderBy('delivery_date')
            ->orderBy('delivery_time')
            ->get();

        $urgentCutoff = Carbon::today()->addDays(4);
        $confirmedCount = $productionOrders->where('status', Order::STATUS_DIKONFIRMASI)->count();
        $processingCount = $productionOrders->where('status', Order::STATUS_DIPROSES)->count();
        $urgentCount = $productionOrders->filter(function ($order) use ($urgentCutoff) {
            return $order->delivery_date && $order->delivery_date->copy()->startOfDay()->lte($urgentCutoff);
        })->count();
        $totalPortions = $productionOrders->sum(fn ($order) => $order->items->sum('quantity'));

        // 3. Bagian Pengantaran & Pengambilan (Fungsi Delivery & Pickup)
        $deliveryOrders = Order::with(['items'])
            ->where('order_type', 'like', 'catering%')
            ->where(function ($q) {
                $q->where(function ($sub) {
                    $sub->where(function ($m) {
                        $m->where('metode_penyerahan', Order::DELIVERY_ANTAR)
                            ->orWhereNull('metode_penyerahan');
                    })->whereIn('status', [
                        Order::STATUS_SIAP,
                        Order::STATUS_SEDANG_DIANTAR,
                        Order::STATUS_DISERAHKAN,
                        'dikirim',
                    ]);
                })->orWhere(function ($sub) {
                    $sub->where('metode_penyerahan', Order::DELIVERY_AMBIL)
                        ->whereIn('status', [
                            Order::STATUS_SIAP,
                            Order::STATUS_DIAMBIL_PELANGGAN,
                        ]);
                });
            })
            ->orderBy('delivery_date')
            ->orderBy('delivery_time')
            ->get();

        $readyForHandoffCount = $deliveryOrders->where('status', Order::STATUS_SIAP)->count();
        $onDeliveryCount = $deliveryOrders->whereIn('status', [Order::STATUS_SEDANG_DIANTAR, 'dikirim'])->count();
        $handedOverCount = $deliveryOrders->whereIn('status', [Order::STATUS_DISERAHKAN, Order::STATUS_DIAMBIL_PELANGGAN])->count();

        return view('employee.dashboard', compact(
            'pendingOrdersCount',
            'pendingPaymentsCount',
            'unpaidOrdersCount',
            'pendingOrdersList',
            'pendingPaymentsList',
            'productionOrders',
            'urgentCutoff',
            'confirmedCount',
            'processingCount',
            'urgentCount',
            'totalPortions',
            'deliveryOrders',
            'readyForHandoffCount',
            'onDeliveryCount',
            'handedOverCount'
        ));
    }

    public function updateStatus(Request $request, Order $order, OrderStatusTransitionService $transitionService)
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in([
                Order::STATUS_DIPROSES,
                Order::STATUS_SIAP,
                Order::STATUS_SEDANG_DIANTAR,
                Order::STATUS_DISERAHKAN,
                Order::STATUS_DIAMBIL_PELANGGAN,
                Order::STATUS_SELESAI,
            ])],
            'note' => 'nullable|string|max:500',
        ]);

        $transitionService->transition(
            $order,
            $validated['status'],
            Auth::user(),
            $validated['note'] ?? 'Status operasional diperbarui oleh Karyawan.'
        );

        return back()->with('success', "Status pesanan {$order->order_number} berhasil diperbarui.");
    }
}
