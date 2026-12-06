<?php

namespace Tests\Feature;

use App\Models\CateringPackage;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerOrderExperienceTest extends TestCase
{
    use RefreshDatabase;

    private function createPackage(): CateringPackage
    {
        return CateringPackage::create([
            'name' => 'Paket Reguler Katering',
            'slug' => 'paket-reguler-katering',
            'description' => 'Nasi, lauk, sayur, sambal',
            'price_per_package' => 25000,
            'min_order' => 10,
            'is_active' => true,
        ]);
    }

    private function createOrderFor(User $customer, array $overrides = []): Order
    {
        $order = Order::create(array_merge([
            'order_number' => 'ORD-' . strtoupper(uniqid()),
            'user_id' => $customer->id,
            'order_type' => 'catering_paket',
            'catering_service_type' => 'household',
            'customer_name' => $customer->name,
            'customer_phone' => '081234567890',
            'delivery_address' => 'Jl. Melati No. 8',
            'delivery_date' => now()->addDay()->format('Y-m-d'),
            'delivery_time' => '11:00',
            'metode_penyerahan' => Order::DELIVERY_ANTAR,
            'subtotal' => 250000,
            'total_amount' => 250000,
            'status' => Order::STATUS_MENUNGGU_KONFIRMASI,
            'payment_status' => 'belum_bayar',
        ], $overrides));

        OrderItem::create([
            'order_id' => $order->id,
            'item_name' => 'Paket Reguler Katering',
            'unit_price' => 25000,
            'quantity' => 10,
            'subtotal' => 250000,
        ]);

        return $order;
    }

    public function test_order_form_displays_delivery_method_options_and_requires_address_only_for_antar(): void
    {
        $package = $this->createPackage();
        $customer = User::factory()->create([
            'role' => 'customer',
            'address' => null,
        ]);

        $this->actingAs($customer)->get(route('order.form'))
            ->assertStatus(200)
            ->assertSee('Antar ke Alamat')
            ->assertSee('Ambil Sendiri di Kedai');

        // 'antar' without address fails validation
        $this->actingAs($customer)->post(route('order.submit'), [
            'catering_service_type' => 'household',
            'order_type' => 'catering_paket',
            'customer_name' => $customer->name,
            'customer_phone' => '081234567890',
            'metode_penyerahan' => 'antar',
            'delivery_address' => '',
            'delivery_date' => now()->addDay()->format('Y-m-d'),
            'delivery_time' => '11:00',
            'subscription_period' => '1 Minggu',
            'package_id' => $package->id,
            'package_quantity' => 10,
        ])->assertSessionHasErrors('delivery_address');

        $this->assertDatabaseCount('orders', 0);

        // 'ambil' without address succeeds
        $response = $this->actingAs($customer)->post(route('order.submit'), [
            'catering_service_type' => 'household',
            'order_type' => 'catering_paket',
            'customer_name' => $customer->name,
            'customer_phone' => '081234567890',
            'metode_penyerahan' => 'ambil',
            'delivery_address' => '',
            'delivery_date' => now()->addDay()->format('Y-m-d'),
            'delivery_time' => '11:00',
            'subscription_period' => '1 Minggu',
            'package_id' => $package->id,
            'package_quantity' => 10,
        ]);

        $pickupOrder = Order::firstOrFail();
        $response->assertRedirect(route('order.summary', $pickupOrder->order_number));
        $this->assertSame(Order::DELIVERY_AMBIL, $pickupOrder->metode_penyerahan);
        $this->assertNull($pickupOrder->delivery_address);
        $this->assertSame(Order::STATUS_MENUNGGU_KONFIRMASI, $pickupOrder->status);
    }

    public function test_antar_and_ambil_routes_follow_respective_flows_only(): void
    {
        $package = $this->createPackage();
        $customer = User::factory()->create(['role' => 'customer']);
        $owner = User::factory()->create(['role' => 'owner']);
        $cook = User::factory()->create(['role' => 'cook']);
        $delivery = User::factory()->create(['role' => 'delivery']);

        // Create antar order
        $this->actingAs($customer)->post(route('order.submit'), [
            'catering_service_type' => 'household',
            'order_type' => 'catering_paket',
            'customer_name' => $customer->name,
            'customer_phone' => '081234567890',
            'metode_penyerahan' => 'antar',
            'delivery_address' => 'Jl. Sudirman No. 20',
            'delivery_date' => now()->addDay()->format('Y-m-d'),
            'delivery_time' => '11:00',
            'subscription_period' => '1 Minggu',
            'package_id' => $package->id,
            'package_quantity' => 10,
        ]);

        // Create ambil order
        $this->actingAs($customer)->post(route('order.submit'), [
            'catering_service_type' => 'household',
            'order_type' => 'catering_paket',
            'customer_name' => $customer->name,
            'customer_phone' => '081234567890',
            'metode_penyerahan' => 'ambil',
            'delivery_date' => now()->addDay()->format('Y-m-d'),
            'delivery_time' => '12:00',
            'subscription_period' => '1 Minggu',
            'package_id' => $package->id,
            'package_quantity' => 10,
        ]);

        $antarOrder = Order::where('metode_penyerahan', 'antar')->firstOrFail();
        $ambilOrder = Order::where('metode_penyerahan', 'ambil')->firstOrFail();

        // Advance both to 'siap'
        foreach ([$antarOrder, $ambilOrder] as $ord) {
            $this->actingAs($owner)->patch(route('admin.orders.status', $ord), [
                'status' => Order::STATUS_DIKONFIRMASI,
                'payment_status' => 'lunas',
            ]);
            $this->actingAs($cook)->patch(route('cook.orders.status', $ord), [
                'status' => Order::STATUS_DIPROSES,
            ]);
            $this->actingAs($cook)->patch(route('cook.orders.status', $ord), [
                'status' => Order::STATUS_SIAP,
            ]);
        }

        // Delivery sees antarOrder ONLY, NOT ambilOrder
        $this->actingAs($delivery)->get(route('delivery.dashboard'))
            ->assertStatus(200)
            ->assertViewHas('orders', function ($orders) use ($antarOrder, $ambilOrder) {
                return $orders->contains('id', $antarOrder->id)
                    && !$orders->contains('id', $ambilOrder->id);
            });

        // Delivery blocked from ambilOrder; Owner moves ambilOrder through pickup flow
        $this->actingAs($delivery)->patch(route('delivery.orders.status', $ambilOrder), [
            'status' => Order::STATUS_SEDANG_DIANTAR,
        ])->assertStatus(403);

        $this->actingAs($owner)->patch(route('admin.orders.status', $ambilOrder), [
            'status' => Order::STATUS_DIAMBIL_PELANGGAN,
            'payment_status' => 'lunas',
        ])->assertRedirect();

        $this->assertSame(Order::STATUS_DIAMBIL_PELANGGAN, $ambilOrder->fresh()->status);
    }

    public function test_customer_can_request_cancellation_only_for_own_unconfirmed_orders_and_manager_approves(): void
    {
        $customerA = User::factory()->create(['role' => 'customer']);
        $customerB = User::factory()->create(['role' => 'customer']);
        $cashier = User::factory()->create(['role' => 'cashier']);

        $waitingOrder = $this->createOrderFor($customerA, [
            'order_number' => 'ORD-CANCEL-WAIT',
            'status' => Order::STATUS_MENUNGGU_KONFIRMASI,
        ]);
        $processingOrder = $this->createOrderFor($customerA, [
            'order_number' => 'ORD-CANCEL-PROC',
            'status' => Order::STATUS_DIPROSES,
        ]);

        // Customer B cannot request cancellation on Customer A's order
        $this->actingAs($customerB)->post(route('customer.order.request-cancellation', $waitingOrder), [
            'cancellation_reason' => 'Batal ilegal',
        ])->assertStatus(403);

        // Customer A cannot request cancellation when order is already being processed
        $this->actingAs($customerA)->post(route('customer.order.request-cancellation', $processingOrder), [
            'cancellation_reason' => 'Ingin membatalkan pesanan yang sudah dimasak',
        ])->assertSessionHas('error');

        $this->assertSame(Order::STATUS_DIPROSES, $processingOrder->fresh()->status);
        $this->assertNull($processingOrder->fresh()->cancellation_status);

        // Customer A requests cancellation on menunggu_konfirmasi order -> status stays menunggu_konfirmasi
        $this->actingAs($customerA)->post(route('customer.order.request-cancellation', $waitingOrder), [
            'cancellation_reason' => 'Acara diundur minggu depan',
        ])->assertRedirect()->assertSessionHas('success');

        $waitingOrder->refresh();
        $this->assertSame(Order::STATUS_MENUNGGU_KONFIRMASI, $waitingOrder->status);
        $this->assertSame('pending', $waitingOrder->cancellation_status);
        $this->assertSame('Acara diundur minggu depan', $waitingOrder->cancellation_reason);

        // Customer cannot approve or directly cancel via admin status endpoint
        $this->actingAs($customerA)->post(route('admin.orders.cancellation.review', $waitingOrder), [
            'decision' => 'approve',
        ])->assertRedirect(route('customer.dashboard'));

        // Cashier approves cancellation -> transitions to 'dibatalkan' via service and logs history
        $this->actingAs($cashier)->post(route('admin.orders.cancellation.review', $waitingOrder), [
            'decision' => 'approve',
            'review_note' => 'Disetujui sesuai konfirmasi pelanggan',
        ])->assertRedirect()->assertSessionHas('success');

        $waitingOrder->refresh();
        $this->assertSame(Order::STATUS_DIBATALKAN, $waitingOrder->status);
        $this->assertSame('approved', $waitingOrder->cancellation_status);
        $this->assertSame($cashier->id, $waitingOrder->cancellation_reviewed_by);
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $waitingOrder->id,
            'previous_status' => Order::STATUS_MENUNGGU_KONFIRMASI,
            'new_status' => Order::STATUS_DIBATALKAN,
            'changed_by' => $cashier->id,
        ]);
    }

    public function test_manager_can_reject_cancellation_request_without_changing_order_status(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $owner = User::factory()->create(['role' => 'owner']);
        $order = $this->createOrderFor($customer, ['status' => Order::STATUS_MENUNGGU_KONFIRMASI]);

        $this->actingAs($customer)->post(route('customer.order.request-cancellation', $order), [
            'cancellation_reason' => 'Salah tanggal pemesanan',
        ]);

        $this->actingAs($owner)->post(route('admin.orders.cancellation.review', $order), [
            'decision' => 'reject',
            'review_note' => 'Tanggal sudah disesuaikan lewat telepon',
        ])->assertRedirect()->assertSessionHas('success');

        $order->refresh();
        $this->assertSame(Order::STATUS_MENUNGGU_KONFIRMASI, $order->status);
        $this->assertSame('rejected', $order->cancellation_status);
    }

    public function test_tracking_and_customer_dashboard_reflect_method_status_history_and_ownership(): void
    {
        $customerA = User::factory()->create(['role' => 'customer']);
        $customerB = User::factory()->create(['role' => 'customer']);
        $owner = User::factory()->create(['role' => 'owner']);

        $pickupOrder = $this->createOrderFor($customerA, [
            'order_number' => 'ORD-TRACK-AMBIL',
            'metode_penyerahan' => Order::DELIVERY_AMBIL,
            'delivery_address' => null,
        ]);

        $this->actingAs($owner)->patch(route('admin.orders.status', $pickupOrder), [
            'status' => Order::STATUS_DIKONFIRMASI,
            'payment_status' => 'dp',
            'status_note' => 'Diterima kasir untuk pengambilan kedai',
        ]);

        $this->actingAs($customerA)->get(route('customer.dashboard'))
            ->assertStatus(200)
            ->assertSee('ORD-TRACK-AMBIL')
            ->assertSee('Ambil Sendiri di CV. Kedai Agung')
            ->assertSee('Dikonfirmasi');

        $this->actingAs($customerA)->get(route('order.tracking', ['order_number' => 'ORD-TRACK-AMBIL']))
            ->assertStatus(200)
            ->assertSee('Rincian Pengambilan Mandiri')
            ->assertSee('Ambil Sendiri di CV. Kedai Agung')
            ->assertSee('Diterima kasir untuk pengambilan kedai');

        // Customer B blocked
        $this->actingAs($customerB)->get(route('order.tracking', ['order_number' => 'ORD-TRACK-AMBIL']))
            ->assertStatus(403);
    }
}
