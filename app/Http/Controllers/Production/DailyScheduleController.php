<?php

namespace App\Http\Controllers\Production;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;

class DailyScheduleController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        // Determine date (default today) and ensure proper format
        $date = $request->query('date')
            ? \Carbon\Carbon::parse($request->query('date'))->toDateString()
            : \Carbon\Carbon::today()->toDateString();

        // Ensure the user has proper role (Owner, Admin, Cook)
        $user = $request->user();
        if (!($user && ($user->isOwner() || $user->isAdmin() || $user->isCook()))) {
            abort(403, 'Akses ditolak.');
        }

        // Fetch orders that are relevant for production: dikonfirmasi, diproses, siap
        $relevantStatuses = [
            Order::STATUS_DIKONFIRMASI,
            Order::STATUS_DIPROSES,
            Order::STATUS_SIAP,
        ];

        $orders = Order::with(['items.menu'])
            ->whereIn('status', $relevantStatuses)
            ->whereDate('delivery_date', $date)
            ->orderBy('delivery_time')
            ->get();

        // Summary counts per status
        $confirmedCount = $orders->where('status', Order::STATUS_DIKONFIRMASI)->count();
        $processingCount = $orders->where('status', Order::STATUS_DIPROSES)->count();
        $readyCount = $orders->where('status', Order::STATUS_SIAP)->count();

        // Total portions across all relevant orders
        $totalPortions = $orders->sum(function ($order) {
            return $order->items->sum('quantity');
        });

        // Aggregate menu quantities
        $menuTotals = [];
        foreach ($orders as $order) {
            foreach ($order->items as $item) {
                $menuName = optional($item->menu)->name ?? 'Tidak Diketahui';
                $menuTotals[$menuName] = ($menuTotals[$menuName] ?? 0) + $item->quantity;
            }
        }

        return view('production.daily_schedule', compact(
            'orders',
            'date',
            'totalPortions',
            'menuTotals',
            'confirmedCount',
            'processingCount',
            'readyCount'
        ));    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(Order $order)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Order $order)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Order $order)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Order $order)
    {
        //
    }
}
