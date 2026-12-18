<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CateringPackage;
use App\Models\Menu;
use App\Models\Order;
use App\Models\Payment;
use App\Models\QrisSetting;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\CateringPackageSeeder;
use Database\Seeders\MenuSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CatalogQrisAndGrabPaymentTest extends TestCase
{
    use RefreshDatabase;

    private function seedRealCatalog(): void
    {
        $this->seed([
            CategorySeeder::class,
            MenuSeeder::class,
            CateringPackageSeeder::class,
        ]);
    }

    public function test_categories_menus_variants_and_prasmanan_packages_match_exact_data(): void
    {
        $this->seedRealCatalog();

        // Re-running seeders never duplicates categories, menus, or packages
        $this->seedRealCatalog();

        $expectedCategories = [
            'katering-prasmanan',
            'katering-nasi-kotak',
            'menu-ayam',
            'menu-ikan',
            'menu-daging',
        ];
        foreach ($expectedCategories as $slug) {
            $this->assertDatabaseHas('categories', ['slug' => $slug, 'is_active' => true]);
        }
        $this->assertSame(5, Category::count());

        // Verify all 10 Nasi Kotak items, prices, unique placeholders, and exact variants
        $expectedMenus = [
            'Nasi Ayam' => [14000, ['Ayam bakar', 'Ayam rendang', 'Ayam cabe ijo', 'Ayam bumbu', 'Ayam gulai', 'Ayam cabe merah', 'Ayam kecap']],
            'Nasi Ayam Pop' => [16000, []],
            'Nasi Ikan Nila' => [17000, ['Ikan nila bakar', 'Ikan nila cabe merah']],
            'Nasi Patin' => [15000, ['Patin bakar', 'Patin asam pedas', 'Patin cabe merah']],
            'Nasi Ikan Tongkol' => [15000, ['Tongkol cabe merah', 'Tongkol gulai kuning rawit']],
            'Nasi Ikan Laut' => [15000, ['Ikan laut goreng cabe merah', 'Ikan laut bakar', 'Ikan laut gulai kuning rawit']],
            'Nasi Lele Goreng Cabe' => [15000, ['Lele goreng cabe']],
            'Nasi Cincang Ayam' => [16000, []],
            'Nasi Sarden' => [16000, []],
            'Nasi Daging' => [17000, ['Dendeng', 'Rendang daging']],
        ];

        $this->assertSame(10, Menu::where('is_nasi_kotak', true)->count());

        $images = [];
        foreach ($expectedMenus as $name => [$price, $variants]) {
            $menu = Menu::where('name', $name)->firstOrFail();
            $this->assertSame($price, (int) $menu->price);
            $this->assertTrue($menu->is_nasi_kotak);
            $this->assertSame($variants, $menu->variant_list);
            $this->assertNotEmpty($menu->image);
            $this->assertFileExists(public_path($menu->image));
            $images[] = $menu->image;
        }
        // Every menu uses a distinct image/placeholder file
        $this->assertCount(10, array_unique($images));

        // Verify all 5 Prasmanan packages & min_order = 100
        $expectedPackages = [
            'Prasmanan dasar' => 25000,
            'Seporsi 2 lauk' => 38000,
            'Minum' => 5000,
            'Paket lengkap' => 30000,
            'Paket lengkap 2 lauk' => 45000,
        ];
        $this->assertSame(5, CateringPackage::count());
        foreach ($expectedPackages as $name => $price) {
            $pkg = CateringPackage::where('name', $name)->firstOrFail();
            $this->assertSame($price, (int) $pkg->price_per_package);
            $this->assertSame(100, $pkg->min_order);
            $this->assertTrue($pkg->is_active);
            $this->assertFileExists(public_path($pkg->image));
        }

        // Public menu page displays Nasi Kotak & variants and separates Prasmanan
        $this->get(route('menu'))
            ->assertStatus(200)
            ->assertSee('Nasi Ayam')
            ->assertSee('Ayam rendang')
            ->assertSee('Katering Prasmanan')
            ->assertSee('Katering Nasi Kotak');

        $this->get(route('menu', ['category' => 'katering-prasmanan']))
            ->assertStatus(200)
            ->assertSee('Prasmanan dasar')
            ->assertSee('Paket lengkap 2 lauk');
    }

    public function test_prasmanan_enforces_min_100_while_nasi_kotak_has_no_100_min_and_saves_variant(): void
    {
        $this->seedRealCatalog();
        $customer = User::factory()->create(['role' => 'customer']);
        $owner = User::factory()->create(['role' => 'owner']);

        $prasmanan = CateringPackage::where('name', 'Prasmanan dasar')->firstOrFail();
        $nasiAyam = Menu::where('name', 'Nasi Ayam')->firstOrFail();
        $nasiAyamPop = Menu::where('name', 'Nasi Ayam Pop')->firstOrFail();

        // Prasmanan with 50 portions MUST be rejected (min 100)
        $this->actingAs($customer)->post(route('order.submit'), [
            'catering_service_type' => 'event',
            'order_type' => 'catering_paket',
            'customer_name' => $customer->name,
            'customer_phone' => '081234567890',
            'metode_penyerahan' => 'antar',
            'delivery_address' => 'Gedung Serbaguna',
            'delivery_date' => now()->addDays(3)->format('Y-m-d'),
            'delivery_time' => '11:00',
            'event_type' => 'Syukuran',
            'package_id' => $prasmanan->id,
            'package_quantity' => 50,
        ])->assertSessionHas('error');
        $this->assertDatabaseCount('orders', 0);

        // Prasmanan with 100 portions succeeds
        $this->actingAs($customer)->post(route('order.submit'), [
            'catering_service_type' => 'event',
            'order_type' => 'catering_paket',
            'customer_name' => $customer->name,
            'customer_phone' => '081234567890',
            'metode_penyerahan' => 'antar',
            'delivery_address' => 'Gedung Serbaguna',
            'delivery_date' => now()->addDays(3)->format('Y-m-d'),
            'delivery_time' => '11:00',
            'event_type' => 'Syukuran',
            'package_id' => $prasmanan->id,
            'package_quantity' => 100,
        ])->assertRedirect();

        $prasmananOrder = Order::firstOrFail();
        $this->assertSame(2500000.0, (float) $prasmananOrder->total_amount);

        // Nasi Kotak with invalid/missing variant is rejected
        $this->actingAs($customer)->post(route('order.submit'), [
            'catering_service_type' => 'event',
            'order_type' => 'catering_custom',
            'customer_name' => $customer->name,
            'customer_phone' => '081234567890',
            'metode_penyerahan' => 'ambil',
            'delivery_date' => now()->addDays(2)->format('Y-m-d'),
            'delivery_time' => '10:00',
            'event_type' => 'Rapat Kantor',
            'menu_ids' => [$nasiAyam->id],
            'menu_quantities' => [$nasiAyam->id => 5],
            'menu_variants' => [$nasiAyam->id => 'Ayam Palsu'],
        ])->assertSessionHasErrors("menu_variants.{$nasiAyam->id}");

        // Nasi Kotak with < 100 portions (e.g., 5 + 3 = 8 boxes) succeeds and persists variant
        $response = $this->actingAs($customer)->post(route('order.submit'), [
            'catering_service_type' => 'event',
            'order_type' => 'catering_custom',
            'customer_name' => $customer->name,
            'customer_phone' => '081234567890',
            'metode_penyerahan' => 'ambil',
            'delivery_date' => now()->addDays(2)->format('Y-m-d'),
            'delivery_time' => '10:00',
            'event_type' => 'Rapat Kantor',
            'menu_ids' => [$nasiAyam->id, $nasiAyamPop->id],
            'menu_quantities' => [
                $nasiAyam->id => 5,
                $nasiAyamPop->id => 3,
            ],
            'menu_variants' => [
                $nasiAyam->id => 'Ayam bakar',
            ],
        ]);

        $nasiKotakOrder = Order::latest('id')->firstOrFail();
        $response->assertRedirect(route('order.payment', $nasiKotakOrder->order_number));
        // 5 * 14000 + 3 * 16000 = 70000 + 48000 = 118000
        $this->assertSame(118000.0, (float) $nasiKotakOrder->total_amount);

        $this->assertDatabaseHas('order_items', [
            'order_id' => $nasiKotakOrder->id,
            'menu_id' => $nasiAyam->id,
            'item_name' => 'Nasi Ayam',
            'variant' => 'Ayam bakar',
            'quantity' => 5,
        ]);

        // Variant visible on Payment page, Tracking, and Admin Order Show
        $this->actingAs($customer)->get(route('order.payment', $nasiKotakOrder->order_number))
            ->assertStatus(200)
            ->assertSee('Ayam bakar');

        $this->actingAs($owner)->get(route('admin.orders.show', $nasiKotakOrder))
            ->assertStatus(200)
            ->assertSee('Ayam bakar');

        // Disabled menu cannot be ordered
        $nasiAyamPop->update(['is_available' => false]);
        $this->actingAs($customer)->post(route('order.submit'), [
            'catering_service_type' => 'event',
            'order_type' => 'catering_custom',
            'customer_name' => $customer->name,
            'customer_phone' => '081234567890',
            'metode_penyerahan' => 'ambil',
            'delivery_date' => now()->addDays(2)->format('Y-m-d'),
            'delivery_time' => '10:00',
            'event_type' => 'Rapat Kantor',
            'menu_ids' => [$nasiAyamPop->id],
            'menu_quantities' => [$nasiAyamPop->id => 5],
        ])->assertSessionHas('error');
    }

    public function test_owner_can_manage_menu_variants_and_upload_menu_photo(): void
    {
        Storage::fake('public');
        $this->seedRealCatalog();
        $owner = User::factory()->create(['role' => 'owner']);
        $cat = Category::where('slug', 'menu-ayam')->firstOrFail();

        $this->actingAs($owner)->post(route('admin.menus.store'), [
            'category_id' => $cat->id,
            'name' => 'Nasi Ayam Spesial Uji',
            'description' => 'Menu ayam uji coba',
            'variants_text' => "Ayam goreng\nAyam balado",
            'price' => 18000,
            'is_available' => '1',
            'is_nasi_kotak' => '1',
        ])->assertRedirect(route('admin.menus.index'));

        $created = Menu::where('name', 'Nasi Ayam Spesial Uji')->firstOrFail();
        $this->assertSame(['Ayam goreng', 'Ayam balado'], $created->variant_list);
        $this->assertTrue($created->is_nasi_kotak);
        if ($created->image && file_exists(public_path($created->image))) {
            @unlink(public_path($created->image));
        }
    }

    public function test_manager_qris_management_authorization_and_snapshot_preservation(): void
    {
        Storage::fake('public');
        $this->seedRealCatalog();

        $manager = User::factory()->create(['role' => 'admin']);
        $cashier = User::factory()->create(['role' => 'cashier']);
        $customer = User::factory()->create(['role' => 'customer']);

        // Cashier sees /admin/payments but CANNOT modify or toggle QRIS (403)
        $this->actingAs($cashier)->get(route('admin.payments.index'))
            ->assertStatus(200)
            ->assertSee('PENGATURAN QRIS')
            ->assertDontSee('Simpan QRIS Baru');

        $this->actingAs($cashier)->post(route('admin.payments.qris.update'), [
            'title' => 'QRIS Ilegal Kasir',
            'qris_image' => UploadedFile::fake()->image('qris_kasir.png'),
        ])->assertStatus(403);

        $this->actingAs($cashier)->patch(route('admin.payments.qris.toggle'))
            ->assertStatus(403);

        // Customer blocked from /admin/payments and QRIS endpoints
        $this->actingAs($customer)->get(route('admin.payments.index'))->assertRedirect(route('customer.dashboard'));
        $this->actingAs($customer)->post(route('admin.payments.qris.update'), [
            'qris_image' => UploadedFile::fake()->image('qris_cust.png'),
        ])->assertRedirect(route('customer.dashboard'));

        // Manager uploads QRIS #1
        $this->actingAs($manager)->post(route('admin.payments.qris.update'), [
            'title' => 'QRIS Kedai Agung V1',
            'qris_image' => UploadedFile::fake()->image('qris_v1.png'),
            'is_active' => '1',
        ])->assertRedirect(route('admin.payments.index'));

        $qrisV1 = QrisSetting::where('title', 'QRIS Kedai Agung V1')->firstOrFail();
        $this->assertTrue($qrisV1->is_active);
        Storage::disk('public')->assertExists($qrisV1->image_path);

        // Customer places Order #1 while QRIS V1 is active
        $nasiDaging = Menu::where('name', 'Nasi Daging')->firstOrFail();
        $this->actingAs($customer)->post(route('order.submit'), [
            'catering_service_type' => 'event',
            'order_type' => 'catering_custom',
            'customer_name' => $customer->name,
            'customer_phone' => '081234567890',
            'metode_penyerahan' => 'ambil',
            'delivery_date' => now()->addDays(2)->format('Y-m-d'),
            'delivery_time' => '11:00',
            'event_type' => 'Rapat',
            'menu_ids' => [$nasiDaging->id],
            'menu_quantities' => [$nasiDaging->id => 10],
            'menu_variants' => [$nasiDaging->id => 'Dendeng'],
        ])->assertRedirect();

        $order1 = Order::latest('id')->firstOrFail();
        $payment1 = $order1->payments()->firstOrFail();
        $this->assertSame($qrisV1->id, $payment1->qris_setting_id);
        $this->assertSame($qrisV1->image_path, $payment1->qris_image_snapshot);

        // Manager uploads QRIS #2
        $this->actingAs($manager)->post(route('admin.payments.qris.update'), [
            'title' => 'QRIS Kedai Agung V2',
            'qris_image' => UploadedFile::fake()->image('qris_v2.png'),
            'is_active' => '1',
        ])->assertRedirect(route('admin.payments.index'));

        $qrisV2 = QrisSetting::where('title', 'QRIS Kedai Agung V2')->firstOrFail();
        $this->assertFalse($qrisV1->fresh()->is_active);
        $this->assertTrue($qrisV2->is_active);
        // Old QRIS file referenced by payment1 is preserved
        Storage::disk('public')->assertExists($qrisV1->image_path);
        Storage::disk('public')->assertExists($qrisV2->image_path);

        // Customer places Order #2 -> gets QRIS V2
        $this->actingAs($customer)->post(route('order.submit'), [
            'catering_service_type' => 'event',
            'order_type' => 'catering_custom',
            'customer_name' => $customer->name,
            'customer_phone' => '081234567890',
            'metode_penyerahan' => 'ambil',
            'delivery_date' => now()->addDays(2)->format('Y-m-d'),
            'delivery_time' => '12:00',
            'event_type' => 'Syukuran',
            'menu_ids' => [$nasiDaging->id],
            'menu_quantities' => [$nasiDaging->id => 10],
            'menu_variants' => [$nasiDaging->id => 'Rendang daging'],
        ])->assertRedirect();

        $order2 = Order::latest('id')->firstOrFail();
        $payment2 = $order2->payments()->firstOrFail();
        $this->assertSame($qrisV2->id, $payment2->qris_setting_id);

        // Payment page for Order #2 displays QRIS V2, while Order #1 still keeps QRIS V1
        $this->actingAs($customer)->get(route('order.payment', $order2->order_number))
            ->assertStatus(200)
            ->assertSee('QRIS Kedai Agung V2')
            ->assertSee(route('qris.image', $qrisV2->id));

        $this->actingAs($customer)->get(route('order.payment', $order1->order_number))
            ->assertStatus(200)
            ->assertSee('QRIS Kedai Agung V1')
            ->assertSee(route('qris.image', $qrisV1->id));

        // Manager can deactivate and reactivate QRIS
        $this->actingAs($manager)->patch(route('admin.payments.qris.toggle'))->assertRedirect();
        $this->assertFalse($qrisV2->fresh()->is_active);
        $this->actingAs($manager)->patch(route('admin.payments.qris.toggle'))->assertRedirect();
        $this->assertTrue($qrisV2->fresh()->is_active);
    }

    public function test_grab_style_payment_flow_rejection_reupload_verification_and_security(): void
    {
        Storage::fake('public');
        $this->seedRealCatalog();

        $manager = User::factory()->create(['role' => 'admin']);
        $cashier = User::factory()->create(['role' => 'cashier']);
        $cook = User::factory()->create(['role' => 'cook']);
        $customer = User::factory()->create(['role' => 'customer']);
        $otherCustomer = User::factory()->create(['role' => 'customer']);

        // Manager configures active QRIS
        $this->actingAs($manager)->post(route('admin.payments.qris.update'), [
            'title' => 'QRIS Resmi Kedai Agung',
            'qris_image' => UploadedFile::fake()->image('qris_resmi.png'),
            'is_active' => '1',
        ])->assertRedirect();

        $nasiPatin = Menu::where('name', 'Nasi Patin')->firstOrFail();

        // 1. Customer places order -> payment created as menunggu_pembayaran, NOT lunas/verified
        $submitResp = $this->actingAs($customer)->post(route('order.submit'), [
            'catering_service_type' => 'household',
            'order_type' => 'catering_custom',
            'customer_name' => $customer->name,
            'customer_phone' => '081234567890',
            'metode_penyerahan' => 'antar',
            'delivery_address' => 'Jl. Anggrek No. 7',
            'delivery_date' => now()->addDays(2)->format('Y-m-d'),
            'delivery_time' => '11:30',
            'subscription_period' => '1 Minggu',
            'menu_ids' => [$nasiPatin->id],
            'menu_quantities' => [$nasiPatin->id => 10],
            'menu_variants' => [$nasiPatin->id => 'Patin asam pedas'],
        ]);

        $order = Order::firstOrFail();
        $submitResp->assertRedirect(route('order.payment', $order->order_number));
        $this->assertSame('belum_bayar', $order->payment_status);
        $this->assertSame(150000.0, (float) $order->total_amount);

        $payment = $order->payments()->firstOrFail();
        $this->assertSame(Payment::STATUS_WAITING_PAYMENT, $payment->status);

        // Payment page shows Grab-style QRIS instructions & order info
        $this->actingAs($customer)->get(route('order.payment', $order->order_number))
            ->assertStatus(200)
            ->assertSee('Pembayaran Pesanan')
            ->assertSee($order->order_number)
            ->assertSee('Rp 150.000')
            ->assertSee('Metode Pembayaran: QRIS')
            ->assertSee('Buka aplikasi pembayaran yang mendukung QRIS.')
            ->assertSee('KIRIM BUKTI PEMBAYARAN');

        // Other customer blocked from payment page (403)
        $this->actingAs($otherCustomer)->get(route('order.payment', $order->order_number))
            ->assertStatus(403);

        // Invalid non-image file upload rejected
        $this->actingAs($customer)->post(route('order.payment.submit', $order->order_number), [
            'proof_image' => UploadedFile::fake()->create('malware.pdf', 100, 'application/pdf'),
        ])->assertSessionHasErrors('proof_image');

        // 2. Customer submits proof with tampered amount=1 -> server enforces 150000 & sets status menunggu_konfirmasi (Menunggu Verifikasi)
        $this->actingAs($customer)->post(route('order.payment.submit', $order->order_number), [
            'amount' => 1,
            'proof_image' => UploadedFile::fake()->image('bukti_qris_1.jpg'),
            'notes' => 'Sudah bayar QRIS',
        ])->assertRedirect(route('order.payment', $order->order_number));

        $payment->refresh();
        $this->assertSame(150000.0, (float) $payment->amount);
        $this->assertSame(Payment::STATUS_WAITING_VERIFICATION, $payment->status);
        $this->assertSame('belum_bayar', $order->fresh()->payment_status);
        Storage::disk('public')->assertExists($payment->proof_image);

        // Other customer CANNOT view proof image (403)
        $this->actingAs($otherCustomer)->get(route('payment.proof', $payment))->assertStatus(403);
        // Cashier & Owner CAN view proof image
        $this->actingAs($cashier)->get(route('payment.proof', $payment))->assertStatus(200);

        // 3. Cashier rejects payment with reason -> customer sees rejection reason & re-uploads without creating duplicate order
        $this->actingAs($cashier)->post(route('admin.payments.verify', $payment), [
            'status' => 'ditolak',
            'notes' => 'Foto struk terpotong, nominal tidak terlihat',
        ])->assertRedirect(route('admin.payments.index'));

        $payment->refresh();
        $this->assertSame(Payment::STATUS_REJECTED, $payment->status);
        $this->assertSame('Foto struk terpotong, nominal tidak terlihat', $payment->rejection_reason);

        $this->actingAs($customer)->get(route('order.payment', $order->order_number))
            ->assertStatus(200)
            ->assertSee('Pembayaran Ditolak')
            ->assertSee('Foto struk terpotong, nominal tidak terlihat')
            ->assertSee('KIRIM BUKTI PEMBAYARAN');

        // Re-upload proof on same order/payment
        $this->actingAs($customer)->post(route('order.payment.submit', $order->order_number), [
            'proof_image' => UploadedFile::fake()->image('bukti_qris_2.jpg'),
            'notes' => 'Upload ulang bukti jelas',
        ])->assertRedirect(route('order.payment', $order->order_number));

        $this->assertSame(1, Order::count());
        $this->assertSame(1, Payment::count());
        $this->assertSame(Payment::STATUS_WAITING_VERIFICATION, $payment->fresh()->status);

        // 4. Cashier approves payment -> status Terverifikasi (diterima), order lunas & masuk antrean produksi (dikonfirmasi)
        $this->actingAs($cashier)->post(route('admin.payments.verify', $payment), [
            'status' => 'diterima',
            'notes' => 'Dana QRIS terverifikasi',
        ])->assertRedirect(route('admin.payments.index'));

        $order->refresh();
        $payment->refresh();
        $this->assertSame(Payment::STATUS_VERIFIED, $payment->status);
        $this->assertSame('lunas', $order->payment_status);
        $this->assertSame(Order::STATUS_DIKONFIRMASI, $order->status);

        // Cook sees order in kitchen queue with selected variant
        $this->actingAs($cook)->get(route('cook.dashboard'))
            ->assertStatus(200)
            ->assertSee($order->order_number)
            ->assertSee('Patin asam pedas');

        // Customer sees verified state on payment page & tracking page
        $this->actingAs($customer)->get(route('order.payment', $order->order_number))
            ->assertStatus(200)
            ->assertSee('TERVERIFIKASI');

        $this->actingAs($customer)->get(route('order.tracking', ['order_number' => $order->order_number]))
            ->assertStatus(200)
            ->assertSee('Dikonfirmasi')
            ->assertSee('Patin asam pedas')
            ->assertSee('Terverifikasi');
    }
}
