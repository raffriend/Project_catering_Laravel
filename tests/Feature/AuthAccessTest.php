<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAccessTest extends TestCase
{
    use RefreshDatabase;

    private function createOrderFor(User $user, array $overrides = []): Order
    {
        return Order::create(array_merge([
            'order_number' => 'ORD-' . uniqid(),
            'user_id' => $user->id,
            'order_type' => 'catering_paket',
            'catering_service_type' => 'household',
            'customer_name' => $user->name,
            'customer_phone' => '08123456789',
            'delivery_address' => 'Jl. Melati No. 1',
            'delivery_date' => now()->addDay()->format('Y-m-d'),
            'delivery_time' => '10:00',
            'subtotal' => 250000,
            'total_amount' => 250000,
        ], $overrides));
    }

    public function test_anonymous_cannot_access_internal_pages(): void
    {
        $this->get('/admin/dashboard')->assertRedirect('/login');
        $this->get('/admin/orders')->assertRedirect('/login');
        $this->get('/admin/payments')->assertRedirect('/login');
        $this->get('/admin/customers')->assertRedirect('/login');
        $this->get('/admin/reports')->assertRedirect('/login');
        $this->get('/admin/menus')->assertRedirect('/login');
        $this->get('/admin/categories')->assertRedirect('/login');
        $this->get('/admin/daily-menus')->assertRedirect('/login');
        $this->get('/admin/packages')->assertRedirect('/login');
        $this->get('/admin/promotions')->assertRedirect('/login');
        $this->get('/admin/production/schedule')->assertRedirect('/login');
        $this->get('/customer/dashboard')->assertRedirect('/login');
        $this->get('/cook/dashboard')->assertRedirect('/login');
        $this->get('/delivery/dashboard')->assertRedirect('/login');
        $this->get('/instansi/dashboard')->assertRedirect('/login');
        $this->get('/pesan-katering')->assertRedirect('/login');
        $this->get('/lacak-pesanan')->assertRedirect('/login');

        $customer = User::factory()->create(['role' => 'customer']);
        $order = $this->createOrderFor($customer);
        $this->get(route('order.summary', $order->order_number))->assertRedirect('/login');
    }

    public function test_login_validation_and_invalid_credentials(): void
    {
        $user = User::factory()->create([
            'role' => 'owner',
            'password' => Hash::make('secret123'),
        ]);

        // Empty email and password
        $this->post('/login', [])->assertSessionHasErrors(['email', 'password']);

        // Invalid email format
        $this->post('/login', [
            'email' => 'not-an-email',
            'password' => 'secret123',
        ])->assertSessionHasErrors(['email']);

        // Wrong password
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertSessionHasErrors(['email']);

        $this->assertGuest();
    }

    public function test_owner_can_login_and_access_manager_and_reports(): void
    {
        $owner = User::factory()->create([
            'role' => 'owner',
            'password' => Hash::make('secret123'),
        ]);

        $response = $this->post('/login', [
            'email' => $owner->email,
            'password' => 'secret123',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($owner);

        $this->actingAs($owner)->get('/admin/dashboard')->assertStatus(200);
        $this->actingAs($owner)->get('/admin/orders')->assertStatus(200);
        $this->actingAs($owner)->get('/admin/payments')->assertStatus(200);
        $this->actingAs($owner)->get('/admin/customers')->assertStatus(200);
        $this->actingAs($owner)->get('/admin/categories')->assertStatus(200);
        $this->actingAs($owner)->get('/admin/menus')->assertStatus(200);
        $this->actingAs($owner)->get('/admin/daily-menus')->assertStatus(200);
        $this->actingAs($owner)->get('/admin/packages')->assertStatus(200);
        $this->actingAs($owner)->get('/admin/promotions')->assertStatus(200);
        $this->actingAs($owner)->get('/admin/reports')->assertStatus(200);
        $this->actingAs($owner)->get('/admin/production/schedule')->assertStatus(200);
        $this->actingAs($owner)->get('/cook/dashboard')->assertStatus(200);
        $this->actingAs($owner)->get('/delivery/dashboard')->assertStatus(200);
        $this->actingAs($owner)->get('/instansi/dashboard')->assertStatus(200);
        $this->actingAs($owner)->get('/customer/dashboard')->assertStatus(403);
    }

    public function test_admin_can_login_and_access_manager_pages(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'password' => Hash::make('secret123'),
        ]);

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'secret123',
        ])->assertRedirect(route('admin.dashboard'));

        $this->actingAs($admin)->get('/admin/dashboard')->assertStatus(200);
        $this->actingAs($admin)->get('/admin/orders')->assertStatus(200);
        $this->actingAs($admin)->get('/admin/reports')->assertStatus(200);
        $this->actingAs($admin)->get('/admin/menus')->assertStatus(200);
        $this->actingAs($admin)->get('/admin/production/schedule')->assertStatus(200);
        $this->actingAs($admin)->get('/customer/dashboard')->assertStatus(403);
    }

    public function test_cashier_can_access_catering_payment_admin_but_blocked_from_owner_reports_and_menus(): void
    {
        $cashier = User::factory()->create([
            'role' => 'cashier',
            'password' => Hash::make('secret123'),
        ]);

        $this->post('/login', [
            'email' => $cashier->email,
            'password' => 'secret123',
        ])->assertRedirect(route('admin.dashboard'));

        $this->actingAs($cashier)->get('/admin/dashboard')
            ->assertStatus(200)
            ->assertDontSee('Pendapatan Hari Ini');
        $this->actingAs($cashier)->get('/admin/payments')->assertStatus(200);
        $this->actingAs($cashier)->get('/admin/orders')->assertStatus(200);
        $this->actingAs($cashier)->get('/admin/customers')->assertStatus(200);

        $this->actingAs($cashier)->get('/admin/reports')->assertRedirect(route('admin.dashboard'));
        $this->actingAs($cashier)->get('/admin/menus')->assertRedirect(route('admin.dashboard'));
        $this->actingAs($cashier)->get('/admin/categories')->assertRedirect(route('admin.dashboard'));
        $this->actingAs($cashier)->get('/admin/daily-menus')->assertRedirect(route('admin.dashboard'));
        $this->actingAs($cashier)->get('/admin/packages')->assertRedirect(route('admin.dashboard'));
        $this->actingAs($cashier)->get('/admin/promotions')->assertRedirect(route('admin.dashboard'));

        $this->actingAs($cashier)->get('/admin/production/schedule')->assertStatus(403);
        $this->actingAs($cashier)->get('/cook/dashboard')->assertStatus(403);
        $this->actingAs($cashier)->get('/delivery/dashboard')->assertStatus(403);
        $this->actingAs($cashier)->get('/instansi/dashboard')->assertStatus(403);
        $this->actingAs($cashier)->get('/customer/dashboard')->assertStatus(403);
    }

    public function test_customer_can_login_and_access_own_dashboard_but_blocked_from_admin(): void
    {
        $customer = User::factory()->create([
            'role' => 'customer',
            'password' => Hash::make('secret123'),
        ]);

        $this->post('/login', [
            'email' => $customer->email,
            'password' => 'secret123',
        ])->assertRedirect(route('customer.dashboard'));

        $this->actingAs($customer)->get('/customer/dashboard')->assertStatus(200);
        $this->actingAs($customer)->get('/admin/dashboard')->assertRedirect(route('customer.dashboard'));
        $this->actingAs($customer)->get('/admin/orders')->assertRedirect(route('customer.dashboard'));
        $this->actingAs($customer)->get('/admin/reports')->assertRedirect(route('customer.dashboard'));
        $this->actingAs($customer)->get('/admin/production/schedule')->assertStatus(403);
        $this->actingAs($customer)->get('/cook/dashboard')->assertStatus(403);
        $this->actingAs($customer)->get('/delivery/dashboard')->assertStatus(403);
        $this->actingAs($customer)->get('/instansi/dashboard')->assertStatus(403);
    }

    public function test_cook_can_access_production_dashboard_and_schedule_and_blocked_from_finance(): void
    {
        $cook = User::factory()->create([
            'role' => 'cook',
            'password' => Hash::make('secret123'),
        ]);

        $this->post('/login', [
            'email' => $cook->email,
            'password' => 'secret123',
        ])->assertRedirect(route('cook.dashboard'));

        $this->actingAs($cook)->get('/cook/dashboard')->assertStatus(200);
        $this->actingAs($cook)->get('/admin/production/schedule')->assertStatus(200);
        $this->actingAs($cook)->get('/admin/dashboard')->assertRedirect(route('cook.dashboard'));
        $this->actingAs($cook)->get('/admin/payments')->assertRedirect(route('cook.dashboard'));
        $this->actingAs($cook)->get('/admin/reports')->assertRedirect(route('cook.dashboard'));
        $this->actingAs($cook)->get('/delivery/dashboard')->assertStatus(403);
        $this->actingAs($cook)->get('/instansi/dashboard')->assertStatus(403);
        $this->actingAs($cook)->get('/customer/dashboard')->assertStatus(403);
    }

    public function test_delivery_can_access_delivery_dashboard_and_blocked_from_manager(): void
    {
        $delivery = User::factory()->create([
            'role' => 'delivery',
            'password' => Hash::make('secret123'),
        ]);

        $this->post('/login', [
            'email' => $delivery->email,
            'password' => 'secret123',
        ])->assertRedirect(route('delivery.dashboard'));

        $this->actingAs($delivery)->get('/delivery/dashboard')->assertStatus(200);
        $this->actingAs($delivery)->get('/admin/dashboard')->assertRedirect(route('delivery.dashboard'));
        $this->actingAs($delivery)->get('/admin/production/schedule')->assertStatus(403);
        $this->actingAs($delivery)->get('/cook/dashboard')->assertStatus(403);
        $this->actingAs($delivery)->get('/instansi/dashboard')->assertStatus(403);
        $this->actingAs($delivery)->get('/customer/dashboard')->assertStatus(403);
    }

    public function test_instansi_admin_login_redirect_and_only_sees_own_institution_orders(): void
    {
        $instansiA = User::factory()->create([
            'role' => 'instansi_admin',
            'password' => Hash::make('secret123'),
        ]);
        $instansiB = User::factory()->create(['role' => 'instansi_admin']);

        $this->post('/login', [
            'email' => $instansiA->email,
            'password' => 'secret123',
        ])->assertRedirect(route('instansi.dashboard'));

        $orderA = $this->createOrderFor($instansiA, [
            'order_number' => 'ORD-INST-A',
            'catering_service_type' => 'institution',
            'customer_name' => 'Instansi A',
            'institution_name' => 'Dinas A',
            'customer_phone' => '08111',
            'delivery_address' => 'Alamat A',
            'total_amount' => 500000,
        ]);

        $orderB = $this->createOrderFor($instansiB, [
            'order_number' => 'ORD-INST-B',
            'catering_service_type' => 'institution',
            'customer_name' => 'Instansi B',
            'institution_name' => 'Dinas B',
            'customer_phone' => '08222',
            'delivery_address' => 'Alamat B',
            'total_amount' => 700000,
        ]);

        $this->actingAs($instansiA)->get('/instansi/dashboard')
            ->assertStatus(200)
            ->assertSee('ORD-INST-A')
            ->assertDontSee('ORD-INST-B');

        $this->actingAs($instansiA)->post(route('instansi.orders.request-change', $orderB->id), [
            'change_note' => 'Coba ubah pesanan instansi lain',
        ])->assertStatus(403);

        $this->actingAs($instansiA)->get('/admin/dashboard')->assertRedirect(route('instansi.dashboard'));
        $this->actingAs($instansiA)->get('/admin/production/schedule')->assertStatus(403);
        $this->actingAs($instansiA)->get('/cook/dashboard')->assertStatus(403);
        $this->actingAs($instansiA)->get('/delivery/dashboard')->assertStatus(403);
        $this->actingAs($instansiA)->get('/customer/dashboard')->assertStatus(403);
    }

    public function test_authenticated_users_redirected_to_own_dashboard_from_login_and_register(): void
    {
        $rolesAndRoutes = [
            'owner' => 'admin.dashboard',
            'admin' => 'admin.dashboard',
            'cashier' => 'admin.dashboard',
            'cook' => 'cook.dashboard',
            'delivery' => 'delivery.dashboard',
            'instansi_admin' => 'instansi.dashboard',
            'customer' => 'customer.dashboard',
        ];

        foreach ($rolesAndRoutes as $role => $routeName) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)->get('/login')->assertRedirect(route($routeName));
            $this->actingAs($user)->get('/register')->assertRedirect(route($routeName));
        }
    }

    public function test_stale_cross_role_intended_url_does_not_cause_403_after_login(): void
    {
        $customer = User::factory()->create([
            'role' => 'customer',
            'password' => Hash::make('secret123'),
        ]);

        // Anonymous hits cook dashboard -> redirected to login with url.intended=/cook/dashboard
        $this->get('/cook/dashboard')->assertRedirect('/login');

        // Logs in as customer -> should safely go to customer.dashboard instead of 403 on cook.dashboard
        $this->post('/login', [
            'email' => $customer->email,
            'password' => 'secret123',
        ])->assertRedirect(route('customer.dashboard'));
    }

    public function test_customer_cannot_access_other_users_order_summary_tracking_or_mutations(): void
    {
        $customerA = User::factory()->create(['role' => 'customer']);
        $customerB = User::factory()->create(['role' => 'customer']);

        $orderA = $this->createOrderFor($customerA, ['order_number' => 'ORD-CUST-A']);
        $orderB = $this->createOrderFor($customerB, ['order_number' => 'ORD-CUST-B']);

        $testimonialB = Testimonial::create([
            'user_id' => $customerB->id,
            'customer_name' => $customerB->name,
            'rating' => 5,
            'comment' => 'Sangat enak dan memuaskan sekali!',
            'is_active' => true,
        ]);

        // Own order summary & tracking allowed
        $this->actingAs($customerA)->get(route('order.summary', $orderA->order_number))->assertStatus(200);
        $this->actingAs($customerA)->get(route('order.tracking', ['order_number' => $orderA->order_number]))
            ->assertStatus(200)
            ->assertSee('ORD-CUST-A');

        // Other customer's order summary, tracking, and mutations blocked with 403
        $this->actingAs($customerA)->get(route('order.summary', $orderB->order_number))->assertStatus(403);
        $this->actingAs($customerA)->get(route('order.tracking', ['order_number' => $orderB->order_number]))->assertStatus(403);
        $this->actingAs($customerA)->get('/lacak-pesanan?order_number=' . $orderB->order_number)->assertStatus(403);
        $this->actingAs($customerA)->delete(route('customer.testimonial.destroy', $testimonialB->id))->assertStatus(403);
        $this->actingAs($customerA)->post(route('customer.order.pay', $orderB->id), [])->assertStatus(403);
    }

    public function test_logout_invalidates_session_and_revokes_dashboard_access(): void
    {
        $owner = User::factory()->create([
            'role' => 'owner',
            'password' => Hash::make('secret123'),
        ]);

        $this->post('/login', [
            'email' => $owner->email,
            'password' => 'secret123',
        ])->assertRedirect(route('admin.dashboard'));

        $sessionIdBeforeLogout = session()->getId();
        $this->assertAuthenticatedAs($owner);

        $logoutResponse = $this->post('/logout');
        $logoutResponse->assertRedirect(route('home'));
        $this->assertGuest();
        $this->assertNotEquals($sessionIdBeforeLogout, session()->getId());

        // Subsequent requests without session are blocked
        $this->get('/admin/dashboard')->assertRedirect('/login');
    }

    public function test_login_regenerates_session_id_and_public_navbar_links_match_role_dashboards(): void
    {
        $cook = User::factory()->create([
            'role' => 'cook',
            'password' => Hash::make('secret123'),
        ]);

        $this->get('/login')->assertStatus(200);
        $sessionBeforeLogin = session()->getId();

        $this->post('/login', [
            'email' => $cook->email,
            'password' => 'secret123',
        ])->assertRedirect(route('cook.dashboard'));

        $this->assertNotEquals($sessionBeforeLogin, session()->getId());

        $this->actingAs($cook)->get('/')
            ->assertStatus(200)
            ->assertSee(route('cook.dashboard'));

        $delivery = User::factory()->create(['role' => 'delivery']);
        $this->actingAs($delivery)->get('/')
            ->assertStatus(200)
            ->assertSee(route('delivery.dashboard'));

        $instansi = User::factory()->create(['role' => 'instansi_admin']);
        $this->actingAs($instansi)->get('/')
            ->assertStatus(200)
            ->assertSee(route('instansi.dashboard'));
    }

    public function test_public_registration_always_creates_customer_role_and_hashes_password(): void
    {
        $response = $this->post('/register', [
            'name' => 'Pendaftar Baru',
            'email' => 'newuser@example.com',
            'phone' => '081234567890',
            'address' => 'Jl. Baru No. 1',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'owner', // mencoba manipulasi role
        ]);

        $response->assertRedirect(route('order.form'));
        $user = User::where('email', 'newuser@example.com')->first();
        $this->assertNotNull($user);
        $this->assertEquals('customer', $user->role);
        $this->assertNotEquals('password123', $user->password);
        $this->assertTrue(Hash::check('password123', $user->password));
        $this->assertAuthenticatedAs($user);
    }
}
