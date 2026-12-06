<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CateringPackage;
use App\Models\Menu;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CateringServiceOrderTest extends TestCase
{
    use RefreshDatabase;

    private function seedCatalog(): array
    {
        $category = Category::create([
            'name' => 'Paket Nasi Kotak',
            'slug' => 'paket-nasi-kotak',
            'description' => 'Kategori paket nasi kotak katering',
        ]);

        $package = CateringPackage::create([
            'name' => 'Paket Hemat Katering',
            'slug' => 'paket-hemat-katering',
            'description' => 'Nasi, ayam goreng, sayur, sambal',
            'price_per_package' => 25000,
            'min_order' => 10,
            'is_active' => true,
        ]);

        $menu = Menu::create([
            'category_id' => $category->id,
            'name' => 'Ayam Geprek Sambal Matah',
            'slug' => 'ayam-geprek-sambal-matah',
            'description' => 'Ayam geprek renyah',
            'price' => 20000,
            'is_available' => true,
        ]);

        return compact('category', 'package', 'menu');
    }

    public function test_customer_can_order_household_catering_with_package_and_server_price(): void
    {
        $catalog = $this->seedCatalog();
        $customer = User::factory()->create(['role' => 'customer']);

        $response = $this->actingAs($customer)->post(route('order.submit'), [
            'catering_service_type' => 'household',
            'order_type' => 'catering_paket',
            'customer_name' => 'Rita',
            'customer_phone' => '081234567890',
            'delivery_address' => 'Jl. Melati No. 10',
            'delivery_date' => now()->addDays(2)->format('Y-m-d'),
            'delivery_time' => '11:00',
            'subscription_period' => '1 Bulan',
            'package_id' => $catalog['package']->id,
            'package_quantity' => 20,
            'notes' => 'Tidak terlalu pedas',
        ]);

        $order = Order::first();
        $this->assertNotNull($order);
        $response->assertRedirect(route('order.summary', $order->order_number));
        $this->assertEquals($customer->id, $order->user_id);
        $this->assertEquals('household', $order->catering_service_type);
        $this->assertEquals('catering_paket', $order->order_type);
        $this->assertEquals('1 Bulan', $order->subscription_period);
        $this->assertEquals(500000, (float) $order->total_amount);

        // Update package price later — saved OrderItem snapshot must not change
        $catalog['package']->update(['price_per_package' => 35000]);
        $this->assertEquals(25000, (float) $order->items()->first()->unit_price);
    }

    public function test_customer_can_order_institution_catering_with_custom_menu(): void
    {
        $catalog = $this->seedCatalog();
        $customer = User::factory()->create(['role' => 'customer']);

        $response = $this->actingAs($customer)->post(route('order.submit'), [
            'catering_service_type' => 'institution',
            'order_type' => 'catering_custom',
            'customer_name' => 'Admin Dishub',
            'institution_name' => 'Dinas Perhubungan',
            'pic_name' => 'Budi Santoso',
            'customer_phone' => '081299998888',
            'delivery_address' => 'Jl. Sudirman No. 1',
            'delivery_date' => now()->addDays(3)->format('Y-m-d'),
            'delivery_time' => '10:30',
            'schedule_info' => 'Senin - Jumat, 60 porsi/hari',
            'menu_ids' => [$catalog['menu']->id],
            'menu_quantities' => [$catalog['menu']->id => 60],
        ]);

        $order = Order::first();
        $this->assertNotNull($order);
        $response->assertRedirect(route('order.summary', $order->order_number));
        $this->assertEquals('institution', $order->catering_service_type);
        $this->assertEquals('catering_custom', $order->order_type);
        $this->assertEquals('Dinas Perhubungan', $order->institution_name);
        $this->assertEquals('Budi Santoso', $order->pic_name);
        $this->assertEquals('Senin - Jumat, 60 porsi/hari', $order->schedule_info);
        $this->assertEquals(1200000, (float) $order->total_amount);
        $this->assertNotNull($order->bonus_info);
    }

    public function test_customer_can_order_event_catering(): void
    {
        $catalog = $this->seedCatalog();
        $customer = User::factory()->create(['role' => 'customer']);

        $response = $this->actingAs($customer)->post(route('order.submit'), [
            'catering_service_type' => 'event',
            'order_type' => 'catering_paket',
            'customer_name' => 'Uyun',
            'customer_phone' => '081377776666',
            'delivery_address' => 'Gedung Serbaguna',
            'delivery_date' => now()->addDays(7)->format('Y-m-d'),
            'delivery_time' => '09:00',
            'event_type' => 'Seminar Nasional',
            'package_id' => $catalog['package']->id,
            'package_quantity' => 30,
        ]);

        $order = Order::first();
        $this->assertNotNull($order);
        $response->assertRedirect(route('order.summary', $order->order_number));
        $this->assertEquals('event', $order->catering_service_type);
        $this->assertEquals('Seminar Nasional', $order->event_type);
        $this->assertEquals(750000, (float) $order->total_amount);
    }

    public function test_validation_rejects_invalid_service_type(): void
    {
        $catalog = $this->seedCatalog();
        $customer = User::factory()->create(['role' => 'customer']);

        $response = $this->actingAs($customer)->post(route('order.submit'), [
            'catering_service_type' => 'ampera_restaurant',
            'order_type' => 'catering_paket',
            'customer_name' => 'Test User',
            'customer_phone' => '08123456789',
            'delivery_address' => 'Jl. Test',
            'delivery_date' => now()->addDays(2)->format('Y-m-d'),
            'delivery_time' => '11:00',
            'package_id' => $catalog['package']->id,
            'package_quantity' => 15,
        ]);

        $response->assertSessionHasErrors('catering_service_type');
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_manager_can_filter_orders_by_catering_service_type(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $customer = User::factory()->create(['role' => 'customer']);

        Order::create([
            'order_number' => 'ORD-TEST-001',
            'user_id' => $customer->id,
            'order_type' => 'catering_paket',
            'catering_service_type' => 'household',
            'customer_name' => 'Rita Rumah Tangga',
            'customer_phone' => '08111',
            'delivery_address' => 'Alamat 1',
            'delivery_date' => now()->addDay()->format('Y-m-d'),
            'delivery_time' => '11:00',
            'total_amount' => 250000,
        ]);

        Order::create([
            'order_number' => 'ORD-TEST-002',
            'user_id' => $customer->id,
            'order_type' => 'catering_custom',
            'catering_service_type' => 'institution',
            'customer_name' => 'Admin Instansi',
            'institution_name' => 'Dinas Kesehatan',
            'customer_phone' => '08222',
            'delivery_address' => 'Alamat 2',
            'delivery_date' => now()->addDay()->format('Y-m-d'),
            'delivery_time' => '11:00',
            'total_amount' => 600000,
        ]);

        Order::create([
            'order_number' => 'ORD-TEST-003',
            'user_id' => $customer->id,
            'order_type' => 'catering_paket',
            'catering_service_type' => 'event',
            'customer_name' => 'Poppy Acara',
            'event_type' => 'Syukuran',
            'customer_phone' => '08333',
            'delivery_address' => 'Alamat 3',
            'delivery_date' => now()->addDay()->format('Y-m-d'),
            'delivery_time' => '11:00',
            'total_amount' => 500000,
        ]);

        $this->actingAs($owner)->get('/admin/orders?catering_service_type=household')
            ->assertStatus(200)
            ->assertSee('ORD-TEST-001')
            ->assertDontSee('ORD-TEST-002')
            ->assertDontSee('ORD-TEST-003');

        $this->actingAs($owner)->get('/admin/orders?catering_service_type=institution')
            ->assertStatus(200)
            ->assertSee('ORD-TEST-002')
            ->assertDontSee('ORD-TEST-001');

        $this->actingAs($owner)->get('/admin/orders?catering_service_type=event')
            ->assertStatus(200)
            ->assertSee('ORD-TEST-003')
            ->assertDontSee('ORD-TEST-001');
    }
}
