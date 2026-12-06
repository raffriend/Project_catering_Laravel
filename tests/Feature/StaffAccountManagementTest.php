<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StaffAccountManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_view_and_filter_staff_list_without_exposing_passwords(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $cook = User::factory()->create([
            'name' => 'Rudi Dapur',
            'email' => 'rudi.cook@kedaiagung.com',
            'role' => 'cook',
            'is_active' => true,
            'password' => Hash::make('rahasia123'),
        ]);
        $delivery = User::factory()->create([
            'name' => 'Andi Kurir',
            'email' => 'andi.delivery@kedaiagung.com',
            'role' => 'delivery',
            'is_active' => false,
        ]);
        $customer = User::factory()->create([
            'name' => 'Pelanggan Biasa',
            'email' => 'pelanggan.biasa@example.com',
            'role' => 'customer',
        ]);

        $response = $this->actingAs($owner)->get(route('admin.staff.index'));
        $response->assertStatus(200)
            ->assertSee($cook->name)
            ->assertSee($delivery->name)
            ->assertDontSee($customer->name)
            ->assertDontSee($cook->password)
            ->assertDontSee('rahasia123');

        // Filter by role
        $this->actingAs($owner)->get(route('admin.staff.index', ['role' => 'cook']))
            ->assertStatus(200)
            ->assertSee($cook->name)
            ->assertDontSee($delivery->name);

        // Filter by status
        $this->actingAs($owner)->get(route('admin.staff.index', ['status' => 'inactive']))
            ->assertStatus(200)
            ->assertSee($delivery->name)
            ->assertDontSee($cook->name);

        // Search by email
        $this->actingAs($owner)->get(route('admin.staff.index', ['search' => 'rudi.cook']))
            ->assertStatus(200)
            ->assertSee($cook->name)
            ->assertDontSee($delivery->name);
    }

    public function test_owner_can_create_staff_account_and_rejects_invalid_role_or_duplicate_email(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);

        // Reject role outside whitelist (e.g. 'owner' or 'customer')
        $this->actingAs($owner)->post(route('admin.staff.store'), [
            'name' => 'Fake Owner',
            'email' => 'fake.owner@kedaiagung.com',
            'phone' => '081234567890',
            'role' => 'owner',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', ['email' => 'fake.owner@kedaiagung.com']);

        // Valid staff creation
        $this->actingAs($owner)->post(route('admin.staff.store'), [
            'name' => 'Bima Kasir',
            'email' => 'bima.kasir@kedaiagung.com',
            'phone' => '081234567890',
            'address' => 'Jl. Sudirman No. 1',
            'role' => 'cashier',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('admin.staff.index'))
            ->assertSessionHas('success');

        $created = User::where('email', 'bima.kasir@kedaiagung.com')->firstOrFail();
        $this->assertSame('cashier', $created->role);
        $this->assertTrue($created->isActive());
        $this->assertNotEquals('password123', $created->password);
        $this->assertTrue(Hash::check('password123', $created->password));

        // Reject duplicate email
        $this->actingAs($owner)->post(route('admin.staff.store'), [
            'name' => 'Bima Duplikat',
            'email' => 'bima.kasir@kedaiagung.com',
            'phone' => '081234567899',
            'role' => 'cook',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('email');
    }

    public function test_owner_can_update_staff_info_and_role_which_immediately_updates_access(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $otherUser = User::factory()->create(['email' => 'terpakai@kedaiagung.com', 'role' => 'cashier']);
        $staff = User::factory()->create([
            'name' => 'Nama Awal',
            'email' => 'staf.awal@kedaiagung.com',
            'phone' => '08111111111',
            'role' => 'cook',
        ]);

        // Reject duplicate email of another user
        $this->actingAs($owner)->put(route('admin.staff.update', $staff), [
            'name' => 'Nama Baru',
            'email' => $otherUser->email,
            'phone' => '08122222222',
            'role' => 'cook',
        ])->assertSessionHasErrors('email');

        // Update keeping own email or changing to new email + changing role cook -> delivery
        $this->actingAs($owner)->put(route('admin.staff.update', $staff), [
            'name' => 'Nama Baru',
            'email' => 'staf.baru@kedaiagung.com',
            'phone' => '08122222222',
            'address' => 'Jl. Baru No. 9',
            'role' => 'delivery',
        ])->assertRedirect(route('admin.staff.show', $staff->id))
            ->assertSessionHas('success');

        $staff->refresh();
        $this->assertSame('Nama Baru', $staff->name);
        $this->assertSame('staf.baru@kedaiagung.com', $staff->email);
        $this->assertSame('delivery', $staff->role);

        // Immediately affected: cook route denied (403), delivery route allowed (200)
        $this->actingAs($staff)->get(route('cook.dashboard'))->assertStatus(403);
        $this->actingAs($staff)->get(route('delivery.dashboard'))->assertStatus(200);
    }

    public function test_owner_can_deactivate_and_reactivate_staff_and_inactive_user_cannot_login_or_keep_session(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $staff = User::factory()->create([
            'role' => 'cook',
            'is_active' => true,
            'password' => Hash::make('cookpass123'),
        ]);

        // Deactivate account
        $this->actingAs($owner)->patch(route('admin.staff.toggle-status', $staff))
            ->assertRedirect()
            ->assertSessionHas('success');

        $staff->refresh();
        $this->assertFalse($staff->isActive());

        // Inactive user cannot login even with correct password
        $this->post('/login', [
            'email' => $staff->email,
            'password' => 'cookpass123',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        // Already-authenticated session of deactivated user is terminated on next request
        $this->actingAs($staff)->get(route('cook.dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        // Reactivate account
        $this->actingAs($owner)->patch(route('admin.staff.toggle-status', $staff))
            ->assertRedirect()
            ->assertSessionHas('success');

        $staff->refresh();
        $this->assertTrue($staff->isActive());

        // Reactivated user can login again
        $this->post('/login', [
            'email' => $staff->email,
            'password' => 'cookpass123',
        ])->assertRedirect(route('cook.dashboard'));
        $this->assertAuthenticatedAs($staff);
    }

    public function test_owner_can_reset_staff_password_safely(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $staff = User::factory()->create([
            'role' => 'cashier',
            'password' => Hash::make('oldpass123'),
        ]);

        $response = $this->actingAs($owner)->patch(route('admin.staff.reset-password', $staff), [
            'password' => 'newpass123',
            'password_confirmation' => 'newpass123',
        ]);

        $response->assertRedirect()
            ->assertSessionHas('success');
        $this->assertStringNotContainsString('newpass123', (string) session('success'));

        $staff->refresh();
        $this->assertTrue(Hash::check('newpass123', $staff->password));
        $this->assertFalse(Hash::check('oldpass123', $staff->password));

        // Login works with new password
        $this->post('/login', [
            'email' => $staff->email,
            'password' => 'newpass123',
        ])->assertRedirect(route('admin.dashboard'));
    }

    public function test_non_owner_roles_cannot_access_staff_management(): void
    {
        $targetStaff = User::factory()->create(['role' => 'cook']);

        $unauthorizedRoles = [
            'admin',
            'cashier',
            'cook',
            'delivery',
            'instansi_admin',
            'customer',
        ];

        foreach ($unauthorizedRoles as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)->get(route('admin.staff.index'))->assertStatus(403);
            $this->actingAs($user)->get(route('admin.staff.create'))->assertStatus(403);
            $this->actingAs($user)->post(route('admin.staff.store'), [
                'name' => 'Blocked',
                'email' => 'blocked_' . $role . '@kedaiagung.com',
                'phone' => '081234567890',
                'role' => 'cook',
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ])->assertStatus(403);
            $this->actingAs($user)->get(route('admin.staff.show', $targetStaff))->assertStatus(403);
            $this->actingAs($user)->get(route('admin.staff.edit', $targetStaff))->assertStatus(403);
            $this->actingAs($user)->put(route('admin.staff.update', $targetStaff), [
                'name' => 'Hacked',
                'email' => $targetStaff->email,
                'phone' => '081234567890',
                'role' => 'admin',
            ])->assertStatus(403);
            $this->actingAs($user)->patch(route('admin.staff.toggle-status', $targetStaff))->assertStatus(403);
            $this->actingAs($user)->patch(route('admin.staff.reset-password', $targetStaff), [
                'password' => 'hacked123',
                'password_confirmation' => 'hacked123',
            ])->assertStatus(403);
        }
    }

    public function test_staff_cannot_modify_own_role_or_status_and_owner_cannot_be_deactivated(): void
    {
        $primaryOwner = User::factory()->create(['role' => 'owner']);
        $secondaryOwner = User::factory()->create(['role' => 'owner']);
        $admin = User::factory()->create(['role' => 'admin']);
        $cook = User::factory()->create(['role' => 'cook']);
        $customer = User::factory()->create(['role' => 'customer']);

        // Staff (admin / cook) cannot change their own role or status via staff endpoints
        $this->actingAs($admin)->put(route('admin.staff.update', $admin), [
            'name' => $admin->name,
            'email' => $admin->email,
            'phone' => '081234567890',
            'role' => 'owner',
        ])->assertStatus(403);
        $this->actingAs($admin)->patch(route('admin.staff.toggle-status', $admin))->assertStatus(403);

        $this->actingAs($cook)->put(route('admin.staff.update', $cook), [
            'name' => $cook->name,
            'email' => $cook->email,
            'phone' => '081234567890',
            'role' => 'admin',
        ])->assertStatus(403);
        $this->actingAs($cook)->patch(route('admin.staff.toggle-status', $cook))->assertStatus(403);

        // Owner cannot deactivate/edit self or primary owner via staff endpoints
        $this->actingAs($primaryOwner)->patch(route('admin.staff.toggle-status', $primaryOwner))->assertStatus(403);
        $this->actingAs($secondaryOwner)->patch(route('admin.staff.toggle-status', $primaryOwner))->assertStatus(403);
        $this->actingAs($secondaryOwner)->put(route('admin.staff.update', $primaryOwner), [
            'name' => 'Modified Owner',
            'email' => $primaryOwner->email,
            'phone' => '081234567890',
            'role' => 'cook',
        ])->assertStatus(403);

        $this->assertTrue($primaryOwner->fresh()->isActive());
        $this->assertSame('owner', $primaryOwner->fresh()->role);

        // Customer account is not manageable via staff endpoints (404)
        $this->actingAs($primaryOwner)->get(route('admin.staff.show', $customer))->assertStatus(404);
    }

    public function test_admin_user_seeder_seeds_dev_staff_without_overwriting_existing_passwords(): void
    {
        $existingOwner = User::factory()->create([
            'email' => 'pemilik@kedaiagung.com',
            'role' => 'owner',
            'password' => Hash::make('customOwnerPass99'),
        ]);

        $this->seed(AdminUserSeeder::class);

        // Existing password preserved
        $this->assertTrue(Hash::check('customOwnerPass99', $existingOwner->fresh()->password));

        // Dev staff accounts created
        $this->assertDatabaseHas('users', ['email' => 'cook@kedaiagung.com', 'role' => 'cook', 'is_active' => true]);
        $this->assertDatabaseHas('users', ['email' => 'delivery@kedaiagung.com', 'role' => 'delivery', 'is_active' => true]);
        $this->assertDatabaseHas('users', ['email' => 'instansi@kedaiagung.com', 'role' => 'instansi_admin', 'is_active' => true]);
    }
}
