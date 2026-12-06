<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CateringPackage;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\User;
use App\Services\OrderStatusTransitionService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class OrderStatusTransitionTest extends TestCase
{
    use RefreshDatabase;

    private function makeOrder(array $overrides = []): Order
    {
        $customer = $overrides['user'] ?? User::factory()->create(['role' => 'customer']);
        unset($overrides['user']);

        $order = Order::create(array_merge([
            'order_number' => 'ORD-' . strtoupper(uniqid()),
            'user_id' => $customer->id,
            'order_type' => 'catering_paket',
            'catering_service_type' => 'household',
            'customer_name' => $customer->name,
            'customer_phone' => '081234567890',
            'delivery_address' => 'Jl. Raya Kedai Agung No. 10',
            'delivery_date' => now()->addDay()->format('Y-m-d'),
            'delivery_time' => '11:00',
            'metode_penyerahan' => Order::DELIVERY_ANTAR,
            'subtotal' => 500000,
            'total_amount' => 500000,
            'status' => Order::STATUS_MENUNGGU_KONFIRMASI,
            'payment_status' => 'belum_bayar',
        ], $overrides));

        OrderItem::create([
            'order_id' => $order->id,
            'item_name' => 'Paket Hemat Katering',
            'unit_price' => 25000,
            'quantity' => 20,
            'subtotal' => 500000,
        ]);

        return $order;
    }

    public function test_constants_and_badges_are_defined(): void
    {
        $this->assertSame('menunggu_konfirmasi', Order::STATUS_MENUNGGU_KONFIRMASI);
        $this->assertSame('antar', Order::DELIVERY_ANTAR);

        $order = new Order(['status' => Order::STATUS_MENUNGGU_KONFIRMASI]);
        $this->assertSame('<span class="badge bg-secondary">Menunggu Konfirmasi</span>', $order->statusBadge);

        $order->metode_penyerahan = Order::DELIVERY_ANTAR;
        $this->assertSame('<span class="badge bg-primary">Antar</span>', $order->deliveryMethodBadge);
    }

    public function test_owner_can_transition_and_history_is_recorded(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $order = $this->makeOrder(['status' => Order::STATUS_MENUNGGU_KONFIRMASI]);

        $service = new OrderStatusTransitionService();
        $result = $service->transition($order, Order::STATUS_DIKONFIRMASI, $owner, 'Disetujui owner');

        $this->assertEquals(Order::STATUS_DIKONFIRMASI, $result->status);
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'previous_status' => Order::STATUS_MENUNGGU_KONFIRMASI,
            'new_status' => Order::STATUS_DIKONFIRMASI,
            'changed_by' => $owner->id,
        ]);
    }

    public function test_cashier_cannot_skip_invalid_transition(): void
    {
        $cashier = User::factory()->create(['role' => 'cashier']);
        $order = $this->makeOrder(['status' => Order::STATUS_MENUNGGU_KONFIRMASI]);

        $service = new OrderStatusTransitionService();
        $this->expectException(AuthorizationException::class);
        $service->transition($order, Order::STATUS_DIPROSES, $cashier);
    }

    public function test_full_end_to_end_order_workflow_and_dashboard_synchronization(): void
    {
        $category = Category::create([
            'name' => 'Paket',
            'slug' => 'paket',
        ]);
        $package = CateringPackage::create([
            'name' => 'Paket Spesial',
            'slug' => 'paket-spesial',
            'price_per_package' => 30000,
            'min_order' => 10,
            'is_active' => true,
        ]);

        $customer = User::factory()->create(['role' => 'customer']);
        $owner = User::factory()->create(['role' => 'owner']);
        $cook = User::factory()->create(['role' => 'cook']);
        $delivery = User::factory()->create(['role' => 'delivery']);

        // 1 & 2. Customer creates order -> status 'menunggu_konfirmasi' + initial history
        $submitResponse = $this->actingAs($customer)->post(route('order.submit'), [
            'catering_service_type' => 'household',
            'order_type' => 'catering_paket',
            'customer_name' => $customer->name,
            'customer_phone' => '081234567890',
            'delivery_address' => 'Jl. Kenanga No. 5',
            'delivery_date' => now()->format('Y-m-d'),
            'delivery_time' => '11:30',
            'metode_penyerahan' => 'antar',
            'subscription_period' => '1 Minggu',
            'package_id' => $package->id,
            'package_quantity' => 15,
        ]);

        $order = Order::firstOrFail();
        $submitResponse->assertRedirect(route('order.summary', $order->order_number));
        $this->assertSame(Order::STATUS_MENUNGGU_KONFIRMASI, $order->status);
        $this->assertSame(Order::DELIVERY_ANTAR, $order->metode_penyerahan);
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'new_status' => Order::STATUS_MENUNGGU_KONFIRMASI,
            'changed_by' => $customer->id,
        ]);

        // Visible as pending on Admin & Customer dashboards, NOT yet on Cook/Delivery dashboards
        $this->actingAs($owner)->get(route('admin.dashboard'))
            ->assertStatus(200)
            ->assertSee($order->order_number)
            ->assertViewHas('pendingOrders', 1);
        $this->actingAs($customer)->get(route('customer.dashboard'))
            ->assertStatus(200)
            ->assertSee('Menunggu Konfirmasi')
            ->assertViewHas('processingOrders', 1);
        $this->actingAs($cook)->get(route('cook.dashboard'))
            ->assertStatus(200)
            ->assertDontSee($order->order_number);
        $this->actingAs($delivery)->get(route('delivery.dashboard'))
            ->assertStatus(200)
            ->assertDontSee($order->order_number);

        // 3. Owner confirms order -> 'dikonfirmasi'
        $this->actingAs($owner)->patch(route('admin.orders.status', $order), [
            'status' => Order::STATUS_DIKONFIRMASI,
            'payment_status' => 'dp',
            'status_note' => 'DP masuk, konfirmasi ke dapur',
        ])->assertRedirect();

        $order->refresh();
        $this->assertSame(Order::STATUS_DIKONFIRMASI, $order->status);

        // Now visible on Cook dashboard & Production Schedule, still NOT on Delivery dashboard
        $this->actingAs($cook)->get(route('cook.dashboard'))
            ->assertStatus(200)
            ->assertSee($order->order_number)
            ->assertViewHas('confirmedCount', 1);
        $this->actingAs($cook)->get(route('admin.production.schedule', ['date' => now()->format('Y-m-d')]))
            ->assertStatus(200)
            ->assertSee($order->order_number)
            ->assertViewHas('confirmedCount', 1);
        $this->actingAs($delivery)->get(route('delivery.dashboard'))
            ->assertStatus(200)
            ->assertDontSee($order->order_number);

        // 4. Cook processes order -> 'diproses'
        $this->actingAs($cook)->patch(route('cook.orders.status', $order), [
            'status' => Order::STATUS_DIPROSES,
        ])->assertRedirect();

        $order->refresh();
        $this->assertSame(Order::STATUS_DIPROSES, $order->status);
        $this->actingAs($cook)->get(route('cook.dashboard'))
            ->assertViewHas('processingCount', 1);
        $this->actingAs($customer)->get(route('order.tracking', ['order_number' => $order->order_number]))
            ->assertStatus(200)
            ->assertSee('Diproses');

        // 5. Cook finishes cooking -> 'siap'
        $this->actingAs($cook)->patch(route('cook.orders.status', $order), [
            'status' => Order::STATUS_SIAP,
        ])->assertRedirect();

        $order->refresh();
        $this->assertSame(Order::STATUS_SIAP, $order->status);

        // Now visible on Delivery dashboard as pending delivery AND in Production Schedule as ready
        $this->actingAs($cook)->get(route('admin.production.schedule', ['date' => now()->format('Y-m-d')]))
            ->assertViewHas('readyCount', 1);
        $this->actingAs($delivery)->get(route('delivery.dashboard'))
            ->assertStatus(200)
            ->assertSee($order->order_number)
            ->assertViewHas('pendingDeliveryCount', 1);

        // 6. Delivery starts delivery -> 'sedang_diantar'
        $this->actingAs($delivery)->patch(route('delivery.orders.status', $order), [
            'status' => Order::STATUS_SEDANG_DIANTAR,
        ])->assertRedirect();

        $order->refresh();
        $this->assertSame(Order::STATUS_SEDANG_DIANTAR, $order->status);
        $this->actingAs($delivery)->get(route('delivery.dashboard'))
            ->assertViewHas('onDeliveryCount', 1);
        $this->actingAs($customer)->get(route('order.tracking', ['order_number' => $order->order_number]))
            ->assertStatus(200)
            ->assertSee('Sedang Diantar');

        // 7. Delivery marks handed over -> 'diserahkan', then completed -> 'selesai'
        $this->actingAs($delivery)->patch(route('delivery.orders.status', $order), [
            'status' => Order::STATUS_DISERAHKAN,
        ])->assertRedirect();

        $order->refresh();
        $this->assertSame(Order::STATUS_DISERAHKAN, $order->status);

        $this->actingAs($delivery)->patch(route('delivery.orders.status', $order), [
            'status' => Order::STATUS_SELESAI,
        ])->assertRedirect();

        $order->refresh();
        $this->assertSame(Order::STATUS_SELESAI, $order->status);

        // 8. Customer dashboard & tracking see completed state + full history trail
        $this->actingAs($customer)->get(route('customer.dashboard'))
            ->assertStatus(200)
            ->assertSee('Selesai')
            ->assertViewHas('completedOrders', 1)
            ->assertViewHas('processingOrders', 0);

        $this->assertCount(7, $order->statusHistories()->get());
    }

    public function test_invalid_transitions_and_role_violations_are_blocked(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $cashier = User::factory()->create(['role' => 'cashier']);
        $cook = User::factory()->create(['role' => 'cook']);
        $delivery = User::factory()->create(['role' => 'delivery']);

        // Unconfirmed order cannot be processed by Cook or delivered by Delivery
        $waitingOrder = $this->makeOrder(['status' => Order::STATUS_MENUNGGU_KONFIRMASI]);

        $this->actingAs($cook)->patch(route('cook.orders.status', $waitingOrder), [
            'status' => Order::STATUS_DIPROSES,
        ])->assertStatus(403);

        $this->actingAs($delivery)->patch(route('delivery.orders.status', $waitingOrder), [
            'status' => Order::STATUS_SEDANG_DIANTAR,
        ])->assertStatus(403);

        // Cashier cannot move confirmed order to diproses
        $confirmedOrder = $this->makeOrder(['status' => Order::STATUS_DIKONFIRMASI]);
        $this->actingAs($cashier)->patch(route('admin.orders.status', $confirmedOrder), [
            'status' => Order::STATUS_DIPROSES,
            'payment_status' => 'belum_bayar',
        ])->assertStatus(403);

        // Cook cannot reject validation with legacy 'dikirim' status or bypass to 'selesai'
        $processingOrder = $this->makeOrder(['status' => Order::STATUS_DIPROSES]);
        $this->actingAs($cook)->patch(route('cook.orders.status', $processingOrder), [
            'status' => 'dikirim',
        ])->assertSessionHasErrors('status');

        // Delivery cannot start delivery before order is 'siap', cannot skip 'sedang_diantar', and cannot touch 'ambil'
        $this->actingAs($delivery)->patch(route('delivery.orders.status', $processingOrder), [
            'status' => Order::STATUS_SEDANG_DIANTAR,
        ])->assertStatus(403);

        $readyAntar = $this->makeOrder([
            'status' => Order::STATUS_SIAP,
            'metode_penyerahan' => Order::DELIVERY_ANTAR,
        ]);
        $this->actingAs($delivery)->patch(route('delivery.orders.status', $readyAntar), [
            'status' => Order::STATUS_DISERAHKAN,
        ])->assertStatus(403);

        $readyAmbil = $this->makeOrder([
            'status' => Order::STATUS_SIAP,
            'metode_penyerahan' => Order::DELIVERY_AMBIL,
        ]);
        $this->actingAs($delivery)->patch(route('delivery.orders.status', $readyAmbil), [
            'status' => Order::STATUS_SEDANG_DIANTAR,
        ])->assertStatus(403);
        $this->actingAs($delivery)->get(route('delivery.dashboard'))
            ->assertDontSee($readyAmbil->order_number);

        // Cashier CAN transition pickup ('ambil') order siap -> diambil_pelanggan -> selesai
        $this->actingAs($cashier)->patch(route('admin.orders.status', $readyAmbil), [
            'status' => Order::STATUS_DIAMBIL_PELANGGAN,
            'payment_status' => 'lunas',
        ])->assertRedirect();
        $this->assertSame(Order::STATUS_DIAMBIL_PELANGGAN, $readyAmbil->fresh()->status);

        // Terminal status cannot be changed even by Owner via status or edit endpoint
        $completedOrder = $this->makeOrder(['status' => Order::STATUS_SELESAI]);
        $this->actingAs($owner)->patch(route('admin.orders.status', $completedOrder), [
            'status' => Order::STATUS_DIKONFIRMASI,
            'payment_status' => 'lunas',
        ])->assertStatus(403);

        $this->actingAs($owner)->put(route('admin.orders.update', $completedOrder), [
            'customer_name' => $completedOrder->customer_name,
            'customer_phone' => $completedOrder->customer_phone,
            'status' => Order::STATUS_DIPROSES,
            'payment_status' => 'lunas',
            'items' => [
                [
                    'item_name' => 'Paket Hemat Katering',
                    'unit_price' => 25000,
                    'quantity' => 20,
                ],
            ],
        ])->assertStatus(403);
        $this->assertSame(Order::STATUS_SELESAI, $completedOrder->fresh()->status);
    }

    public function test_order_ownership_is_enforced_against_unauthorized_roles_and_other_customers(): void
    {
        $customerA = User::factory()->create(['role' => 'customer']);
        $customerB = User::factory()->create(['role' => 'customer']);
        $instansiA = User::factory()->create(['role' => 'instansi_admin']);
        $instansiB = User::factory()->create(['role' => 'instansi_admin']);

        $orderA = $this->makeOrder(['user' => $customerA, 'order_number' => 'ORD-OWN-A']);
        $instansiOrderB = $this->makeOrder([
            'user' => $instansiB,
            'order_number' => 'ORD-INST-OWN-B',
            'catering_service_type' => 'institution',
        ]);

        // Customer A cannot change status via admin/cook/delivery routes
        $this->actingAs($customerA)->patch(route('admin.orders.status', $orderA), [
            'status' => Order::STATUS_DIKONFIRMASI,
            'payment_status' => 'lunas',
        ])->assertRedirect(route('customer.dashboard'));

        $this->actingAs($customerA)->patch(route('cook.orders.status', $orderA), [
            'status' => Order::STATUS_DIPROSES,
        ])->assertStatus(403);

        $this->actingAs($customerA)->patch(route('delivery.orders.status', $orderA), [
            'status' => Order::STATUS_SEDANG_DIANTAR,
        ])->assertStatus(403);

        // Customer B cannot access Customer A's order tracking or summary
        $this->actingAs($customerB)->get(route('order.summary', $orderA->order_number))->assertStatus(403);
        $this->actingAs($customerB)->get(route('order.tracking', ['order_number' => $orderA->order_number]))->assertStatus(403);

        // Instansi A cannot mutate Instansi B's order
        $this->actingAs($instansiA)->post(route('instansi.orders.request-change', $instansiOrderB), [
            'change_note' => 'Ubah jadwal ilegal',
        ])->assertStatus(403);

        $this->assertSame(Order::STATUS_MENUNGGU_KONFIRMASI, $orderA->fresh()->status);
    }

    public function test_legacy_stored_statuses_remain_compatible_and_can_transition(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $delivery = User::factory()->create(['role' => 'delivery']);

        $legacyNew = $this->makeOrder(['status' => 'masuk']);
        $legacyShipping = $this->makeOrder([
            'status' => 'dikirim',
            'metode_penyerahan' => Order::DELIVERY_ANTAR,
        ]);

        // Legacy 'masuk' visible in admin pendingOrders and can confirm to 'dikonfirmasi'
        $this->actingAs($owner)->get(route('admin.dashboard'))
            ->assertViewHas('pendingOrders', 1);

        $this->actingAs($owner)->patch(route('admin.orders.status', $legacyNew), [
            'status' => Order::STATUS_DIKONFIRMASI,
            'payment_status' => 'belum_bayar',
        ])->assertRedirect();
        $this->assertSame(Order::STATUS_DIKONFIRMASI, $legacyNew->fresh()->status);

        // Legacy 'dikirim' visible on delivery dashboard and can transition to 'diserahkan'
        $this->actingAs($delivery)->get(route('delivery.dashboard'))
            ->assertSee($legacyShipping->order_number);

        $this->actingAs($delivery)->patch(route('delivery.orders.status', $legacyShipping), [
            'status' => Order::STATUS_DISERAHKAN,
        ])->assertRedirect();
        $this->assertSame(Order::STATUS_DISERAHKAN, $legacyShipping->fresh()->status);
    }

    public function test_history_recording_works_with_mysql_style_notes_and_created_at_columns(): void
    {
        // Simulate MySQL schema (notes + created_at instead of note + changed_at)
        Schema::table('order_status_histories', function ($table) {
            $table->renameColumn('note', 'notes');
            $table->renameColumn('changed_at', 'created_at');
        });

        $owner = User::factory()->create(['role' => 'owner']);
        $order = $this->makeOrder(['status' => Order::STATUS_MENUNGGU_KONFIRMASI]);

        $service = new OrderStatusTransitionService();
        $service->transition($order, Order::STATUS_DIKONFIRMASI, $owner, 'Kompatibel MySQL');

        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'previous_status' => Order::STATUS_MENUNGGU_KONFIRMASI,
            'new_status' => Order::STATUS_DIKONFIRMASI,
            'notes' => 'Kompatibel MySQL',
        ]);

        $histories = $order->statusHistories()->get();
        $this->assertCount(1, $histories);
        $this->assertSame('Kompatibel MySQL', $histories->first()->note_display);
    }

    public function test_transition_rolls_back_order_status_if_history_insert_fails(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $order = $this->makeOrder(['status' => Order::STATUS_MENUNGGU_KONFIRMASI]);

        // Force OrderStatusHistory creation to fail via Eloquent event hook
        OrderStatusHistory::creating(function () {
            throw new \RuntimeException('Simulated history failure');
        });

        $service = new OrderStatusTransitionService();

        try {
            $service->transition($order, Order::STATUS_DIKONFIRMASI, $owner);
            $this->fail('Expected RuntimeException was not thrown.');
        } catch (\RuntimeException $e) {
            $this->assertSame('Simulated history failure', $e->getMessage());
        } finally {
            OrderStatusHistory::flushEventListeners();
        }

        $this->assertSame(Order::STATUS_MENUNGGU_KONFIRMASI, $order->fresh()->status);
        $this->assertDatabaseCount('order_status_histories', 0);
    }
}
