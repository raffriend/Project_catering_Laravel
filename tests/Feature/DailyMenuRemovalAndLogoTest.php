<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Menu;
use App\Models\Order;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\CateringPackageSeeder;
use Database\Seeders\MenuSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DailyMenuRemovalAndLogoTest extends TestCase
{
    use RefreshDatabase;

    private function seedCatalog(): void
    {
        $this->seed([
            CategorySeeder::class,
            MenuSeeder::class,
            CateringPackageSeeder::class,
        ]);
    }

    private function assertUsesNewLogo($response): void
    {
        $response->assertStatus(200);
        $response->assertSee('img/logo_makanan.webp', false);
        $response->assertSee('alt="KEDAI CV AGUNG"', false);
        $response->assertDontSee('img/logo-kedai-cv-agung.png', false);
        $response->assertDontSee('<i class="fa fa-utensils me-3"></i>Kedai Agung', false);
        $response->assertDontSee('<i class="fa fa-utensils text-primary me-2"></i> Kedai Agung', false);
        $response->assertDontSee('img/favicon.ico', false);
    }

    public function test_menu_harian_routes_sidebar_links_and_menu_fields_are_removed(): void
    {
        $this->seedCatalog();

        $this->assertFalse(Route::has('admin.daily-menus.index'));
        $this->assertFalse(Route::has('admin.daily-menus.store'));
        $this->assertFalse(Route::has('admin.daily-menus.destroy'));

        $owner = User::factory()->create(['role' => User::ROLE_OWNER]);
        $employee = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);

        // Endpoint Menu Harian mengembalikan 404 (dihapus dari routing aktif)
        $this->actingAs($owner)->get('/admin/daily-menus')->assertStatus(404);
        $this->actingAs($employee)->get('/admin/daily-menus')->assertStatus(404);
        $this->actingAs($owner)->post('/admin/daily-menus', [])->assertStatus(404);

        // Sidebar Pemilik & Karyawan tidak menampilkan Menu Harian maupun tautan ke daily-menus
        $ownerDashboard = $this->actingAs($owner)->get(route('admin.dashboard'));
        $ownerDashboard->assertStatus(200);
        $ownerDashboard->assertDontSee('Menu Harian');
        $ownerDashboard->assertDontSee('admin/daily-menus', false);

        $employeeDashboard = $this->actingAs($employee)->get(route('employee.dashboard'));
        $employeeDashboard->assertStatus(200);
        $employeeDashboard->assertDontSee('Menu Harian');
        $employeeDashboard->assertDontSee('admin/daily-menus', false);

        // Kelola Menu, Kategori Menu, dan Paket Katering tetap berfungsi normal tanpa kolom Menu Harian
        $menusIndex = $this->actingAs($owner)->get(route('admin.menus.index'));
        $menusIndex->assertStatus(200);
        $menusIndex->assertDontSee('Menu Harian');

        $menusCreate = $this->actingAs($owner)->get(route('admin.menus.create'));
        $menusCreate->assertStatus(200);
        $menusCreate->assertDontSee('name="is_daily"', false);
        $menusCreate->assertDontSee('Menu Harian');

        $firstMenu = Menu::firstOrFail();
        $menusEdit = $this->actingAs($owner)->get(route('admin.menus.edit', $firstMenu));
        $menusEdit->assertStatus(200);
        $menusEdit->assertDontSee('name="is_daily"', false);
        $menusEdit->assertDontSee('Menu Harian');

        $this->actingAs($owner)->get(route('admin.categories.index'))->assertStatus(200);
        $this->actingAs($owner)->get(route('admin.packages.index'))->assertStatus(200);
    }

    public function test_kelola_menu_crud_still_works_without_daily_menu_input(): void
    {
        $this->seedCatalog();
        $owner = User::factory()->create(['role' => User::ROLE_OWNER]);
        $category = Category::where('slug', 'katering-nasi-kotak')->firstOrFail();

        $storeResponse = $this->actingAs($owner)->post(route('admin.menus.store'), [
            'category_id' => $category->id,
            'name' => 'Nasi Ayam Kampung Uji',
            'description' => 'Menu uji tanpa fitur menu harian.',
            'price' => 18000,
            'is_available' => '1',
            'is_nasi_kotak' => '1',
        ]);
        $storeResponse->assertRedirect(route('admin.menus.index'));

        $created = Menu::where('name', 'Nasi Ayam Kampung Uji')->firstOrFail();
        try {
            $this->assertFalse((bool) $created->is_daily);
            $this->assertTrue((bool) $created->is_available);

            $updateResponse = $this->actingAs($owner)->put(route('admin.menus.update', $created), [
                'category_id' => $category->id,
                'name' => 'Nasi Ayam Kampung Uji Edit',
                'description' => 'Deskripsi diperbarui.',
                'price' => 19000,
                'is_available' => '1',
                'is_nasi_kotak' => '1',
            ]);
            $updateResponse->assertRedirect(route('admin.menus.index'));
            $this->assertDatabaseHas('menus', [
                'id' => $created->id,
                'name' => 'Nasi Ayam Kampung Uji Edit',
                'price' => 19000,
            ]);
        } finally {
            if ($created->image && str_starts_with($created->image, 'img/placeholders/menus/nasi-ayam-kampung-uji-')) {
                @unlink(public_path($created->image));
            }
        }
    }

    public function test_new_logo_asset_exists_and_replaces_old_orange_logo_everywhere(): void
    {
        $this->seedCatalog();

        $logoPath = public_path('img/logo_makanan.webp');
        $this->assertFileExists($logoPath);
        $this->assertFileDoesNotExist(public_path('img/logo-kedai-cv-agung.png'));
        $this->assertGreaterThan(1000, filesize($logoPath));

        // Halaman publik & auth tamu
        $publicRoutes = [
            route('home'),
            route('about'),
            route('menu'),
            route('catering'),
            route('promo'),
            route('contact'),
            route('login'),
            route('register'),
        ];

        foreach ($publicRoutes as $url) {
            $this->assertUsesNewLogo($this->get($url));
        }

        // Beranda tidak menggunakan icon sendok-garpu lama sebagai logo heading "Selamat Datang di ..."
        $this->get(route('home'))
            ->assertDontSee('Selamat Datang di <i class="fa fa-utensils text-primary me-2"></i>CV. Kedai Agung', false)
            ->assertSee('Selamat Datang di CV. Kedai Agung');

        // Pelanggan: pemesanan, pembayaran, ringkasan, tracking, dashboard pelanggan
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $menu = Menu::where('name', 'Nasi Ayam')->firstOrFail();

        $this->assertUsesNewLogo($this->actingAs($customer)->get(route('order.form')));
        $this->assertUsesNewLogo($this->actingAs($customer)->get(route('customer.dashboard')));

        Storage::fake('public');
        $orderResponse = $this->actingAs($customer)->post(route('order.submit'), [
            'catering_service_type' => Order::SERVICE_HOUSEHOLD,
            'serving_type' => Order::SERVING_NASI_KOTAK,
            'subscription_period' => '1 Minggu',
            'customer_name' => $customer->name,
            'customer_phone' => '081234567890',
            'customer_email' => $customer->email,
            'metode_penyerahan' => Order::DELIVERY_ANTAR,
            'delivery_address' => 'Jl. Melati No. 12',
            'delivery_date' => now()->addDays(2)->toDateString(),
            'delivery_time' => '11:30',
            'menu_ids' => [$menu->id],
            'menu_quantities' => [$menu->id => 10],
            'menu_variants' => [$menu->id => 'Ayam bakar'],
        ]);

        $order = Order::latest('id')->firstOrFail();
        $orderResponse->assertRedirect(route('order.payment', $order->order_number));

        $this->assertUsesNewLogo($this->actingAs($customer)->get(route('order.payment', $order->order_number)));
        $this->assertUsesNewLogo($this->actingAs($customer)->get(route('order.summary', $order->order_number)));
        $this->assertUsesNewLogo($this->actingAs($customer)->get(route('order.tracking', ['order_number' => $order->order_number])));

        // Pembayaran tetap berfungsi dengan baik
        $proof = UploadedFile::fake()->image('bukti.png', 400, 400);
        $this->actingAs($customer)->post(route('order.payment.submit', $order->order_number), [
            'payment_method' => 'qris',
            'payment_type' => 'full',
            'payment_proof' => $proof,
        ])->assertRedirect();

        // Owner dashboard & invoice
        $owner = User::factory()->create(['role' => User::ROLE_OWNER]);
        $this->assertUsesNewLogo($this->actingAs($owner)->get(route('admin.dashboard')));

        $invoice = $this->actingAs($owner)->get(route('admin.orders.invoice', $order->id));
        $invoice->assertStatus(200);
        $invoice->assertSee('img/logo_makanan.webp', false);
        $invoice->assertDontSee('img/logo-kedai-cv-agung.png', false);
        $invoice->assertSee('alt="KEDAI CV AGUNG"', false);
        $invoice->assertDontSee('color: #FEA116 !important;">CV. KEDAI AGUNG</h2>', false);

        // Employee dashboard
        $employee = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);
        $this->assertUsesNewLogo($this->actingAs($employee)->get(route('employee.dashboard')));
    }
}
