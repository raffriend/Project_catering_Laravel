<?php

namespace Tests\Feature;

use App\Models\CateringPackage;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class OrderNumberAndTrackingTest extends TestCase
{
    use RefreshDatabase;

    private function createPackage(): CateringPackage
    {
        return CateringPackage::create([
            'name' => 'Paket Komplit Kedai Agung',
            'slug' => 'paket-komplit-kedai-agung',
            'description' => 'Nasi, ayam bakar, sayur, sambal',
            'price_per_package' => 30000,
            'min_order' => 10,
            'is_active' => true,
        ]);
    }

    private function submitOrderFor(User $customer, CateringPackage $package, array $overrides = []): Order
    {
        $payload = array_merge([
            'catering_service_type' => 'household',
            'order_type' => 'catering_paket',
            'customer_name' => $customer->name,
            'customer_phone' => '081234567890',
            'metode_penyerahan' => 'antar',
            'delivery_address' => 'Jl. Merdeka No. 45',
            'delivery_date' => now()->addDays(2)->format('Y-m-d'),
            'delivery_time' => '11:30',
            'subscription_period' => '1 Minggu',
            'package_id' => $package->id,
            'package_quantity' => 15,
        ], $overrides);

        $this->actingAs($customer)->post(route('order.submit'), $payload)->assertRedirect();

        return Order::latest('id')->firstOrFail();
    }

    public function test_new_order_receives_automatic_server_generated_unique_order_number_and_ignores_client_input(): void
    {
        $package = $this->createPackage();
        $customer = User::factory()->create(['role' => 'customer']);

        $order1 = $this->submitOrderFor($customer, $package, [
            'order_number' => 'CUSTOM-HACK-001',
        ]);
        $order2 = $this->submitOrderFor($customer, $package);

        $this->assertMatchesRegularExpression('/^KA-\d{8}-\d{6}$/', $order1->order_number);
        $this->assertMatchesRegularExpression('/^KA-\d{8}-\d{6}$/', $order2->order_number);
        $this->assertNotSame('CUSTOM-HACK-001', $order1->order_number);
        $this->assertNotSame($order1->order_number, $order2->order_number);

        // Order number cannot be changed once created
        $originalNumber = $order1->order_number;
        $order1->update(['order_number' => 'KA-99999999-999999']);
        $this->assertSame($originalNumber, $order1->fresh()->order_number);
    }

    public function test_order_number_persists_across_refresh_and_appears_on_confirmation_dashboard_and_invoice(): void
    {
        $package = $this->createPackage();
        $customer = User::factory()->create(['role' => 'customer']);
        $owner = User::factory()->create(['role' => 'owner']);

        $response = $this->actingAs($customer)->post(route('order.submit'), [
            'catering_service_type' => 'household',
            'order_type' => 'catering_paket',
            'customer_name' => 'Siti Pelanggan',
            'customer_phone' => '081234567890',
            'metode_penyerahan' => 'antar',
            'delivery_address' => 'Jl. Sudirman No. 88',
            'delivery_date' => now()->addDays(2)->format('Y-m-d'),
            'delivery_time' => '11:00',
            'subscription_period' => '2 Minggu',
            'package_id' => $package->id,
            'package_quantity' => 20,
        ]);

        $order = Order::firstOrFail();
        $response->assertRedirect(route('order.payment', $order->order_number));

        // Payment page shows order number right after checkout
        $this->actingAs($customer)->get(route('order.payment', $order->order_number))
            ->assertStatus(200)
            ->assertSee($order->order_number);

        // Confirmation page displays all required fields and survives page refresh (GET without session flash)
        $this->actingAs($customer)->get(route('order.summary', $order->order_number))
            ->assertStatus(200)
            ->assertSee($order->order_number)
            ->assertSee('Siti Pelanggan')
            ->assertSee('Paket Komplit Kedai Agung')
            ->assertSee('Jl. Sudirman No. 88')
            ->assertSee('Menunggu Konfirmasi')
            ->assertSee('Lihat Detail Pesanan')
            ->assertSee('Lacak Pesanan')
            ->assertSee('Salin');

        // Refresh confirmation page (clear session flash) — order_number comes from DB record
        $this->actingAs($customer)->get(route('order.summary', $order->order_number))
            ->assertStatus(200)
            ->assertSee($order->order_number);

        // Appears on Customer Dashboard
        $this->actingAs($customer)->get(route('customer.dashboard'))
            ->assertStatus(200)
            ->assertSee($order->order_number);

        // Appears on Admin Detail & Invoice
        $this->actingAs($owner)->get(route('admin.orders.show', $order))
            ->assertStatus(200)
            ->assertSee($order->order_number);

        $this->actingAs($owner)->get(route('admin.orders.invoice', $order))
            ->assertStatus(200)
            ->assertSee($order->order_number)
            ->assertSee('Siti Pelanggan');
    }

    public function test_valid_order_number_works_for_tracking_without_mutating_status_and_invalid_shows_clear_message(): void
    {
        $package = $this->createPackage();
        $customer = User::factory()->create(['role' => 'customer']);
        $order = $this->submitOrderFor($customer, $package);

        // Valid tracking
        $this->actingAs($customer)->get(route('order.tracking', ['order_number' => $order->order_number]))
            ->assertStatus(200)
            ->assertSee($order->order_number)
            ->assertSee('Menunggu Konfirmasi')
            ->assertSee('Riwayat Status Pesanan')
            ->assertSee('Jl. Merdeka No. 45');

        $this->assertSame(Order::STATUS_MENUNGGU_KONFIRMASI, $order->fresh()->status);

        // Invalid format shows validation message
        $this->actingAs($customer)->get(route('order.tracking', ['order_number' => 'INVALID!!']))
            ->assertStatus(200)
            ->assertSee('Format Nomor Pesanan Tidak Valid');

        // Valid format but not found shows clear not-found message
        $this->actingAs($customer)->get(route('order.tracking', ['order_number' => 'KA-20261205-999999']))
            ->assertStatus(200)
            ->assertSee('Nomor Pesanan Tidak Ditemukan')
            ->assertSee('KA-20261205-999999');
    }

    public function test_customer_cannot_view_other_customers_order_via_tracking_or_summary(): void
    {
        $package = $this->createPackage();
        $customerA = User::factory()->create(['role' => 'customer']);
        $customerB = User::factory()->create(['role' => 'customer']);

        $orderA = $this->submitOrderFor($customerA, $package);

        // Guest redirected to login
        auth()->logout();
        $this->get(route('order.tracking', ['order_number' => $orderA->order_number]))->assertRedirect('/login');
        $this->get(route('order.summary', $orderA->order_number))->assertRedirect('/login');

        // Customer B gets 403
        $this->actingAs($customerB)->get(route('order.tracking', ['order_number' => $orderA->order_number]))
            ->assertStatus(403);
        $this->actingAs($customerB)->get(route('order.summary', $orderA->order_number))
            ->assertStatus(403);
    }

    public function test_backfilled_legacy_orders_can_be_tracked_safely(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        // Simulate legacy order inserted with empty order_number directly in DB
        $legacyId = DB::table('orders')->insertGetId([
            'order_number' => '',
            'user_id' => $customer->id,
            'order_type' => 'catering_paket',
            'catering_service_type' => 'household',
            'customer_name' => $customer->name,
            'customer_phone' => '081234567890',
            'delivery_address' => 'Jl. Lama No. 1',
            'delivery_date' => now()->addDay()->format('Y-m-d'),
            'delivery_time' => '10:00',
            'metode_penyerahan' => Order::DELIVERY_ANTAR,
            'subtotal' => 250000,
            'total_amount' => 250000,
            'status' => Order::STATUS_MENUNGGU_KONFIRMASI,
            'payment_status' => 'belum_bayar',
            'created_at' => now()->subDays(3),
            'updated_at' => now()->subDays(3),
        ]);

        OrderItem::create([
            'order_id' => $legacyId,
            'item_name' => 'Paket Lama',
            'unit_price' => 25000,
            'quantity' => 10,
            'subtotal' => 250000,
        ]);

        // Re-run backfill migration up()
        $migration = require database_path('migrations/2026_12_05_000018_backfill_order_numbers_and_ensure_unique_index.php');
        $migration->up();

        $legacyOrder = Order::findOrFail($legacyId);
        $this->assertMatchesRegularExpression('/^KA-\d{8}-\d{6}$/', $legacyOrder->order_number);

        $this->actingAs($customer)->get(route('order.tracking', ['order_number' => $legacyOrder->order_number]))
            ->assertStatus(200)
            ->assertSee($legacyOrder->order_number)
            ->assertSee('Jl. Lama No. 1');
    }
}
