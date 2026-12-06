<?php

namespace App\Http\Controllers\Instansi;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $orders = Order::with(['items', 'payments'])
            ->where('catering_service_type', 'institution')
            ->where('user_id', Auth::id())
            ->latest()
            ->get();

        $totalOrders = $orders->count();
        $totalPortions = $orders->sum(fn ($order) => $order->items->sum('quantity'));
        $totalBilled = $orders->sum('total_amount');
        $totalPaid = $orders->sum(fn ($order) => $order->totalPaid());

        return view('instansi.dashboard', compact('orders', 'totalOrders', 'totalPortions', 'totalBilled', 'totalPaid'));
    }

    public function requestChange(Request $request, Order $order)
    {
        if ($order->user_id !== Auth::id() || $order->catering_service_type !== 'institution') {
            abort(403, 'Anda tidak memiliki akses ke pesanan instansi ini.');
        }

        $validated = $request->validate([
            'change_note' => 'required|string|max:500',
        ]);

        DB::transaction(function () use ($order, $validated) {
            $timestamp = now()->format('d/m/Y H:i');
            $existingNotes = $order->notes ? $order->notes . "\n" : '';
            $order->update([
                'notes' => $existingNotes . "[Pengajuan Perubahan Instansi - {$timestamp}]: " . $validated['change_note'],
            ]);

            DB::afterCommit(function () use ($order, $validated) {
                app(NotificationService::class)->notifyInstitutionChangeRequested($order, $validated['change_note']);
            });
        });

        return back()->with('success', "Pengajuan perubahan untuk pesanan {$order->order_number} telah dicatat dan menunggu konfirmasi Manager.");
    }
}
