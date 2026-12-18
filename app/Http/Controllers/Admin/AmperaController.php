<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AmperaController extends Controller
{
    public function index(Request $request)
    {
        $query = User::whereIn('role', User::STAFF_ROLES);

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role') && in_array($request->role, User::STAFF_ROLES, true)) {
            $query->where('role', $request->role);
        }

        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->where(function ($q) {
                    $q->where('is_active', true)->orWhereNull('is_active');
                });
            } elseif ($request->status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        $employees = $query->orderBy('role')->orderBy('name')->paginate(10)->withQueryString();

        // Ringkasan statistik karyawan
        $totalEmployees = User::whereIn('role', User::STAFF_ROLES)->count();
        $activeEmployees = User::whereIn('role', User::STAFF_ROLES)
            ->where(function ($q) {
                $q->where('is_active', true)->orWhereNull('is_active');
            })
            ->count();
        $inactiveEmployees = User::whereIn('role', User::STAFF_ROLES)
            ->where('is_active', false)
            ->count();

        $rawRoleCounts = User::whereIn('role', User::STAFF_ROLES)
            ->select('role', DB::raw('COUNT(*) as total'))
            ->groupBy('role')
            ->pluck('total', 'role');

        $roleCounts = [];
        foreach (User::STAFF_ROLES as $roleKey) {
            $roleCounts[$roleKey] = (int) ($rawRoleCounts[$roleKey] ?? 0);
        }

        // Ringkasan beban kerja operasional saat ini dari tabel orders
        $cashierPendingOrders = Order::whereIn('status', [Order::STATUS_MENUNGGU_KONFIRMASI, 'masuk'])->count();
        $cashierUnpaidOrders = Order::whereNotIn('status', [Order::STATUS_DIBATALKAN, Order::STATUS_DITOLAK, Order::STATUS_SELESAI])
            ->whereIn('payment_status', ['belum_bayar', 'dp'])
            ->count();
        $cookConfirmedOrders = Order::where('order_type', 'like', 'catering%')
            ->where('status', Order::STATUS_DIKONFIRMASI)
            ->count();
        $cookProcessingOrders = Order::where('order_type', 'like', 'catering%')
            ->where('status', Order::STATUS_DIPROSES)
            ->count();
        $deliveryReadyOrders = Order::where('order_type', 'like', 'catering%')
            ->where(function ($q) {
                $q->where('metode_penyerahan', Order::DELIVERY_ANTAR)
                    ->orWhereNull('metode_penyerahan');
            })
            ->where('status', Order::STATUS_SIAP)
            ->count();
        $deliveryOnWayOrders = Order::where('order_type', 'like', 'catering%')
            ->where(function ($q) {
                $q->where('metode_penyerahan', Order::DELIVERY_ANTAR)
                    ->orWhereNull('metode_penyerahan');
            })
            ->whereIn('status', [Order::STATUS_SEDANG_DIANTAR, 'dikirim'])
            ->count();

        // Pembagian Tugas Karyawan per Divisi (F-05)
        $divisionStaff = User::whereIn('role', ['employee', 'cashier', 'cook', 'delivery'])
            ->where(function ($q) {
                $q->where('is_active', true)->orWhereNull('is_active');
            })
            ->orderBy('name')
            ->get()
            ->groupBy(fn (User $user) => $user->normalizedRole());

        $cashierPendingPaymentsCount = Payment::where('status', 'menunggu_konfirmasi')->count();

        $cashierTasks = Order::whereNotIn('status', [Order::STATUS_DIBATALKAN, Order::STATUS_DITOLAK, Order::STATUS_SELESAI])
            ->where(function ($q) {
                $q->whereIn('status', [Order::STATUS_MENUNGGU_KONFIRMASI, 'masuk'])
                    ->orWhereIn('payment_status', ['belum_bayar', 'dp']);
            })
            ->orderBy('delivery_date')
            ->latest()
            ->take(5)
            ->get();

        $cookTasks = Order::with('items')
            ->where('order_type', 'like', 'catering%')
            ->whereIn('status', [Order::STATUS_DIKONFIRMASI, Order::STATUS_DIPROSES])
            ->orderBy('delivery_date')
            ->orderBy('delivery_time')
            ->take(5)
            ->get();

        $deliveryTasks = Order::with('items')
            ->where('order_type', 'like', 'catering%')
            ->where(function ($q) {
                $q->where('metode_penyerahan', Order::DELIVERY_ANTAR)
                    ->orWhereNull('metode_penyerahan');
            })
            ->whereIn('status', [Order::STATUS_SIAP, Order::STATUS_SEDANG_DIANTAR, 'dikirim'])
            ->orderBy('delivery_date')
            ->orderBy('delivery_time')
            ->take(5)
            ->get();

        return view('admin.ampera.index', compact(
            'employees',
            'totalEmployees',
            'activeEmployees',
            'inactiveEmployees',
            'roleCounts',
            'cashierPendingOrders',
            'cashierUnpaidOrders',
            'cashierPendingPaymentsCount',
            'cookConfirmedOrders',
            'cookProcessingOrders',
            'deliveryReadyOrders',
            'deliveryOnWayOrders',
            'divisionStaff',
            'cashierTasks',
            'cookTasks',
            'deliveryTasks'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'customer_name' => 'nullable|string|max:100',
            'service_type' => 'required|in:dine_in,take_away',
            'payment_method' => 'required|in:cash,qris,transfer',
            'cash_received' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:500',
            'items' => 'required|array|min:1',
            'items.*.menu_id' => 'required|exists:menus,id',
            'items.*.quantity' => 'required|integer|min:1',
        ], [
            'items.required' => 'Pilih minimal satu menu untuk transaksi.',
            'items.min' => 'Pilih minimal satu menu untuk transaksi.',
        ]);

        return DB::transaction(function () use ($request, $validated) {
            $orderNumber = 'AMP-' . date('Ymd') . '-' . strtoupper(Str::random(5));
            $customerName = !empty($validated['customer_name']) ? $validated['customer_name'] : ($validated['service_type'] === 'dine_in' ? 'Pelanggan Dine-in Ampera' : 'Pelanggan Bungkus Ampera');
            $serviceLabel = $validated['service_type'] === 'dine_in' ? 'Makan di Tempat (Ampera)' : 'Bungkus / Take Away (Ampera)';

            $subtotal = 0;
            $itemsData = [];

            foreach ($validated['items'] as $item) {
                $menu = Menu::findOrFail($item['menu_id']);
                $qty = (int)$item['quantity'];
                $lineTotal = $menu->price * $qty;
                $subtotal += $lineTotal;

                $itemsData[] = [
                    'menu_id' => $menu->id,
                    'item_name' => $menu->name,
                    'unit_price' => $menu->price,
                    'quantity' => $qty,
                    'subtotal' => $lineTotal,
                    'notes' => null,
                ];
            }

            $totalAmount = $subtotal;
            $cashReceived = $validated['cash_received'] ?? $totalAmount;
            $changeAmount = 0;

            if ($validated['payment_method'] === 'cash') {
                if ($cashReceived < $totalAmount) {
                    return back()->withInput()->with('error', 'Uang tunai yang diterima kurang dari total belanja.');
                }
                $changeAmount = $cashReceived - $totalAmount;
            } else {
                $cashReceived = $totalAmount;
                $changeAmount = 0;
            }

            // Buat record Order
            $order = Order::create([
                'order_number' => $orderNumber,
                'customer_id' => null,
                'user_id' => Auth::id(),
                'order_type' => 'ampera',
                'customer_name' => $customerName,
                'customer_phone' => '-',
                'delivery_address' => $serviceLabel,
                'delivery_date' => Carbon::today(),
                'delivery_time' => Carbon::now()->format('H:i:s'),
                'subtotal' => $subtotal,
                'discount_amount' => 0,
                'total_amount' => $totalAmount,
                'cash_received' => $cashReceived,
                'change_amount' => $changeAmount,
                'status' => 'selesai',
                'payment_status' => 'lunas',
                'notes' => $validated['notes'],
            ]);

            // Buat record Order Items
            foreach ($itemsData as $item) {
                $item['order_id'] = $order->id;
                OrderItem::create($item);
            }

            // Buat record Payment langsung lunas & terverifikasi oleh kasir
            $paymentNumber = 'PAY-' . date('Ymd') . '-' . strtoupper(Str::random(5));
            Payment::create([
                'order_id' => $order->id,
                'payment_number' => $paymentNumber,
                'amount' => $totalAmount,
                'payment_method' => $validated['payment_method'],
                'payment_type' => 'full',
                'proof_image' => null,
                'status' => 'diterima',
                'payment_date' => Carbon::now(),
                'verified_by' => Auth::id(),
                'verified_at' => Carbon::now(),
                'notes' => "Transaksi Kasir Ampera ({$serviceLabel}). Uang diterima: Rp " . number_format($cashReceived, 0, ',', '.') . ", Kembalian: Rp " . number_format($changeAmount, 0, ',', '.'),
            ]);

            return redirect()->route('admin.ampera.index', ['last_order' => $order->id])
                ->with('success', "Transaksi Ampera {$order->order_number} berhasil disimpan!");
        });
    }

    public function receipt(Order $order)
    {
        $order->load(['items.menu', 'payments.verifier']);
        return view('admin.ampera.receipt', compact('order'));
    }
}

