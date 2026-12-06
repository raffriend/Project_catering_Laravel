<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\CateringPackage;
use App\Models\Customer;
use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Promotion;
use App\Services\ActivityLogService;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function showForm(Request $request)
    {
        // Pengunjung tanpa akun diarahkan ke login/register terlebih dahulu
        if (!Auth::check()) {
            return redirect()->guest(route('login'))
                ->with('info', 'Silakan masuk ke akun Anda atau daftar terlebih dahulu untuk melakukan pemesanan katering.');
        }

        $packages = CateringPackage::where('is_active', true)->get();
        $menus = Menu::where('is_available', true)->get();
        $selectedPackageId = $request->query('package_id');
        $selectedServiceType = in_array($request->query('service_type'), ['household', 'institution', 'event'])
            ? $request->query('service_type')
            : 'household';

        $activePromos = Promotion::where('is_active', true)
            ->whereDate('start_date', '<=', Carbon::today())
            ->whereDate('end_date', '>=', Carbon::today())
            ->get();

        $currentUser = Auth::user();

        return view('public.order-form', compact('packages', 'menus', 'selectedPackageId', 'selectedServiceType', 'activePromos', 'currentUser'));
    }

    public function submitOrder(Request $request)
    {
        // Pastikan harus terautentikasi
        if (!Auth::check()) {
            return redirect()->guest(route('login'))
                ->with('info', 'Silakan masuk ke akun Anda atau daftar terlebih dahulu untuk melakukan pemesanan katering.');
        }

        $metodePenyerahan = $request->input('metode_penyerahan');
        if ($metodePenyerahan === null || $metodePenyerahan === '') {
            $metodePenyerahan = Order::DELIVERY_ANTAR;
        }

        $validated = $request->validate([
            'catering_service_type' => 'required|in:household,institution,event',
            'order_type' => 'required|in:catering_paket,catering_custom',
            'customer_name' => 'required|string|max:255',
            'customer_phone' => 'required|string|max:25',
            'customer_email' => 'nullable|email|max:255',
            'metode_penyerahan' => 'nullable|in:antar,ambil',
            'delivery_address' => [
                Rule::requiredIf(fn () => $metodePenyerahan === Order::DELIVERY_ANTAR),
                'nullable',
                'string',
                'max:500',
            ],
            'delivery_date' => 'required|date|after_or_equal:today',
            'delivery_time' => 'required',
            'notes' => 'nullable|string|max:1000',

            // Spesifik Layanan Rumah Tangga
            'subscription_period' => 'required_if:catering_service_type,household|nullable|string|max:100',

            // Spesifik Layanan Instansi
            'institution_name' => 'required_if:catering_service_type,institution|nullable|string|max:255',
            'pic_name' => 'required_if:catering_service_type,institution|nullable|string|max:255',
            'schedule_info' => 'required_if:catering_service_type,institution|nullable|string|max:255',

            // Spesifik Layanan Acara
            'event_type' => 'required_if:catering_service_type,event|nullable|string|max:255',

            // Paket Katering
            'package_id' => 'required_if:order_type,catering_paket|nullable|exists:catering_packages,id',
            'package_quantity' => 'required_if:order_type,catering_paket|nullable|integer|min:1',

            // Custom Menu
            'menu_ids' => 'required_if:order_type,catering_custom|nullable|array',
            'menu_ids.*' => 'exists:menus,id',
            'menu_quantities' => 'required_if:order_type,catering_custom|nullable|array',
            'menu_quantities.*' => 'integer|min:1',
        ], [
            'catering_service_type.required' => 'Jenis layanan katering wajib dipilih.',
            'catering_service_type.in' => 'Jenis layanan katering tidak valid.',
            'customer_name.required' => 'Nama pemesan wajib diisi.',
            'customer_phone.required' => 'Nomor HP/WhatsApp wajib diisi.',
            'delivery_address.required' => 'Alamat pengiriman wajib diisi.',
            'delivery_date.required' => 'Tanggal kebutuhan wajib diisi.',
            'delivery_date.after_or_equal' => 'Tanggal kebutuhan minimal hari ini.',
            'delivery_time.required' => 'Jam penyerahan wajib ditentukan.',
            'subscription_period.required_if' => 'Periode langganan wajib diisi untuk katering rumah tangga.',
            'institution_name.required_if' => 'Nama instansi wajib diisi untuk katering instansi.',
            'pic_name.required_if' => 'Nama penanggung jawab wajib diisi untuk katering instansi.',
            'schedule_info.required_if' => 'Informasi jadwal katering wajib diisi untuk katering instansi.',
            'event_type.required_if' => 'Jenis acara wajib diisi untuk katering acara.',
            'package_id.required_if' => 'Silakan pilih salah satu paket katering.',
            'package_quantity.required_if' => 'Tentukan jumlah porsi katering.',
        ]);

        return DB::transaction(function () use ($request, $validated, $metodePenyerahan) {
            $user = Auth::user();
            $deliveryAddress = $metodePenyerahan === Order::DELIVERY_AMBIL
                ? (!empty($validated['delivery_address']) ? $validated['delivery_address'] : null)
                : $validated['delivery_address'];

            // Find or create Customer
            $customer = Customer::firstOrCreate(
                ['phone' => $validated['customer_phone']],
                [
                    'user_id' => $user->id,
                    'name' => $validated['customer_name'],
                    'email' => $validated['customer_email'] ?? $user->email,
                    'address' => $deliveryAddress ?? $user->address,
                    'customer_type' => 'individual',
                ]
            );

            // Jika customer belum punya user_id, hubungkan ke user saat ini
            if (!$customer->user_id) {
                $customer->update(['user_id' => $user->id]);
            }

            $subtotal = 0;
            $totalQuantity = 0;
            $itemsData = [];

            if ($validated['order_type'] === 'catering_paket') {
                $package = CateringPackage::findOrFail($validated['package_id']);
                $qty = (int)$validated['package_quantity'];

                // Validate minimum order
                if ($qty < $package->min_order) {
                    return back()->withInput()->with('error', "Minimal pemesanan untuk {$package->name} adalah {$package->min_order} porsi.");
                }

                $itemSubtotal = $package->price_per_package * $qty;
                $subtotal += $itemSubtotal;
                $totalQuantity += $qty;

                $itemsData[] = [
                    'catering_package_id' => $package->id,
                    'menu_id' => null,
                    'item_name' => $package->name,
                    'unit_price' => $package->price_per_package,
                    'quantity' => $qty,
                    'subtotal' => $itemSubtotal,
                    'notes' => 'Paket Katering Lengkap',
                ];
            } else {
                // Custom menu selection
                foreach ($request->menu_ids ?? [] as $menuId) {
                    $qty = (int)($request->menu_quantities[$menuId] ?? 0);
                    if ($qty > 0) {
                        $menu = Menu::findOrFail($menuId);
                        $itemSubtotal = $menu->price * $qty;
                        $subtotal += $itemSubtotal;
                        $totalQuantity += $qty;

                        $itemsData[] = [
                            'catering_package_id' => null,
                            'menu_id' => $menu->id,
                            'item_name' => $menu->name,
                            'unit_price' => $menu->price,
                            'quantity' => $qty,
                            'subtotal' => $itemSubtotal,
                            'notes' => null,
                        ];
                    }
                }
            }

            if ($subtotal <= 0) {
                return back()->withInput()->with('error', 'Jumlah pesanan tidak boleh kosong.');
            }

            // Hitung Otomatis Promo & Bonus:
            // "Pesan 50 box mendapatkan bonus 1 loyang bolu"
            $matchedPromotion = null;
            $discountAmount = 0;
            $bonusInfo = null;

            $activePromos = Promotion::where('is_active', true)
                ->whereDate('start_date', '<=', Carbon::today())
                ->whereDate('end_date', '>=', Carbon::today())
                ->get();

            foreach ($activePromos as $promo) {
                $isQtyQualified = ($promo->min_order_qty > 0 && $totalQuantity >= $promo->min_order_qty);
                $isAmountQualified = ($promo->min_order_amount > 0 && $subtotal >= $promo->min_order_amount);

                if ($isQtyQualified || $isAmountQualified) {
                    $matchedPromotion = $promo;

                    if ($promo->bonus_description) {
                        $bonusInfo = $promo->bonus_description;
                    }

                    if ($promo->discount_percent > 0) {
                        $discountAmount = ($subtotal * $promo->discount_percent) / 100;
                    } elseif ($promo->discount_amount > 0) {
                        $discountAmount = $promo->discount_amount;
                    }
                    break;
                }
            }

            // Default fallback bonus if >= 50 portion
            if (!$bonusInfo && $totalQuantity >= 50) {
                $bonusInfo = 'Gratis 1 Loyang Bolu Panggang Lembut (Promo 50 Box)';
            }

            $finalAmount = max(0, $subtotal - $discountAmount);

            // Create Order with server-generated order number and collision retry
            $order = null;
            $attempts = 0;
            while ($order === null) {
                $attempts++;
                $orderNumber = Order::generateUniqueOrderNumber(null, $attempts - 1);
                try {
                    $order = DB::transaction(function () use ($orderNumber, $customer, $user, $validated, $deliveryAddress, $subtotal, $discountAmount, $finalAmount, $matchedPromotion, $bonusInfo, $metodePenyerahan) {
                        return Order::create([
                            'order_number' => $orderNumber,
                            'customer_id' => $customer->id,
                            'user_id' => $user->id,
                            'order_type' => $validated['order_type'],
                            'catering_service_type' => $validated['catering_service_type'],
                            'customer_name' => $validated['customer_name'],
                            'institution_name' => $validated['catering_service_type'] === 'institution' ? ($validated['institution_name'] ?? null) : null,
                            'pic_name' => $validated['catering_service_type'] === 'institution' ? ($validated['pic_name'] ?? null) : null,
                            'customer_phone' => $validated['customer_phone'],
                            'delivery_address' => $deliveryAddress,
                            'delivery_date' => $validated['delivery_date'],
                            'delivery_time' => $validated['delivery_time'],
                            'subscription_period' => $validated['catering_service_type'] === 'household' ? ($validated['subscription_period'] ?? null) : null,
                            'schedule_info' => $validated['catering_service_type'] === 'institution' ? ($validated['schedule_info'] ?? null) : null,
                            'event_type' => $validated['catering_service_type'] === 'event' ? ($validated['event_type'] ?? null) : null,
                            'subtotal' => $subtotal,
                            'discount_amount' => $discountAmount,
                            'total_amount' => $finalAmount,
                            'status' => Order::STATUS_MENUNGGU_KONFIRMASI,
                            'payment_status' => 'belum_bayar',
                            'notes' => $validated['notes'] ?? null,
                            'promotion_id' => $matchedPromotion?->id,
                            'bonus_info' => $bonusInfo,
                            'metode_penyerahan' => $metodePenyerahan,
                        ]);
                    });
                } catch (QueryException $e) {
                    $isUniqueViolation = $e->getCode() === '23000'
                        || str_contains(strtolower($e->getMessage()), 'unique')
                        || str_contains(strtolower($e->getMessage()), 'duplicate');

                    if (!$isUniqueViolation || $attempts >= 5) {
                        throw $e;
                    }
                }
            }

            // Create Order Items
            foreach ($itemsData as $item) {
                $item['order_id'] = $order->id;
                OrderItem::create($item);
            }

            OrderStatusHistory::recordForOrder(
                $order,
                null,
                Order::STATUS_MENUNGGU_KONFIRMASI,
                $user->id,
                'Pesanan baru dikirim oleh pelanggan.'
            );

            app(ActivityLogService::class)->log(
                'order.created',
                "Pesanan baru {$order->order_number} dibuat oleh {$user->name} ({$order->metode_penyerahan}).",
                $order,
                null,
                [
                    'order_number' => $order->order_number,
                    'status' => $order->status,
                    'metode_penyerahan' => $order->metode_penyerahan,
                    'total_amount' => (string) $order->total_amount,
                ],
                $user
            );

            DB::afterCommit(function () use ($order) {
                app(NotificationService::class)->notifyOrderCreated($order);
            });

            return redirect()->route('order.summary', ['order_number' => $order->order_number])
                ->with('success', "Pesanan katering Anda ({$order->order_number}) berhasil dibuat! Simpan nomor pesanan ini untuk melacak status pesanan Anda.");
        });
    }

    public function summary($orderNumber)
    {
        if (!Auth::check()) {
            return redirect()->guest(route('login'))
                ->with('info', 'Silakan masuk ke akun Anda untuk melihat ringkasan pesanan.');
        }

        $order = Order::with(['items', 'promotion', 'payments'])
            ->where('order_number', $orderNumber)
            ->firstOrFail();

        if (!Auth::user()->isManager() && $order->user_id !== Auth::id()) {
            abort(403, 'Anda tidak memiliki hak akses pada pesanan ini.');
        }

        return view('public.order-summary', compact('order'));
    }
}
