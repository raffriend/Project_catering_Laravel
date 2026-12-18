<?php

namespace Tests\Feature;

use App\Models\CateringPackage;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\User;
use App\Services\OrderStatusTransitionService;
use App\Services\ReminderService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class NotificationAndReminderTest extends TestCase
{
    use RefreshDatabase;

    private function createPackage(): CateringPackage
    {
        return CateringPackage::create([
            'name' => 'Paket Nusantara',
            'slug' => 'paket-nusantara',
            'price_per_package' => 30000,
            'min_order' => 10,
            'is_active' => true,
        ]);
    }

    private function makeOrder(User $customer, array $overrides = []): Order
    {
        $order = Order::create(array_merge([
            'user_id' => $customer->id,
            'order_type' => 'catering_paket',
            'catering_service_type' => 'household',
            'customer_name' => $customer->name,
            'customer_phone' => '081234567890',
            'delivery_address' => 'Jl. Cempaka No. 12',
            'delivery_date' => Carbon::now('Asia/Jakarta')->addDay()->format('Y-m-d'),
            'delivery_time' => '11:00',
            'metode_penyerahan' => Order::DELIVERY_ANTAR,
            'subtotal' => 300000,
            'total_amount' => 300000,
            'status' => Order::STATUS_MENUNGGU_KONFIRMASI,
            'payment_status' => 'belum_bayar',
        ], $overrides));

        OrderItem::create([
            'order_id' => $order->id,
            'item_name' => 'Paket Nusantara',
            'unit_price' => 30000,
            'quantity' => 10,
            'subtotal' => 300000,
        ]);

        return $order;
    }

    public function test_owner_cashier_and_customer_receive_notifications_for_new_order_with_correct_order_number_and_links(): void
    {
        $package = $this->createPackage();
        $owner = User::factory()->create(['role' => 'owner']);
        $cashier = User::factory()->create(['role' => 'cashier']);
        $customer = User::factory()->create(['role' => 'customer']);
        $otherCustomer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)->post(route('order.submit'), [
            'catering_service_type' => 'household',
            'order_type' => 'catering_paket',
            'customer_name' => $customer->name,
            'customer_phone' => '081234567890',
            'metode_penyerahan' => 'antar',
            'delivery_address' => 'Jl. Mawar No. 5',
            'delivery_date' => now()->addDays(2)->format('Y-m-d'),
            'delivery_time' => '11:00',
            'subscription_period' => '1 Minggu',
            'package_id' => $package->id,
            'package_quantity' => 10,
        ])->assertRedirect();

        $order = Order::firstOrFail();

        // Owner receives notification linking to admin.orders.show
        $ownerNotif = $owner->notifications()->first();
        $this->assertNotNull($ownerNotif);
        $this->assertSame($order->order_number, $ownerNotif->data['order_number']);
        $this->assertSame(route('admin.orders.show', $order->id), $ownerNotif->data['url']);

        // Cashier receives notification linking to admin.orders.show (never owner-only route)
        $cashierNotif = $cashier->notifications()->first();
        $this->assertNotNull($cashierNotif);
        $this->assertSame($order->order_number, $cashierNotif->data['order_number']);
        $this->assertSame(route('admin.orders.show', $order->id), $cashierNotif->data['url']);

        // Customer receives notification linking to order.tracking
        $custNotif = $customer->notifications()->first();
        $this->assertNotNull($custNotif);
        $this->assertSame($order->order_number, $custNotif->data['order_number']);
        $this->assertSame(route('order.tracking', ['order_number' => $order->order_number]), $custNotif->data['url']);

        // Other customer receives nothing
        $this->assertCount(0, $otherCustomer->notifications);
    }

    public function test_payment_submission_verification_cancellation_and_status_transitions_trigger_targeted_notifications(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $cashier = User::factory()->create(['role' => 'cashier']);
        $cook = User::factory()->create(['role' => 'cook']);
        $customer = User::factory()->create(['role' => 'customer']);

        $order = $this->makeOrder($customer);

        // 1. Customer submits payment proof -> Cashier notified
        $this->actingAs($customer)->post(route('customer.order.pay', $order), [
            'amount' => 300000,
            'payment_method' => 'transfer',
            'payment_type' => 'full',
            'proof_image' => UploadedFile::fake()->image('bukti.jpg'),
        ])->assertRedirect();

        $payment = Payment::firstOrFail();
        $cashierPayNotif = $cashier->notifications()->latest()->first();
        $this->assertNotNull($cashierPayNotif);
        $this->assertSame('payment_submitted', $cashierPayNotif->data['category']);
        $this->assertSame(route('admin.payments.show', $payment->id), $cashierPayNotif->data['url']);

        // 2. Cashier verifies payment -> Owner & Customer notified
        $this->actingAs($cashier)->post(route('admin.payments.verify', $payment), [
            'status' => 'diterima',
            'notes' => 'Dana masuk',
        ])->assertRedirect();

        $this->assertSame('lunas', $order->fresh()->payment_status);

        $ownerVerifyNotif = $owner->notifications()->where('data->category', 'payment_verified')->first();
        $this->assertNotNull($ownerVerifyNotif);
        $this->assertSame($order->order_number, $ownerVerifyNotif->data['order_number']);

        $custVerifyNotif = $customer->notifications()->where('data->category', 'payment_verified')->first();
        $this->assertNotNull($custVerifyNotif);
        $this->assertSame($order->order_number, $custVerifyNotif->data['order_number']);

        // 3. Payment verification confirmed order -> Cook transitions diproses -> siap
        $this->assertSame(Order::STATUS_DIKONFIRMASI, $order->fresh()->status);
        $transitionService = app(OrderStatusTransitionService::class);
        $transitionService->transition($order->fresh(), Order::STATUS_DIPROSES, $cook);
        $transitionService->transition($order->fresh(), Order::STATUS_SIAP, $cook);

        $statusNotifs = $customer->notifications()->where('data->category', 'order_status_changed')->get();
        $this->assertCount(3, $statusNotifs);
        foreach ($statusNotifs as $n) {
            $this->assertSame($order->order_number, $n->data['order_number']);
            $this->assertSame(route('order.tracking', ['order_number' => $order->order_number]), $n->data['url']);
        }

        // 4. Cancellation request -> Owner & Cashier notified
        $cancelOrder = $this->makeOrder($customer);
        $this->actingAs($customer)->post(route('customer.order.request-cancellation', $cancelOrder), [
            'cancellation_reason' => 'Acara dibatalkan mendadak',
        ])->assertRedirect();

        $this->assertNotNull(
            $owner->notifications()->where('data->category', 'cancellation_requested')->where('data->order_id', $cancelOrder->id)->first()
        );
        $this->assertNotNull(
            $cashier->notifications()->where('data->category', 'cancellation_requested')->where('data->order_id', $cancelOrder->id)->first()
        );
    }

    public function test_mark_as_read_mark_all_as_read_badge_count_idor_and_persistence_across_logout_login(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $customerA = User::factory()->create([
            'role' => 'customer',
            'password' => Hash::make('secret123'),
        ]);
        $customerB = User::factory()->create(['role' => 'customer']);

        $order1 = $this->makeOrder($customerA);
        $order2 = $this->makeOrder($customerA);

        $transitionService = app(OrderStatusTransitionService::class);
        $transitionService->transition($order1, Order::STATUS_DIKONFIRMASI, $owner);
        $transitionService->transition($order2, Order::STATUS_DIKONFIRMASI, $owner);

        $this->assertSame(2, $customerA->unreadNotifications()->count());

        // Customer A sees unread badge on dashboard
        $this->actingAs($customerA)->get(route('customer.dashboard'))
            ->assertStatus(200)
            ->assertSee('notificationUnreadBadge')
            ->assertSee($order1->order_number);

        $notif1 = $customerA->notifications()->firstOrFail();

        // Customer B CANNOT read, mark read, or open Customer A's notification (IDOR protection)
        $this->actingAs($customerB)->post(route('notifications.read', $notif1->id))->assertStatus(404);
        $this->actingAs($customerB)->get(route('notifications.open', $notif1->id))->assertStatus(404);

        // Spoofed user_id in request cannot read or mark Customer A's notifications
        $this->actingAs($customerB)->get(route('notifications.index', ['user_id' => $customerA->id]))
            ->assertStatus(200)
            ->assertDontSee($order1->order_number);

        // Customer A marks one notification as read -> unread count becomes 1
        $this->actingAs($customerA)->post(route('notifications.read', $notif1->id))
            ->assertRedirect();
        $this->assertSame(1, $customerA->fresh()->unreadNotifications()->count());

        // Customer A opens second notification via notifications.open -> marks read & redirects to tracking
        $notif2 = $customerA->notifications()->whereNull('read_at')->firstOrFail();
        $this->actingAs($customerA)->get(route('notifications.open', $notif2->id))
            ->assertRedirect($notif2->data['url']);
        $this->assertSame(0, $customerA->fresh()->unreadNotifications()->count());

        // Create one more unread notification and test markAllAsRead
        $transitionService->transition($order1, Order::STATUS_DIPROSES, $owner);
        $this->assertSame(1, $customerA->fresh()->unreadNotifications()->count());

        $this->actingAs($customerA)->post(route('notifications.read-all'))->assertRedirect();
        $this->assertSame(0, $customerA->fresh()->unreadNotifications()->count());

        // Notifications persist across logout and login again
        $this->actingAs($customerA)->post(route('logout'))->assertRedirect(route('home'));
        $this->post('/login', [
            'email' => $customerA->email,
            'password' => 'secret123',
        ])->assertRedirect(route('customer.dashboard'));

        $this->actingAs($customerA)->get(route('notifications.index'))
            ->assertStatus(200)
            ->assertSee($order1->order_number)
            ->assertSee($order2->order_number);
    }

    public function test_scheduler_reminders_respect_conditions_and_are_strictly_idempotent(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $cashier = User::factory()->create(['role' => 'cashier']);
        $customer = User::factory()->create(['role' => 'customer']);

        $jakartaNow = Carbon::create(2026, 12, 5, 10, 0, 0, 'Asia/Jakarta');

        // 1. Active unpaid order created 3 hours ago and delivery in 12 hours -> gets payment & schedule reminders
        $activeOrder = $this->makeOrder($customer, [
            'delivery_date' => $jakartaNow->copy()->addHours(12)->format('Y-m-d'),
            'delivery_time' => $jakartaNow->copy()->addHours(12)->format('H:i:s'),
            'status' => Order::STATUS_DIKONFIRMASI,
            'payment_status' => 'belum_bayar',
        ]);
        Order::whereKey($activeOrder->id)->update(['created_at' => $jakartaNow->copy()->subHours(3)]);

        // 2. Order with unverified payment uploaded 3 hours ago -> Cashier gets payment verification reminder
        $pendingVerifyOrder = $this->makeOrder($customer, [
            'delivery_date' => $jakartaNow->copy()->addDays(3)->format('Y-m-d'),
            'delivery_time' => '11:00:00',
            'status' => Order::STATUS_DIKONFIRMASI,
            'payment_status' => 'belum_bayar',
        ]);
        Payment::create([
            'order_id' => $pendingVerifyOrder->id,
            'payment_number' => 'PAY-REM-001',
            'amount' => 300000,
            'payment_method' => 'transfer',
            'payment_type' => 'full',
            'status' => 'menunggu_konfirmasi',
            'payment_date' => $jakartaNow->copy()->subHours(3),
        ]);

        // 3. Cancelled order with upcoming schedule -> MUST NOT receive schedule or payment reminder
        $cancelledOrder = $this->makeOrder($customer, [
            'delivery_date' => $jakartaNow->copy()->addHours(5)->format('Y-m-d'),
            'delivery_time' => $jakartaNow->copy()->addHours(5)->format('H:i:s'),
            'status' => Order::STATUS_DIBATALKAN,
            'payment_status' => 'belum_bayar',
        ]);

        // 4. Verified & paid ('lunas') order -> MUST NOT receive payment reminder (only schedule reminder)
        $paidOrder = $this->makeOrder($customer, [
            'delivery_date' => $jakartaNow->copy()->addHours(10)->format('Y-m-d'),
            'delivery_time' => $jakartaNow->copy()->addHours(10)->format('H:i:s'),
            'status' => Order::STATUS_DIKONFIRMASI,
            'payment_status' => 'lunas',
        ]);
        Payment::create([
            'order_id' => $paidOrder->id,
            'payment_number' => 'PAY-REM-002',
            'amount' => 300000,
            'payment_method' => 'transfer',
            'payment_type' => 'full',
            'status' => 'diterima',
            'payment_date' => $jakartaNow->copy()->subHours(4),
            'verified_by' => $cashier->id,
            'verified_at' => $jakartaNow->copy()->subHours(3),
        ]);

        $service = app(ReminderService::class);
        $firstRun = $service->run($jakartaNow);

        $this->assertGreaterThan(0, $firstRun['payment_reminders']);
        $this->assertGreaterThan(0, $firstRun['schedule_reminders']);

        // Active unpaid order got customer payment reminder + owner & customer schedule reminders
        $this->assertSame(1, $customer->notifications()->where('data->category', 'payment_reminder')->where('data->order_id', $activeOrder->id)->count());
        $this->assertSame(1, $customer->notifications()->where('data->category', 'schedule_reminder')->where('data->order_id', $activeOrder->id)->count());
        $this->assertSame(1, $owner->notifications()->where('data->category', 'schedule_reminder')->where('data->order_id', $activeOrder->id)->count());

        // Cashier got payment verification reminder for pendingVerifyOrder
        $this->assertSame(1, $cashier->notifications()->where('data->category', 'payment_reminder')->where('data->order_id', $pendingVerifyOrder->id)->count());

        // Cancelled order got ZERO reminders
        $this->assertSame(0, $customer->notifications()->where('data->order_id', $cancelledOrder->id)->count());
        $this->assertSame(0, $owner->notifications()->where('data->order_id', $cancelledOrder->id)->count());

        // Paid ('lunas') order got ZERO payment reminders
        $this->assertSame(0, $customer->notifications()->where('data->category', 'payment_reminder')->where('data->order_id', $paidOrder->id)->count());
        $this->assertSame(0, $cashier->notifications()->where('data->category', 'payment_reminder')->where('data->order_id', $paidOrder->id)->count());

        // Running scheduler again at same time sends ZERO duplicates
        $secondRun = $service->run($jakartaNow);
        $this->assertSame(0, $secondRun['payment_reminders']);
        $this->assertSame(0, $secondRun['schedule_reminders']);

        // Artisan command works cleanly
        $this->assertSame(0, Artisan::call('reminders:send'));
    }
}
