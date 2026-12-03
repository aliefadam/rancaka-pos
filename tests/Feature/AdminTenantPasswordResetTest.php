<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class AdminTenantPasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_superadmin_receives_random_temporary_password_without_storing_plaintext(): void
    {
        Log::spy();
        $admin = User::factory()->create(['role' => UserRole::Superadmin]);
        $tenant = Tenant::factory()->create(['name' => 'Kedai Utama', 'phone' => '08123456789']);
        $owner = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => UserRole::Owner,
            'password' => 'password-lama',
            'remember_token' => 'remember-lama',
        ]);
        $employee = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => UserRole::Employee,
            'password' => 'password-karyawan',
        ]);

        $response = $this->actingAs($admin)
            ->patchJson(route('admin.tenants.reset-password', $tenant))
            ->assertOk()
            ->assertJsonPath('username', $owner->username)
            ->assertJsonPath('phone', $tenant->phone)
            ->assertJsonPath('store_name', $tenant->name)
            ->assertSessionMissing('password')
            ->assertSessionMissing('success')
            ->assertSessionMissing('temporary_password');

        $password = $response->json('password');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertMatchesRegularExpression('/^[ABCDEFGHJKLMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789]{12}$/', $password);
        $this->assertNotSame('123123123', $password);
        $this->assertTrue(Hash::check($password, $owner->fresh()->password));
        $this->assertNotSame($password, $owner->fresh()->getRawOriginal('password'));
        $this->assertTrue($owner->fresh()->must_change_password);
        $this->assertNotSame('remember-lama', $owner->fresh()->remember_token);
        $this->assertTrue(Hash::check('password-karyawan', $employee->fresh()->password));
        $this->assertFalse($employee->fresh()->must_change_password);
        $this->assertStringNotContainsString($password, serialize(session()->all()));
        Log::shouldHaveReceived('info')->once()->with('Temporary password reset', \Mockery::on(fn ($context) => array_keys($context) === ['actor_id', 'user_id', 'tenant_id', 'reset_at']
            && $context['actor_id'] === $admin->id
            && $context['user_id'] === $owner->id
            && $context['tenant_id'] === $tenant->id
            && ! str_contains(json_encode($context), $password)
        ));
    }

    public function test_successive_resets_replace_the_previous_password(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Superadmin]);
        $tenant = Tenant::factory()->create();
        $owner = User::factory()->create(['tenant_id' => $tenant->id, 'role' => UserRole::Owner]);

        $first = $this->actingAs($admin)->patchJson(route('admin.tenants.reset-password', $tenant))->assertOk()->json('password');
        $second = $this->patchJson(route('admin.tenants.reset-password', $tenant))->assertOk()->json('password');

        $this->assertNotSame($first, $second);
        $this->assertFalse(Hash::check($first, $owner->fresh()->password));
        $this->assertTrue(Hash::check($second, $owner->fresh()->password));
        $this->assertTrue($owner->fresh()->must_change_password);
    }

    public function test_reset_invalidates_database_sessions_and_existing_recovery_token(): void
    {
        config(['session.driver' => 'database']);
        $admin = User::factory()->create(['role' => UserRole::Superadmin]);
        $tenant = Tenant::factory()->create();
        $owner = User::factory()->create(['tenant_id' => $tenant->id, 'role' => UserRole::Owner]);
        DB::table('sessions')->insert([
            ['id' => 'owner-session', 'user_id' => $owner->id, 'payload' => '', 'last_activity' => time()],
            ['id' => 'admin-session', 'user_id' => $admin->id, 'payload' => '', 'last_activity' => time()],
        ]);
        $owner->forceFill(['email' => 'owner@example.com'])->save();
        DB::table('password_reset_tokens')->insert(['email' => $owner->email, 'token' => 'old-token', 'created_at' => now()]);

        $this->actingAs($admin)->patchJson(route('admin.tenants.reset-password', $tenant))->assertOk();

        $this->assertDatabaseMissing('sessions', ['id' => 'owner-session']);
        $this->assertDatabaseHas('sessions', ['id' => 'admin-session']);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $owner->email]);
    }

    public function test_non_superadmins_cannot_reset_passwords(): void
    {
        $tenant = Tenant::factory()->create();
        $owner = User::factory()->create(['tenant_id' => $tenant->id, 'role' => UserRole::Owner]);
        $original = $owner->password;

        foreach ([UserRole::Owner, UserRole::Employee, UserRole::Developer] as $role) {
            $user = User::factory()->create(['role' => $role, 'tenant_id' => $tenant->id]);
            $this->actingAs($user)->patchJson(route('admin.tenants.reset-password', $tenant))->assertForbidden();
        }

        $this->assertSame($original, $owner->fresh()->password);
        $this->assertFalse($owner->fresh()->must_change_password);
    }

    public function test_guest_cannot_reset_password(): void
    {
        $tenant = Tenant::factory()->create();
        $this->patchJson(route('admin.tenants.reset-password', $tenant))->assertRedirect(route('login'));
    }

    public function test_reset_password_fails_gracefully_when_tenant_has_no_owner(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Superadmin]);
        $tenant = Tenant::factory()->create();

        $response = $this->actingAs($admin)
            ->patchJson(route('admin.tenants.reset-password', $tenant))
            ->assertUnprocessable()
            ->assertJsonMissingPath('password')
            ->assertSessionMissing('success')
            ->assertSessionMissing('error');

        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }
}
