<?php

namespace App\Http\Controllers\Delivery;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderStatusTransitionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class DashboardController extends Controller
{
    public function index()
    {
        $orders = Order::with(['items'])
            ->where('order_type', 'like', 'catering%')
            ->where(function ($q) {
                $q->where('metode_penyerahan', Order::DELIVERY_ANTAR)
                    ->orWhereNull('metode_penyerahan');
            })
            ->whereIn('status', [
                Order::STATUS_SIAP,
                Order::STATUS_SEDANG_DIANTAR,
                Order::STATUS_DISERAHKAN,
                'dikirim',
            ])
            ->whereNotNull('delivery_address')
            ->orderBy('delivery_date')
            ->orderBy('delivery_time')
            ->get();

        $pendingDeliveryCount = $orders->where('status', Order::STATUS_SIAP)->count();
        $onDeliveryCount = $orders->whereIn('status', [Order::STATUS_SEDANG_DIANTAR, 'dikirim'])->count();
        $handedOverCount = $orders->where('status', Order::STATUS_DISERAHKAN)->count();

        return view('delivery.dashboard', compact('orders', 'pendingDeliveryCount', 'onDeliveryCount', 'handedOverCount'));
    }

    public function updateStatus(Request $request, Order $order, OrderStatusTransitionService $transitionService)
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in([
                Order::STATUS_SEDANG_DIANTAR,
                Order::STATUS_DISERAHKAN,
                Order::STATUS_SELESAI,
            ])],
            'note' => 'nullable|string|max:500',
        ]);

        $transitionService->transition(
            $order,
            $validated['status'],
            Auth::user(),
            $validated['note'] ?? 'Status pengiriman diperbarui oleh bagian pengiriman.'
        );

        return back()->with('success', "Status pengiriman pesanan {$order->order_number} berhasil diperbarui.");
    }
}
