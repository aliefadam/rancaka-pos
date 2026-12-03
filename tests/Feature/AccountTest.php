<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_open_account_settings(): void
    {
        $tenant = Tenant::factory()->create();
        $user = User::factory()->create(['role' => UserRole::Owner, 'tenant_id' => $tenant->id]);

        $this->actingAs($user)->get(route('account.edit'))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Account/Edit')
                ->where('account.username', $user->username));
    }

    public function test_account_update_keeps_other_users_and_email_unchanged(): void
    {
        $tenant = Tenant::factory()->create();
        $user = User::factory()->create(['role' => UserRole::Owner, 'tenant_id' => $tenant->id]);
        $other = User::factory()->create();

        $this->actingAs($user)->from(route('account.edit'))->put(route('account.update'), [
            'name' => 'Pemilik Toko',
            'username' => 'pemilik.baru',
            'email' => 'ignored@example.com',
        ])->assertSessionHasNoErrors()->assertRedirect(route('account.edit'));

        $this->assertSame('Pemilik Toko', $user->fresh()->name);
        $this->assertSame('pemilik.baru', $user->fresh()->username);
        $this->assertSame($user->email, $user->fresh()->email);
        $this->assertSame($other->username, $other->fresh()->username);
    }

    public function test_account_username_must_be_unique(): void
    {
        $tenant = Tenant::factory()->create();
        $user = User::factory()->create(['role' => UserRole::Owner, 'tenant_id' => $tenant->id]);
        $other = User::factory()->create();

        $this->actingAs($user)->put(route('account.update'), [
            'name' => $user->name,
            'username' => $other->username,
        ])->assertSessionHasErrors('username');

        $this->assertSame($user->username, $user->fresh()->username);
    }

    public function test_user_can_change_password_from_account_settings(): void
    {
        $tenant = Tenant::factory()->create();
        $user = User::factory()->create(['role' => UserRole::Owner, 'tenant_id' => $tenant->id]);

        $this->actingAs($user)->from(route('account.edit'))->put(route('account.password.update'), [
            'password' => 'password-baru-123',
            'password_confirmation' => 'password-baru-123',
        ])->assertSessionHasNoErrors()->assertRedirect(route('account.edit'));

        $this->assertTrue(Hash::check('password-baru-123', $user->fresh()->password));
        $this->assertFalse(Hash::check('password', $user->fresh()->password));
    }

    public function test_invalid_password_update_does_not_change_password(): void
    {
        $tenant = Tenant::factory()->create();
        $user = User::factory()->create(['role' => UserRole::Owner, 'tenant_id' => $tenant->id]);

        foreach ([
            ['password' => 'short', 'password_confirmation' => 'short'],
            ['password' => 'password-baru-123', 'password_confirmation' => 'berbeda'],
        ] as $payload) {
            $this->actingAs($user)->put(route('account.password.update'), $payload)
                ->assertSessionHasErrors('password');
            $this->assertTrue(Hash::check('password', $user->fresh()->password));
        }
    }

    public function test_guest_cannot_change_an_account_or_password(): void
    {
        $this->get(route('account.edit'))->assertRedirect(route('login'));
        $this->put(route('account.update'), ['name' => 'Tamu', 'username' => 'tamu'])
            ->assertRedirect(route('login'));
        $this->put(route('account.password.update'), [
            'password' => 'password-baru-123',
            'password_confirmation' => 'password-baru-123',
        ])->assertRedirect(route('login'));
    }
}
