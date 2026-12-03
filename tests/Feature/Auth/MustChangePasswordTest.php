<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MustChangePasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_users_are_unlocked_by_default(): void
    {
        $user = User::factory()->create(['role' => UserRole::Superadmin]);

        $this->assertFalse($user->fresh()->must_change_password);
        $this->actingAs($user)->get(route('admin.dashboard'))->assertOk();
        $this->get(route('password.new'))->assertRedirect(route('home'));
    }

    public function test_login_and_every_app_entry_are_locked_until_password_changes(): void
    {
        $tenant = Tenant::factory()->create();
        $user = User::factory()->create(['role' => UserRole::Owner, 'tenant_id' => $tenant->id]);
        $user->forceFill(['must_change_password' => true])->save();

        $this->post(route('login'), ['username' => $user->username, 'password' => 'password'])
            ->assertRedirect(route('password.new'));
        $this->get(route('home'))->assertRedirect(route('password.new'));
        $this->get(route('tenant.dashboard'))->assertRedirect(route('password.new'));
        $this->get(route('account.edit'))->assertRedirect(route('password.new'));
        $this->get(route('onboarding.store.create'))->assertRedirect(route('password.new'));
        $this->get(route('password.new'))->assertOk()->assertInertia(fn (Assert $page) => $page->component('Auth/NewPassword'));
        $this->put(route('account.password.update'), ['password' => 'Bypass1234', 'password_confirmation' => 'Bypass1234'])
            ->assertRedirect(route('password.new'));
        $this->assertTrue($user->fresh()->must_change_password);
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_invalid_password_does_not_unlock_account(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['must_change_password' => true])->save();
        $this->actingAs($user);

        $this->put(route('password.new.store'), [
            'current_password' => 'incorrect', 'password' => 'NewPassword123', 'password_confirmation' => 'NewPassword123',
        ])->assertSessionHasErrors('current_password');

        foreach ([
            ['current_password' => 'password', 'password' => 'short', 'password_confirmation' => 'short'],
            ['current_password' => 'password', 'password' => 'AnotherPassword1', 'password_confirmation' => 'wrong'],
            ['current_password' => 'password', 'password' => 'password', 'password_confirmation' => 'password'],
        ] as $data) {
            $this->put(route('password.new.store'), $data)->assertSessionHasErrors('password');
            $this->assertTrue($user->fresh()->must_change_password);
            $this->assertTrue(Hash::check('password', $user->fresh()->password));
        }
    }

    public function test_guest_cannot_set_password_and_unlocked_user_cannot_repeat_flow(): void
    {
        $user = User::factory()->create(['role' => UserRole::Superadmin]);
        $data = ['password' => 'NewPassword123', 'password_confirmation' => 'NewPassword123'];
        $this->get(route('password.new'))->assertRedirect(route('login'));
        $this->put(route('password.new.store'), $data)->assertRedirect(route('login'));
        $this->actingAs($user)->put(route('password.new.store'), $data)->assertRedirect(route('home'));
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_password_attempts_are_throttled(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['must_change_password' => true])->save();
        $this->actingAs($user);
        for ($attempt = 0; $attempt < 6; $attempt++) {
            $this->put(route('password.new.store'), [])->assertSessionHasErrors('password');
        }
        $this->put(route('password.new.store'), [])->assertStatus(429);
        $this->assertTrue($user->fresh()->must_change_password);
    }

    public function test_old_session_password_hash_is_rejected(): void
    {
        $user = User::factory()->create(['role' => UserRole::Superadmin]);
        $oldHash = $user->password;
        $user->update(['password' => 'ChangedElsewhere123']);
        $this->actingAs($user)->withSession(['password_hash_web' => $oldHash])
            ->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_custom_employee_permissions_determine_redirect(): void
    {
        $tenant = Tenant::factory()->create();
        $role = \App\Models\Role::create(['tenant_id' => $tenant->id, 'name' => 'Gudang', 'permissions' => ['products.view']]);
        $user = User::factory()->create(['role' => UserRole::Employee, 'tenant_id' => $tenant->id, 'employee_role_id' => $role->id]);
        $user->forceFill(['must_change_password' => true])->save();
        $oldSession = session()->getId();
        $this->actingAs($user)->put(route('password.new.store'), [
            'current_password' => 'password', 'password' => 'NewPassword123', 'password_confirmation' => 'NewPassword123',
        ])->assertRedirect(route('tenant.products.index'));
        $this->assertNotEquals($oldSession, session()->getId());
    }

    public function test_success_redirects_each_role_to_its_first_page(): void
    {
        $tenant = Tenant::factory()->create();
        foreach ([
            [UserRole::Superadmin, null, 'admin.dashboard'],
            [UserRole::Developer, null, 'admin.development-tickets.index'],
            [UserRole::Sales, null, 'sales.dashboard'],
            [UserRole::Owner, null, 'onboarding.store.create'],
            [UserRole::Owner, $tenant->id, 'tenant.dashboard'],
            [UserRole::Employee, $tenant->id, 'tenant.pos.index'],
        ] as [$role, $tenantId, $route]) {
            $this->flushSession();
            $user = User::factory()->create(['role' => $role, 'tenant_id' => $tenantId]);
            $user->forceFill(['must_change_password' => true])->save();
            $this->actingAs($user)->put(route('password.new.store'), [
                'current_password' => 'password', 'password' => 'NewPassword123', 'password_confirmation' => 'NewPassword123',
            ])->assertRedirect(route($route));
            $this->assertFalse($user->fresh()->must_change_password);
            $this->assertTrue(Hash::check('NewPassword123', $user->fresh()->password));
            $this->get(route('password.new'))->assertRedirect(route('home'));
        }
    }
}
