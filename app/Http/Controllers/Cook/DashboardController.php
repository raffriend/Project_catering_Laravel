<?php

namespace App\Http\Controllers\Cook;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderStatusTransitionService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class DashboardController extends Controller
{
    public function index()
    {
        $orders = Order::with(['items.menu', 'items.cateringPackage'])
            ->where('order_type', 'like', 'catering%')
            ->whereIn('status', [Order::STATUS_DIKONFIRMASI, Order::STATUS_DIPROSES])
            ->orderBy('delivery_date')
            ->orderBy('delivery_time')
            ->get();

        $urgentCutoff = Carbon::today()->addDays(4);
        $confirmedCount = $orders->where('status', Order::STATUS_DIKONFIRMASI)->count();
        $processingCount = $orders->where('status', Order::STATUS_DIPROSES)->count();
        $urgentCount = $orders->filter(function ($order) use ($urgentCutoff) {
            return $order->delivery_date && $order->delivery_date->copy()->startOfDay()->lte($urgentCutoff);
        })->count();
        $readyCount = Order::where('order_type', 'like', 'catering%')
            ->where('status', Order::STATUS_SIAP)
            ->count();
        $totalPortions = $orders->sum(fn ($order) => $order->items->sum('quantity'));

        return view('cook.dashboard', compact('orders', 'confirmedCount', 'processingCount', 'urgentCount', 'readyCount', 'totalPortions', 'urgentCutoff'));
    }

    public function updateStatus(Request $request, Order $order, OrderStatusTransitionService $transitionService)
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in([Order::STATUS_DIPROSES, Order::STATUS_SIAP])],
            'note' => 'nullable|string|max:500',
        ]);

        $transitionService->transition(
            $order,
            $validated['status'],
            Auth::user(),
            $validated['note'] ?? 'Status produksi diperbarui oleh bagian dapur.'
        );

        return back()->with('success', "Status memasak pesanan {$order->order_number} berhasil diperbarui.");
    }
}
