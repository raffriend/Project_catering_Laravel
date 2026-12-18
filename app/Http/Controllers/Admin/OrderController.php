<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CateringPackage;
use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\ActivityLogService;
use App\Services\NotificationService;
use App\Services\OrderStatusTransitionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $query = Order::with(['items', 'customer', 'payments'])->latest();

        if ($request->filled('catering_service_type')) {
            $query->where('catering_service_type', $request->catering_service_type);
        }

        if ($request->filled('order_type')) {
            if ($request->order_type === 'catering_paket') {
                $query->where('order_type', 'catering_paket');
            } elseif ($request->order_type === 'catering_custom') {
                $query->where('order_type', 'catering_custom');
            } elseif ($request->order_type === 'catering') {
                $query->where('order_type', 'like', 'catering%');
            }
        }

        if ($request->filled('status')) {
            if ($request->status === Order::STATUS_MENUNGGU_KONFIRMASI) {
                $query->whereIn('status', [Order::STATUS_MENUNGGU_KONFIRMASI, 'masuk']);
            } elseif ($request->status === Order::STATUS_SEDANG_DIANTAR) {
                $query->whereIn('status', [Order::STATUS_SEDANG_DIANTAR, 'dikirim']);
            } else {
                $query->where('status', $request->status);
            }
        }

        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->payment_status);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('customer_phone', 'like', "%{$search}%");
            });
        }

        if ($request->filled('date_from')) {
            $query->whereDate('delivery_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('delivery_date', '<=', $request->date_to);
        }

        $orders = $query->paginate(15)->withQueryString();

        return view('admin.orders.index', compact('orders'));
    }

    public function show(Order $order, OrderStatusTransitionService $transitionService)
    {
        $order->load(['items.menu', 'items.cateringPackage', 'customer', 'payments.verifier', 'promotion', 'statusHistories.changedBy', 'cancellationReviewer']);
        $allowedNextStatuses = $transitionService->getAllowedNextStatuses($order, Auth::user());

        return view('admin.orders.show', compact('order', 'allowedNextStatuses'));
    }

    public function edit(Order $order, OrderStatusTransitionService $transitionService)
    {
        $order->load(['items.menu', 'items.cateringPackage']);
        $packages = CateringPackage::where('is_active', true)->get();
        $menus = Menu::where('is_available', true)->get();
        $allowedNextStatuses = $transitionService->getAllowedNextStatuses($order, Auth::user());

        return view('admin.orders.edit', compact('order', 'packages', 'menus', 'allowedNextStatuses'));
    }

    public function update(Request $request, Order $order, OrderStatusTransitionService $transitionService)
    {
        $allowedStatusValues = array_values(array_unique(array_merge(Order::ALL_STATUSES, [$order->status])));

        $validated = $request->validate([
            'customer_name' => 'required|string|max:255',
            'customer_phone' => 'required|string|max:25',
            'delivery_address' => 'nullable|string|max:500',
            'delivery_date' => 'nullable|date',
            'delivery_time' => 'nullable',
            'status' => ['required', Rule::in($allowedStatusValues)],
            'payment_status' => 'required|in:belum_bayar,dp,lunas',
            'notes' => 'nullable|string|max:1000',
            'status_note' => 'nullable|string|max:500',
            'items' => 'required|array|min:1',
            'items.*.item_name' => 'required|string|max:255',
            'items.*.variant' => 'nullable|string|max:120',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.quantity' => 'required|integer|min:1',
        ], [
            'customer_name.required' => 'Nama pemesan wajib diisi.',
            'items.required' => 'Pesanan harus memiliki minimal satu item.',
        ]);

        return DB::transaction(function () use ($request, $validated, $order, $transitionService) {
            $subtotal = 0;
            $totalQuantity = 0;
            $itemsData = [];

            foreach ($validated['items'] as $item) {
                $qty = (int) $item['quantity'];
                $price = (float) $item['unit_price'];
                $lineSubtotal = $qty * $price;
                $subtotal += $lineSubtotal;
                $totalQuantity += $qty;

                $itemsData[] = [
                    'order_id' => $order->id,
                    'catering_package_id' => $item['catering_package_id'] ?? null,
                    'menu_id' => $item['menu_id'] ?? null,
                    'item_name' => $item['item_name'],
                    'variant' => !empty($item['variant']) ? trim((string) $item['variant']) : null,
                    'unit_price' => $price,
                    'quantity' => $qty,
                    'subtotal' => $lineSubtotal,
                    'notes' => $item['notes'] ?? null,
                ];
            }

            $bonusInfo = $order->bonus_info;
            $discountAmount = 0;

            if ($order->isCatering()) {
                if ($totalQuantity >= 50) {
                    $bonusInfo = 'Gratis 1 Loyang Bolu Panggang Lembut (Promo 50 Box)';
                } else {
                    $bonusInfo = null;
                }
            }

            $finalAmount = max(0, $subtotal - $discountAmount);

            $order->update([
                'customer_name' => $validated['customer_name'],
                'customer_phone' => $validated['customer_phone'],
                'delivery_address' => array_key_exists('delivery_address', $validated) ? $validated['delivery_address'] : $order->delivery_address,
                'delivery_date' => array_key_exists('delivery_date', $validated) ? $validated['delivery_date'] : $order->delivery_date,
                'delivery_time' => array_key_exists('delivery_time', $validated) ? $validated['delivery_time'] : $order->delivery_time,
                'subtotal' => $subtotal,
                'discount_amount' => $discountAmount,
                'total_amount' => $finalAmount,
                'payment_status' => $validated['payment_status'],
                'notes' => array_key_exists('notes', $validated) ? $validated['notes'] : $order->notes,
                'bonus_info' => $bonusInfo,
            ]);

            if ($validated['status'] !== $order->status) {
                $transitionService->transition(
                    $order,
                    $validated['status'],
                    Auth::user(),
                    $validated['status_note'] ?? 'Diperbarui melalui koreksi pesanan.'
                );
            }

            $order->items()->delete();
            foreach ($itemsData as $row) {
                OrderItem::create($row);
            }

            return redirect()->route('admin.orders.show', $order->id)
                ->with('success', "Pesanan {$order->order_number} berhasil diperbarui oleh kasir/manager.");
        });
    }

    public function updateStatus(Request $request, Order $order, OrderStatusTransitionService $transitionService)
    {
        $allowedStatusValues = array_values(array_unique(array_merge(Order::ALL_STATUSES, [$order->status])));

        $validated = $request->validate([
            'status' => ['required', Rule::in($allowedStatusValues)],
            'payment_status' => 'required|in:belum_bayar,dp,lunas',
            'status_note' => 'nullable|string|max:500',
        ]);

        DB::transaction(function () use ($validated, $order, $transitionService) {
            if ($order->payment_status !== $validated['payment_status']) {
                $order->update(['payment_status' => $validated['payment_status']]);
            }

            if ($validated['status'] !== $order->status) {
                $transitionService->transition(
                    $order,
                    $validated['status'],
                    Auth::user(),
                    $validated['status_note'] ?? null
                );
            }
        });

        return back()->with('success', 'Status pesanan ' . $order->order_number . ' berhasil diperbarui.');
    }

    public function reviewCancellation(Request $request, Order $order, OrderStatusTransitionService $transitionService)
    {
        $validated = $request->validate([
            'decision' => 'required|in:approve,reject',
            'review_note' => 'nullable|string|max:500',
        ]);

        return DB::transaction(function () use ($order, $validated, $transitionService) {
            $freshOrder = Order::whereKey($order->getKey())->lockForUpdate()->firstOrFail();

            if ($freshOrder->cancellation_status !== 'pending') {
                return back()->with('error', 'Tidak ada pengajuan pembatalan yang menunggu persetujuan pada pesanan ini.');
            }

            $reviewNote = $validated['review_note'] ?? null;

            if ($validated['decision'] === 'approve') {
                $historyNote = 'Pembatalan pelanggan disetujui' . ($reviewNote ? ': ' . $reviewNote : ($freshOrder->cancellation_reason ? ' (' . $freshOrder->cancellation_reason . ')' : ''));
                $transitionService->transition(
                    $freshOrder,
                    Order::STATUS_DIBATALKAN,
                    Auth::user(),
                    $historyNote
                );

                $freshOrder->update([
                    'cancellation_status' => 'approved',
                    'cancellation_reviewed_by' => Auth::id(),
                    'cancellation_reviewed_at' => now(),
                    'cancellation_review_note' => $reviewNote,
                ]);

                app(ActivityLogService::class)->log(
                    'order.cancellation_approved',
                    "Pengajuan pembatalan pesanan {$freshOrder->order_number} disetujui.",
                    $freshOrder,
                    ['cancellation_status' => 'pending'],
                    ['cancellation_status' => 'approved', 'review_note' => $reviewNote]
                );

                return back()->with('success', "Pengajuan pembatalan pesanan {$freshOrder->order_number} disetujui.");
            }

            $freshOrder->update([
                'cancellation_status' => 'rejected',
                'cancellation_reviewed_by' => Auth::id(),
                'cancellation_reviewed_at' => now(),
                'cancellation_review_note' => $reviewNote,
            ]);

            app(ActivityLogService::class)->log(
                'order.cancellation_rejected',
                "Pengajuan pembatalan pesanan {$freshOrder->order_number} ditolak.",
                $freshOrder,
                ['cancellation_status' => 'pending'],
                ['cancellation_status' => 'rejected', 'review_note' => $reviewNote]
            );

            DB::afterCommit(function () use ($freshOrder) {
                app(NotificationService::class)->notifyCancellationRejected($freshOrder);
            });

            return back()->with('success', "Pengajuan pembatalan pesanan {$freshOrder->order_number} ditolak; pesanan tetap dilanjutkan.");
        });
    }

    public function invoice(Order $order)
    {
        $order->load(['items', 'customer', 'payments', 'promotion']);
        return view('admin.orders.invoice', compact('order'));
    }
}
