<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\BankAccount;
use App\Models\CateringPackage;
use App\Models\Customer;
use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\PaymentMethodSetting;
use App\Models\Promotion;
use App\Models\QrisSetting;
use App\Services\ActivityLogService;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function showForm(Request $request)
    {
        if (!Auth::check()) {
            return redirect()->guest(route('login'))
                ->with('info', 'Silakan masuk ke akun Anda atau daftar terlebih dahulu untuk melakukan pemesanan katering.');
        }

        $packages = CateringPackage::where('is_active', true)
            ->orderBy('price_per_package')
            ->get();

        $menus = Menu::with('category')
            ->where('is_available', true)
            ->whereHas('category', fn ($q) => $q->where('is_active', true))
            ->orderBy('id')
            ->get();

        $selectedPackageId = $request->query('package_id');
        $selectedMenuId = $request->query('menu_id');
        $selectedServingType = $request->query('serving_type');
        if (!in_array($selectedServingType, [Order::SERVING_NASI_KOTAK, Order::SERVING_PRASMANAN, Order::SERVING_TANPA_PRASMANAN], true)) {
            $legacyOrderType = $request->query('order_type');
            if ($legacyOrderType === 'catering_paket' || $selectedPackageId) {
                $selectedServingType = Order::SERVING_PRASMANAN;
            } else {
                $selectedServingType = Order::SERVING_NASI_KOTAK;
            }
        }

        $selectedServiceType = in_array($request->query('service_type'), [Order::SERVICE_HOUSEHOLD, Order::SERVICE_EVENT], true)
            ? $request->query('service_type')
            : Order::SERVICE_HOUSEHOLD;

        $pricingConfig = config('catering.pricing');

        $activePromos = Promotion::where('is_active', true)
            ->whereDate('start_date', '<=', Carbon::today())
            ->whereDate('end_date', '>=', Carbon::today())
            ->get();

        $currentUser = Auth::user();

        return view('public.order-form', compact(
            'packages',
            'menus',
            'selectedPackageId',
            'selectedMenuId',
            'selectedServingType',
            'selectedServiceType',
            'pricingConfig',
            'activePromos',
            'currentUser'
        ));
    }

    public function submitOrder(Request $request)
    {
        if (!Auth::check()) {
            return redirect()->guest(route('login'))
                ->with('info', 'Silakan masuk ke akun Anda atau daftar terlebih dahulu untuk melakukan pemesanan katering.');
        }

        $metodePenyerahan = $request->input('metode_penyerahan');
        if ($metodePenyerahan === null || $metodePenyerahan === '') {
            $metodePenyerahan = Order::DELIVERY_ANTAR;
        }

        $validated = $request->validate([
            'catering_service_type' => 'required|in:household,event',
            'serving_type' => 'required|in:nasi_kotak,prasmanan,tanpa_prasmanan',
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

            // Spesifik Katering Rumahan
            'subscription_period' => 'required_if:catering_service_type,household|nullable|string|max:100',
            'schedule_info' => 'nullable|string|max:255',

            // Spesifik Katering Acara
            'event_type' => 'required_if:catering_service_type,event|nullable|string|max:255',

            // Penyajian Prasmanan & Tanpa Prasmanan
            'lauk_count' => 'required_if:serving_type,prasmanan,tanpa_prasmanan|nullable|integer|in:1,2',
            'serving_quantity' => 'required_if:serving_type,prasmanan,tanpa_prasmanan|nullable|integer|min:1',
            'lauk_menu_ids' => 'required_if:serving_type,prasmanan,tanpa_prasmanan|nullable|array',
            'lauk_menu_ids.*' => 'nullable|exists:menus,id',
            'lauk_variants' => 'nullable|array',
            'lauk_variants.*' => 'nullable|string|max:120',
            'include_drink' => 'nullable|boolean',

            // Penyajian Nasi Kotak (pilihan dari katalog menu)
            'menu_ids' => 'required_if:serving_type,nasi_kotak|nullable|array',
            'menu_ids.*' => 'exists:menus,id',
            'menu_quantities' => 'required_if:serving_type,nasi_kotak|nullable|array',
            'menu_quantities.*' => 'integer|min:0',
            'menu_variants' => 'nullable|array',
            'menu_variants.*' => 'nullable|string|max:120',
        ], [
            'catering_service_type.required' => 'Jenis katering wajib dipilih.',
            'catering_service_type.in' => 'Jenis katering tidak valid.',
            'serving_type.required' => 'Jenis penyajian wajib dipilih.',
            'serving_type.in' => 'Jenis penyajian tidak valid.',
            'customer_name.required' => 'Nama pemesan wajib diisi.',
            'customer_phone.required' => 'Nomor HP/WhatsApp wajib diisi.',
            'delivery_address.required' => 'Alamat pengiriman wajib diisi.',
            'delivery_date.required' => 'Tanggal kebutuhan wajib diisi.',
            'delivery_date.after_or_equal' => 'Tanggal kebutuhan minimal hari ini.',
            'delivery_time.required' => 'Jam penyerahan wajib ditentukan.',
            'subscription_period.required_if' => 'Periode langganan wajib diisi untuk Katering Rumahan.',
            'event_type.required_if' => 'Jenis acara wajib diisi untuk Katering Acara.',
            'lauk_count.required_if' => 'Pilih jumlah lauk (1 atau 2 lauk).',
            'serving_quantity.required_if' => 'Tentukan jumlah porsi katering.',
        ]);

        return DB::transaction(function () use ($request, $validated, $metodePenyerahan) {
            $user = Auth::user();
            $deliveryAddress = $metodePenyerahan === Order::DELIVERY_AMBIL
                ? (!empty($validated['delivery_address']) ? $validated['delivery_address'] : null)
                : $validated['delivery_address'];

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

            if (!$customer->user_id) {
                $customer->update(['user_id' => $user->id]);
            }

            $pricingConfig = config('catering.pricing');
            $rumahanMode = $pricingConfig['rumahan_pricing_mode'] ?? 'normal_menu';
            $useServingTariff = ($validated['catering_service_type'] === Order::SERVICE_EVENT)
                || ($rumahanMode === 'serving_tariff');

            $servingType = $validated['serving_type'];
            $servingConfig = $pricingConfig['servings'][$servingType] ?? [];

            $subtotal = 0;
            $totalQuantity = 0;
            $itemsData = [];
            $laukCount = null;
            $includeDrink = false;
            $orderType = 'catering_custom';

            if ($servingType === Order::SERVING_NASI_KOTAK) {
                $nasiKotakTariff = (float) ($servingConfig['price_per_portion'] ?? 23000);
                $submittedIds = array_unique($request->input('menu_ids', []));

                foreach ($submittedIds as $menuId) {
                    $qty = (int) ($request->input("menu_quantities.{$menuId}", 0));
                    if ($qty <= 0) {
                        continue;
                    }

                    $menu = Menu::with('category')->findOrFail($menuId);
                    if (!$menu->is_available || ($menu->category && !$menu->category->is_active)) {
                        return back()->withInput()->with('error', "Menu {$menu->name} sedang tidak tersedia.");
                    }

                    $selectedVariant = null;
                    if ($menu->hasVariants()) {
                        $rawVariant = trim((string) $request->input("menu_variants.{$menuId}", ''));
                        if ($rawVariant === '' || !in_array($rawVariant, $menu->variant_list, true)) {
                            return back()->withInput()
                                ->withErrors(["menu_variants.{$menuId}" => "Silakan pilih variasi lauk yang valid untuk {$menu->name}."])
                                ->with('error', "Silakan pilih variasi lauk untuk menu {$menu->name}.");
                        }
                        $selectedVariant = $rawVariant;
                    }

                    $unitPrice = $useServingTariff ? $nasiKotakTariff : (float) $menu->price;
                    $itemSubtotal = $unitPrice * $qty;
                    $subtotal += $itemSubtotal;
                    $totalQuantity += $qty;

                    $itemsData[] = [
                        'catering_package_id' => null,
                        'menu_id' => $menu->id,
                        'item_name' => $menu->name,
                        'variant' => $selectedVariant,
                        'unit_price' => $unitPrice,
                        'quantity' => $qty,
                        'subtotal' => $itemSubtotal,
                        'notes' => 'Nasi Kotak',
                    ];
                }
            } else {
                // Prasmanan atau Tanpa Prasmanan (1 atau 2 lauk dari katalog menus)
                $orderType = 'catering_paket';
                $laukCount = (int) ($validated['lauk_count'] ?? 1);
                $qty = (int) ($validated['serving_quantity'] ?? 0);
                $minOrder = (int) ($servingConfig['min_order'] ?? 1);

                if ($qty < $minOrder) {
                    $servingLabel = $servingConfig['label'] ?? ucfirst(str_replace('_', ' ', $servingType));
                    return back()->withInput()->with('error', "Minimal pemesanan untuk {$servingLabel} adalah {$minOrder} porsi.");
                }

                $rawLaukIds = array_values($request->input('lauk_menu_ids', []));
                $rawLaukVariants = array_values($request->input('lauk_variants', []));
                $selectedLaukMenus = [];
                $laukDescriptions = [];

                for ($i = 0; $i < $laukCount; $i++) {
                    $menuId = $rawLaukIds[$i] ?? null;
                    if (empty($menuId)) {
                        return back()->withInput()->with('error', 'Silakan lengkapi pilihan menu lauk sesuai jumlah lauk yang dipilih.');
                    }

                    $menu = Menu::with('category')->findOrFail($menuId);
                    if (!$menu->is_available || ($menu->category && !$menu->category->is_active)) {
                        return back()->withInput()->with('error', "Menu {$menu->name} sedang tidak tersedia.");
                    }

                    $variantText = trim((string) ($rawLaukVariants[$i] ?? ''));
                    if ($menu->hasVariants()) {
                        if ($variantText === '' || !in_array($variantText, $menu->variant_list, true)) {
                            return back()->withInput()->with('error', "Silakan pilih variasi untuk lauk {$menu->name}.");
                        }
                    } else {
                        $variantText = '';
                    }

                    $selectedLaukMenus[] = $menu;
                    $laukDescriptions[] = $variantText !== '' ? "{$menu->name} ({$variantText})" : $menu->name;
                }

                $includeDrink = ($servingType === Order::SERVING_PRASMANAN) && $request->boolean('include_drink');
                $drinkAddon = $includeDrink ? (float) ($servingConfig['drink_addon_price'] ?? 5000) : 0;

                if ($useServingTariff) {
                    $basePortionPrice = (float) ($servingConfig['prices_by_lauk'][$laukCount] ?? 0);
                } else {
                    $basePortionPrice = collect($selectedLaukMenus)->sum(fn (Menu $m) => (float) $m->price);
                }

                $unitPrice = $basePortionPrice + $drinkAddon;
                $itemSubtotal = $unitPrice * $qty;
                $subtotal += $itemSubtotal;
                $totalQuantity += $qty;

                $servingLabel = $servingConfig['label'] ?? ucfirst(str_replace('_', ' ', $servingType));
                $itemName = "{$servingLabel} ({$laukCount} Lauk)" . ($includeDrink ? ' + Minuman' : '');

                // Simpan 1 baris utama di order_items agar rekap produksi tidak terhitung ganda
                $itemsData[] = [
                    'catering_package_id' => null,
                    'menu_id' => $selectedLaukMenus[0]->id,
                    'item_name' => $itemName,
                    'variant' => implode(' + ', $laukDescriptions),
                    'unit_price' => $unitPrice,
                    'quantity' => $qty,
                    'subtotal' => $itemSubtotal,
                    'notes' => $includeDrink ? 'Termasuk tambahan minuman prasmanan' : $servingLabel,
                ];
            }

            if ($subtotal <= 0 || empty($itemsData)) {
                return back()->withInput()->with('error', 'Jumlah pesanan tidak boleh kosong.');
            }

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

            if (!$bonusInfo && $totalQuantity >= 50) {
                $bonusInfo = 'Gratis 1 Loyang Bolu Panggang Lembut (Promo 50 Box)';
            }

            $finalAmount = max(0, $subtotal - $discountAmount);

            $order = null;
            $attempts = 0;
            while ($order === null) {
                $attempts++;
                $orderNumber = Order::generateUniqueOrderNumber(null, $attempts - 1);
                try {
                    $order = DB::transaction(function () use ($orderNumber, $customer, $user, $validated, $orderType, $servingType, $laukCount, $includeDrink, $deliveryAddress, $subtotal, $discountAmount, $finalAmount, $matchedPromotion, $bonusInfo, $metodePenyerahan) {
                        return Order::create([
                            'order_number' => $orderNumber,
                            'customer_id' => $customer->id,
                            'user_id' => $user->id,
                            'order_type' => $orderType,
                            'serving_type' => $servingType,
                            'lauk_count' => $laukCount,
                            'include_drink' => $includeDrink,
                            'catering_service_type' => $validated['catering_service_type'],
                            'customer_name' => $validated['customer_name'],
                            'institution_name' => null,
                            'pic_name' => null,
                            'customer_phone' => $validated['customer_phone'],
                            'delivery_address' => $deliveryAddress,
                            'delivery_date' => $validated['delivery_date'],
                            'delivery_time' => $validated['delivery_time'],
                            'subscription_period' => $validated['catering_service_type'] === 'household' ? ($validated['subscription_period'] ?? null) : null,
                            'schedule_info' => $validated['catering_service_type'] === 'household' ? ($validated['schedule_info'] ?? null) : null,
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

            foreach ($itemsData as $item) {
                $item['order_id'] = $order->id;
                OrderItem::create($item);
            }

            // Create initial QRIS payment record with status waiting for payment (not paid automatically)
            $activeQris = QrisSetting::active();
            Payment::create([
                'order_id' => $order->id,
                'payment_number' => 'PAY-' . date('Ymd') . '-' . strtoupper(Str::random(5)),
                'amount' => $order->total_amount,
                'payment_method' => 'qris',
                'qris_setting_id' => $activeQris?->id,
                'qris_image_snapshot' => $activeQris?->image_path,
                'payment_type' => 'full',
                'status' => Payment::STATUS_WAITING_PAYMENT,
                'payment_date' => Carbon::now('Asia/Jakarta'),
                'notes' => 'Menunggu pembayaran QRIS oleh pelanggan.',
            ]);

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

            return redirect()->route('order.payment', ['order_number' => $order->order_number])
                ->with('success', "Pesanan {$order->order_number} berhasil dibuat! Silakan selesaikan pembayaran QRIS dan unggah bukti pembayaran Anda.");
        });
    }

    public function showPayment(string $orderNumber)
    {
        if (!Auth::check()) {
            return redirect()->guest(route('login'))
                ->with('info', 'Silakan masuk ke akun Anda untuk melakukan pembayaran pesanan.');
        }

        $order = Order::with(['items.menu', 'items.cateringPackage', 'promotion', 'payments.qrisSetting', 'payments.verifier'])
            ->where('order_number', $orderNumber)
            ->firstOrFail();

        if (!Auth::user()->isManager() && $order->user_id !== Auth::id()) {
            abort(403, 'Anda tidak memiliki hak akses pada pesanan ini.');
        }

        $latestPayment = $order->payments->sortByDesc('id')->first();
        $activeQris = QrisSetting::active();
        $bankAccounts = BankAccount::activeList();
        $isCashEnabled = PaymentMethodSetting::isCashEnabled();

        // Keep QRIS reference consistent with the payment record when available; fallback to current active QRIS
        $qrisDisplayUrl = $latestPayment?->qris_url ?? ($activeQris?->image_url);
        $qrisTitle = $latestPayment?->qrisSetting?->title ?? ($activeQris?->title ?? 'QRIS Resmi CV. Kedai Agung');
        $isQrisAvailable = (bool) ($qrisDisplayUrl && ($latestPayment?->qris_setting_id || $activeQris?->is_active));

        return view('public.order-payment', compact(
            'order',
            'latestPayment',
            'activeQris',
            'qrisDisplayUrl',
            'qrisTitle',
            'isQrisAvailable',
            'bankAccounts',
            'isCashEnabled'
        ));
    }

    public function submitPaymentProof(Request $request, string $orderNumber)
    {
        if (!Auth::check()) {
            return redirect()->guest(route('login'))
                ->with('info', 'Silakan masuk ke akun Anda untuk mengunggah bukti pembayaran.');
        }

        $order = Order::where('order_number', $orderNumber)->firstOrFail();

        if (!Auth::user()->isManager() && $order->user_id !== Auth::id()) {
            abort(403, 'Anda tidak memiliki hak akses pada pesanan ini.');
        }

        if ($order->payment_status === 'lunas' || in_array(Order::normalizeStatus($order->status), [Order::STATUS_DIBATALKAN, Order::STATUS_DITOLAK], true)) {
            return redirect()->route('order.payment', ['order_number' => $order->order_number])
                ->with('error', 'Pesanan ini tidak dapat menerima unggahan pembayaran baru.');
        }

        $method = $request->input('payment_method', 'qris');

        $validated = $request->validate([
            'payment_method' => 'nullable|in:qris,transfer,cash',
            'payment_type' => 'nullable|in:full,dp,pelunasan',
            'proof_image' => [
                Rule::requiredIf(fn () => $method !== 'cash'),
                'nullable',
                'image',
                'mimes:jpeg,png,jpg,webp',
                'max:3072',
            ],
            'notes' => 'nullable|string|max:500',
        ], [
            'payment_method.in' => 'Metode pembayaran yang dipilih tidak valid.',
            'proof_image.required' => 'Silakan unggah foto / screenshot bukti pembayaran Anda.',
            'proof_image.image' => 'File bukti pembayaran harus berupa gambar yang valid.',
            'proof_image.mimes' => 'Format bukti pembayaran harus JPG, JPEG, PNG, atau WEBP.',
            'proof_image.max' => 'Ukuran file bukti maksimal 3MB.',
        ]);

        $paymentMethod = $validated['payment_method'] ?? 'qris';
        $paymentType = $validated['payment_type'] ?? ($order->totalPaid() > 0 ? 'pelunasan' : 'full');

        if ($paymentMethod === 'transfer' && BankAccount::where('is_active', true)->doesntExist()) {
            return back()->withInput()->with('error', 'Metode Transfer Bank sedang tidak tersedia.');
        }
        if ($paymentMethod === 'cash' && !PaymentMethodSetting::isCashEnabled()) {
            return back()->withInput()->with('error', 'Metode Cash / COD sedang dinonaktifkan oleh Pemilik.');
        }
        if ($paymentMethod === 'qris' && !QrisSetting::active()) {
            return back()->withInput()->with('error', 'Metode QRIS sedang dinonaktifkan oleh Pemilik.');
        }

        $storedPath = $request->hasFile('proof_image')
            ? Storage::disk('public')->putFile('payments', $request->file('proof_image'))
            : null;

        DB::transaction(function () use ($order, $validated, $storedPath, $paymentMethod, $paymentType) {
            $freshOrder = Order::whereKey($order->getKey())->lockForUpdate()->firstOrFail();

            // Server strictly determines payment amount from database (clients cannot tamper with amount)
            $amountToPay = $freshOrder->remainingPayment();
            if ($amountToPay <= 0) {
                $amountToPay = (float) $freshOrder->total_amount;
            }

            $existingPending = Payment::where('order_id', $freshOrder->id)
                ->whereIn('status', [Payment::STATUS_WAITING_PAYMENT, Payment::STATUS_REJECTED])
                ->latest('id')
                ->lockForUpdate()
                ->first();

            $activeQris = $paymentMethod === 'qris' ? QrisSetting::active() : null;
            $defaultNote = $paymentMethod === 'cash'
                ? 'Pembayaran Cash / COD saat pesanan diterima/diambil.'
                : ($existingPending?->notes ?? null);

            if ($existingPending) {
                $existingPending->update([
                    'amount' => $amountToPay,
                    'payment_method' => $paymentMethod,
                    'payment_type' => $paymentType,
                    'qris_setting_id' => $activeQris?->id,
                    'qris_image_snapshot' => $activeQris?->image_path,
                    'proof_image' => $storedPath,
                    'status' => Payment::STATUS_WAITING_VERIFICATION,
                    'payment_date' => Carbon::now('Asia/Jakarta'),
                    'notes' => $validated['notes'] ?? $defaultNote,
                    'rejection_reason' => null,
                ]);
                $payment = $existingPending;
            } else {
                $payment = Payment::create([
                    'order_id' => $freshOrder->id,
                    'payment_number' => 'PAY-' . date('Ymd') . '-' . strtoupper(Str::random(5)),
                    'amount' => $amountToPay,
                    'payment_method' => $paymentMethod,
                    'qris_setting_id' => $activeQris?->id,
                    'qris_image_snapshot' => $activeQris?->image_path,
                    'payment_type' => $paymentType,
                    'proof_image' => $storedPath,
                    'status' => Payment::STATUS_WAITING_VERIFICATION,
                    'payment_date' => Carbon::now('Asia/Jakarta'),
                    'notes' => $validated['notes'] ?? $defaultNote,
                ]);
            }

            DB::afterCommit(function () use ($freshOrder, $payment) {
                app(NotificationService::class)->notifyPaymentSubmitted($freshOrder, $payment);
            });
        });

        $successMessage = $paymentMethod === 'cash'
            ? "Pilihan pembayaran Cash / COD untuk pesanan {$order->order_number} berhasil dicatat! Silakan siapkan pembayaran tunai saat pesanan diterima/diambil."
            : 'Bukti pembayaran berhasil dikirim! Status pembayaran Anda kini MENUNGGU VERIFIKASI.';

        return redirect()->route('order.payment', ['order_number' => $order->order_number])
            ->with('success', $successMessage);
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

    public function serveQrisImage(QrisSetting $qrisSetting)
    {
        if (!$qrisSetting->image_path || !Storage::disk('public')->exists($qrisSetting->image_path)) {
            abort(404);
        }

        return Storage::disk('public')->response($qrisSetting->image_path);
    }

    public function servePaymentProof(Payment $payment)
    {
        $order = $payment->order;
        if (!$order || (!Auth::user()->isManager() && $order->user_id !== Auth::id())) {
            abort(403, 'Anda tidak memiliki izin melihat bukti pembayaran ini.');
        }

        if (!$payment->proof_image || !Storage::disk('public')->exists($payment->proof_image)) {
            abort(404);
        }

        return Storage::disk('public')->response($payment->proof_image);
    }

    public function servePaymentQrisSnapshot(Payment $payment)
    {
        $order = $payment->order;
        if (!$order || (!Auth::user()->isManager() && $order->user_id !== Auth::id())) {
            abort(403, 'Anda tidak memiliki izin melihat referensi QRIS transaksi ini.');
        }

        if (!$payment->qris_image_snapshot || !Storage::disk('public')->exists($payment->qris_image_snapshot)) {
            abort(404);
        }

        return Storage::disk('public')->response($payment->qris_image_snapshot);
    }
}
