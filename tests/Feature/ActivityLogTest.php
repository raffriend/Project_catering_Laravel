<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\CateringPackage;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\OrderStatusTransitionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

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
            'item_name' => 'Paket Hemat Katering',
            'unit_price' => 25000,
            'quantity' => 10,
            'subtotal' => 250000,
        ]);

        return $order;
    }

    public function test_login_and_logout_are_logged_without_passwords(): void
    {
        $owner = User::factory()->create([
            'role' => 'owner',
            'password' => Hash::make('secret123'),
        ]);

        $this->post('/login', [
            'email' => $owner->email,
            'password' => 'secret123',
        ])->assertRedirect(route('admin.dashboard'));

        $loginLog = ActivityLog::where('action', 'auth.login')->first();
        $this->assertNotNull($loginLog);
        $this->assertSame($owner->id, $loginLog->user_id);
        $this->assertSame('owner', $loginLog->user_role);
        $this->assertStringNotContainsString('secret123', json_encode($loginLog->toArray()));

        $this->post('/logout')->assertRedirect(route('home'));

        $logoutLog = ActivityLog::where('action', 'auth.logout')->first();
        $this->assertNotNull($logoutLog);
        $this->assertSame($owner->id, $logoutLog->user_id);
        $this->assertSame('owner', $logoutLog->user_role);
    }

    public function test_staff_lifecycle_actions_are_logged_without_sensitive_values(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);

        // 1. Create staff
        $this->actingAs($owner)->post(route('admin.staff.store'), [
            'name' => 'Staf Uji',
            'email' => 'staf.uji@kedaiagung.com',
            'phone' => '081234567890',
            'address' => 'Jl. Mawar No. 1',
            'role' => 'cook',
            'password' => 'RahasiaStaf123',
            'password_confirmation' => 'RahasiaStaf123',
        ])->assertRedirect(route('admin.staff.index'));

        $staff = User::where('email', 'staf.uji@kedaiagung.com')->firstOrFail();

        $createLog = ActivityLog::where('action', 'staff.created')->first();
        $this->assertNotNull($createLog);
        $this->assertSame($owner->id, $createLog->user_id);
        $this->assertSame($staff->id, $createLog->subject_id);
        $this->assertArrayNotHasKey('password', $createLog->new_values ?? []);
        $this->assertStringNotContainsString('RahasiaStaf123', json_encode($createLog->toArray()));

        // 2. Update info & role
        $this->actingAs($owner)->put(route('admin.staff.update', $staff), [
            'name' => 'Staf Uji Baru',
            'email' => 'staf.uji@kedaiagung.com',
            'phone' => '08199999999',
            'address' => 'Jl. Melati No. 2',
            'role' => 'delivery',
        ])->assertRedirect(route('admin.staff.show', $staff->id));

        $updateLog = ActivityLog::where('action', 'staff.updated')->first();
        $this->assertNotNull($updateLog);
        $this->assertSame('Staf Uji', $updateLog->old_values['name']);
        $this->assertSame('Staf Uji Baru', $updateLog->new_values['name']);

        $roleLog = ActivityLog::where('action', 'staff.role_changed')->first();
        $this->assertNotNull($roleLog);
        $this->assertSame('cook', $roleLog->old_values['role']);
        $this->assertSame('delivery', $roleLog->new_values['role']);

        // 3. Deactivate & Activate
        $this->actingAs($owner)->patch(route('admin.staff.toggle-status', $staff))->assertRedirect();
        $deactivateLog = ActivityLog::where('action', 'staff.deactivated')->first();
        $this->assertNotNull($deactivateLog);
        $this->assertTrue($deactivateLog->old_values['is_active']);
        $this->assertFalse($deactivateLog->new_values['is_active']);

        $this->actingAs($owner)->patch(route('admin.staff.toggle-status', $staff))->assertRedirect();
        $activateLog = ActivityLog::where('action', 'staff.activated')->first();
        $this->assertNotNull($activateLog);
        $this->assertFalse($activateLog->old_values['is_active']);
        $this->assertTrue($activateLog->new_values['is_active']);

        // 4. Reset password (no password leaked)
        $this->actingAs($owner)->patch(route('admin.staff.reset-password', $staff), [
            'password' => 'NewSuperSecret99',
            'password_confirmation' => 'NewSuperSecret99',
        ])->assertRedirect();

        $resetLog = ActivityLog::where('action', 'staff.password_reset')->first();
        $this->assertNotNull($resetLog);
        $this->assertNull($resetLog->old_values);
        $this->assertNull($resetLog->new_values);
        $this->assertStringNotContainsString('NewSuperSecret99', json_encode($resetLog->toArray()));
    }

    public function test_order_creation_status_transition_without_duplication_and_cancellation_reviews_are_logged(): void
    {
        $package = CateringPackage::create([
            'name' => 'Paket Audit',
            'slug' => 'paket-audit',
            'price_per_package' => 25000,
            'min_order' => 10,
            'is_active' => true,
        ]);

        $customer = User::factory()->create(['role' => 'customer']);
        $owner = User::factory()->create(['role' => 'owner']);
        $cook = User::factory()->create(['role' => 'cook']);

        // Order creation
        $this->actingAs($customer)->post(route('order.submit'), [
            'catering_service_type' => 'household',
            'order_type' => 'catering_paket',
            'customer_name' => $customer->name,
            'customer_phone' => '081234567890',
            'metode_penyerahan' => 'antar',
            'delivery_address' => 'Jl. Sudirman No. 10',
            'delivery_date' => now()->addDay()->format('Y-m-d'),
            'delivery_time' => '11:00',
            'subscription_period' => '1 Minggu',
            'package_id' => $package->id,
            'package_quantity' => 10,
        ])->assertRedirect();

        $order = Order::firstOrFail();
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'order.created',
            'user_id' => $customer->id,
            'subject_type' => Order::class,
            'subject_id' => $order->id,
        ]);

        // Status transition logs exactly once per transition
        $this->actingAs($owner)->patch(route('admin.orders.status', $order), [
            'status' => Order::STATUS_DIKONFIRMASI,
            'payment_status' => 'lunas',
        ])->assertRedirect();

        $this->actingAs($cook)->patch(route('cook.orders.status', $order), [
            'status' => Order::STATUS_DIPROSES,
        ])->assertRedirect();

        $statusLogs = ActivityLog::where('action', 'order.status_changed')
            ->where('subject_id', $order->id)
            ->orderBy('id')
            ->get();

        $this->assertCount(2, $statusLogs);
        $this->assertSame($owner->id, $statusLogs[0]->user_id);
        $this->assertSame('menunggu_konfirmasi', $statusLogs[0]->old_values['status']);
        $this->assertSame('dikonfirmasi', $statusLogs[0]->new_values['status']);
        $this->assertSame($cook->id, $statusLogs[1]->user_id);
        $this->assertSame('dikonfirmasi', $statusLogs[1]->old_values['status']);
        $this->assertSame('diproses', $statusLogs[1]->new_values['status']);

        // Cancellation approved & rejected
        $orderForApprove = $this->createOrderFor($customer, ['order_number' => 'ORD-LOG-APP']);
        $this->actingAs($customer)->post(route('customer.order.request-cancellation', $orderForApprove), [
            'cancellation_reason' => 'Berubah rencana',
        ])->assertRedirect();
        $this->actingAs($owner)->post(route('admin.orders.cancellation.review', $orderForApprove), [
            'decision' => 'approve',
            'review_note' => 'Disetujui owner',
        ])->assertRedirect();

        $this->assertSame(
            1,
            ActivityLog::where('action', 'order.cancellation_approved')->where('subject_id', $orderForApprove->id)->count()
        );
        $this->assertSame(
            1,
            ActivityLog::where('action', 'order.status_changed')->where('subject_id', $orderForApprove->id)->count()
        );

        $orderForReject = $this->createOrderFor($customer, ['order_number' => 'ORD-LOG-REJ']);
        $this->actingAs($customer)->post(route('customer.order.request-cancellation', $orderForReject), [
            'cancellation_reason' => 'Salah klik',
        ])->assertRedirect();
        $this->actingAs($owner)->post(route('admin.orders.cancellation.review', $orderForReject), [
            'decision' => 'reject',
            'review_note' => 'Tetap lanjut',
        ])->assertRedirect();

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'order.cancellation_rejected',
            'subject_id' => $orderForReject->id,
            'user_id' => $owner->id,
        ]);
    }

    public function test_actor_comes_from_server_auth_and_sensitive_fields_are_stripped(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $otherUser = User::factory()->create(['role' => 'cashier']);

        // Spoofed user_id in request must be ignored
        $this->actingAs($owner)->post(route('admin.staff.store'), [
            'user_id' => $otherUser->id,
            'name' => 'Staf Aman',
            'email' => 'staf.aman@kedaiagung.com',
            'phone' => '081234567890',
            'role' => 'cook',
            'password' => 'AmanPassword123',
            'password_confirmation' => 'AmanPassword123',
        ])->assertRedirect();

        $log = ActivityLog::where('action', 'staff.created')->latest('id')->firstOrFail();
        $this->assertSame($owner->id, $log->user_id);
        $this->assertNotSame($otherUser->id, $log->user_id);

        // Direct ActivityLogService sanitization test
        $service = app(ActivityLogService::class);
        $entry = $service->log(
            'system.check',
            'Uji sanitasi data sensitif',
            null,
            [
                'password' => 'plain123',
                'remember_token' => 'tok123',
                'app_key' => 'base64:secret',
                'session_id' => 'sess123',
                'name' => 'Lama',
            ],
            [
                'password_confirmation' => 'plain123',
                'api_token' => 'xyz',
                'name' => 'Baru',
            ],
            $owner
        );

        $this->assertNotNull($entry);
        $this->assertSame(['name' => 'Lama'], $entry->old_values);
        $this->assertSame(['name' => 'Baru'], $entry->new_values);
    }

    public function test_only_strict_owner_can_access_activity_logs_and_logs_are_append_only(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $log = ActivityLog::create([
            'user_id' => $owner->id,
            'user_name' => $owner->name,
            'user_role' => 'owner',
            'action' => 'auth.login',
            'description' => 'Owner login',
            'created_at' => now(),
        ]);

        // Anonymous redirected to login
        $this->get(route('admin.activity-logs.index'))->assertRedirect('/login');

        $this->actingAs($owner)->get(route('admin.activity-logs.index'))->assertStatus(200);
        $this->actingAs($owner)->get(route('admin.activity-logs.show', $log))->assertStatus(200);

        $forbiddenRoles = ['admin', 'cashier', 'cook', 'delivery', 'instansi_admin', 'customer'];
        foreach ($forbiddenRoles as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->actingAs($user)->get(route('admin.activity-logs.index'))->assertStatus(403);
            $this->actingAs($user)->get(route('admin.activity-logs.show', $log))->assertStatus(403);
        }

        // No edit/update/delete routes exist
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('admin.activity-logs.edit'));
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('admin.activity-logs.update'));
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('admin.activity-logs.destroy'));
    }

    public function test_deleted_actor_logs_remain_visible_and_index_supports_filters_and_pagination(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $tempAdmin = User::factory()->create(['name' => 'Admin Sementara', 'role' => 'admin']);
        $order = $this->createOrderFor($owner);

        $service = new OrderStatusTransitionService();
        $service->transition($order, Order::STATUS_DIKONFIRMASI, $tempAdmin);

        // Delete actor account
        $tempAdmin->delete();

        $log = ActivityLog::where('action', 'order.status_changed')->firstOrFail();
        $this->assertNull($log->user_id);
        $this->assertSame('Admin Sementara', $log->user_name);
        $this->assertSame('admin', $log->user_role);

        $this->actingAs($owner)->get(route('admin.activity-logs.index'))
            ->assertStatus(200)
            ->assertSee('Admin Sementara (Akun Dihapus)');

        // Create 18 more logs to verify pagination (15 per page) and filters
        for ($i = 1; $i <= 18; $i++) {
            ActivityLog::create([
                'user_id' => $owner->id,
                'user_name' => $owner->name,
                'user_role' => 'owner',
                'action' => 'staff.updated',
                'description' => "Aktivitas filter uji #{$i}",
                'created_at' => now()->subDays($i > 10 ? 5 : 0),
            ]);
        }

        $this->actingAs($owner)->get(route('admin.activity-logs.index'))
            ->assertStatus(200)
            ->assertViewHas('logs', fn ($paginator) => $paginator->count() === 15 && $paginator->total() === 19);

        // Filter by action, role, search, and date range
        $this->actingAs($owner)->get(route('admin.activity-logs.index', [
            'action' => 'order.status_changed',
            'role' => 'admin',
            'search' => 'Admin Sementara',
            'date_from' => now()->format('Y-m-d'),
            'date_to' => now()->format('Y-m-d'),
        ]))
            ->assertStatus(200)
            ->assertViewHas('logs', fn ($paginator) => $paginator->total() === 1)
            ->assertSee('Admin Sementara (Akun Dihapus)');
    }
}
