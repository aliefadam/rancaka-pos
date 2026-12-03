<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Http\Controllers\Auth\PasswordRecoveryController;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\OwnerResetPasswordNotification;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class OwnerPasswordRecoveryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Notification::fake();
    }

    private function owner(array $attributes = []): User
    {
        return User::factory()->create([
            'role' => UserRole::Owner,
            'email' => 'owner@example.test',
            'tenant_id' => Tenant::factory()->create(['name' => 'Toko Mawar'])->id,
            ...$attributes,
        ]);
    }

    public function test_owner_can_request_using_normalized_username_and_email_and_broker_throttles_neutrally(): void
    {
        $owner = $this->owner(['username' => 'PemilikToko']);
        $this->from(route('password.request'))->post(route('password.email'), ['identifier' => '  PEMILIKTOKO  '])
            ->assertRedirect(route('password.request'))->assertSessionHas('status', PasswordRecoveryController::REQUEST_STATUS);
        Notification::assertSentTo($owner, OwnerResetPasswordNotification::class, function ($notification) use ($owner) {
            $mail = $notification->toMail($owner);
            $this->assertStringContainsString('Toko Mawar', implode(' ', $mail->introLines));
            $this->assertStringContainsString($notification->token, $mail->actionUrl);
            $this->assertStringContainsString('owner%40example.test', $mail->actionUrl);
            $this->assertTrue(Password::broker('users')->tokenExists($owner, $notification->token));
            $this->assertNotSame($notification->token, DB::table('password_reset_tokens')->value('token'));

            return true;
        });
        $this->post(route('password.email'), ['identifier' => ' OWNER@EXAMPLE.TEST '])->assertSessionHas('status', PasswordRecoveryController::REQUEST_STATUS);
        Notification::assertSentToTimes($owner, OwnerResetPasswordNotification::class, 1);
        $this->travel(61)->seconds();
        $this->post(route('password.email'), ['identifier' => 'OWNER@EXAMPLE.TEST'])->assertSessionHas('status', PasswordRecoveryController::REQUEST_STATUS);
        Notification::assertSentToTimes($owner, OwnerResetPasswordNotification::class, 2);
    }

    public function test_unknown_employee_and_owner_without_email_receive_same_neutral_response(): void
    {
        $employee = User::factory()->create(['role' => UserRole::Employee, 'email' => 'staff@example.test']);
        $owner = $this->owner(['email' => null]);
        foreach (['missing@example.test', $employee->email, $owner->username] as $identifier) {
            $this->from(route('password.request'))->post(route('password.email'), compact('identifier'))
                ->assertRedirect(route('password.request'))->assertSessionHas('status', PasswordRecoveryController::REQUEST_STATUS)->assertSessionMissing('_old_input');
        }
        Notification::assertNothingSent();
        $this->assertDatabaseCount('password_reset_tokens', 0);
    }

    public function test_reset_rotates_credentials_clears_required_change_and_consumes_token(): void
    {
        Event::fake([PasswordReset::class]);
        config(['session.driver' => 'database']);
        $owner = $this->owner(['must_change_password' => true]);
        $remember = $owner->remember_token;
        DB::table('sessions')->insert(['id' => 'existing-owner-session', 'user_id' => $owner->id, 'payload' => '', 'last_activity' => time()]);
        $token = Password::broker('users')->createToken($owner);
        $payload = ['email' => $owner->email, 'token' => $token, 'password' => 'password-baru', 'password_confirmation' => 'password-baru'];
        $this->post(route('password.update'), $payload)->assertRedirect(route('login'))->assertSessionHasNoErrors();
        $owner->refresh();
        $this->assertTrue(Hash::check('password-baru', $owner->password));
        $this->assertFalse($owner->must_change_password);
        $this->assertNotSame($remember, $owner->remember_token);
        $this->assertDatabaseMissing('sessions', ['id' => 'existing-owner-session']);
        $this->assertDatabaseCount('password_reset_tokens', 0);
        Event::assertDispatched(PasswordReset::class, fn ($event) => $event->user->id === $owner->id);
        $this->post(route('password.update'), $payload)->assertSessionHasErrors('email');
    }

    public function test_expired_tokens_and_nonowner_tokens_cannot_reset_password(): void
    {
        $owner = $this->owner();
        $token = Password::broker('users')->createToken($owner);
        $this->travel(61)->minutes();
        $this->post(route('password.update'), ['email' => $owner->email, 'token' => $token, 'password' => 'password-baru', 'password_confirmation' => 'password-baru'])->assertSessionHasErrors('email');
        $employee = User::factory()->create(['role' => UserRole::Employee, 'email' => 'staff@example.test']);
        $token = Password::broker('users')->createToken($employee);
        $this->post(route('password.update'), ['email' => $employee->email, 'token' => $token, 'password' => 'password-baru', 'password_confirmation' => 'password-baru'])->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('password', $owner->fresh()->password));
        $this->assertTrue(Hash::check('password', $employee->fresh()->password));
    }

    public function test_password_must_have_eight_characters_and_match_without_flashing_secrets(): void
    {
        $owner = $this->owner();
        $token = Password::broker('users')->createToken($owner);
        foreach ([['short', 'short'], ['password-baru', 'different']] as [$password, $confirmation]) {
            $this->post(route('password.update'), ['email' => $owner->email, 'token' => $token, 'password' => $password, 'password_confirmation' => $confirmation])
                ->assertSessionHasErrors('password')->assertSessionMissing('_old_input');
        }
        $this->assertTrue(Password::broker('users')->tokenExists($owner, $token));
    }

    public function test_reset_rejects_other_owner_email_and_role_changes_after_token_creation(): void
    {
        $owner = $this->owner();
        $other = $this->owner(['email' => 'another@example.test']);
        $token = Password::broker('users')->createToken($owner);
        $payload = ['email' => $other->email, 'token' => $token, 'password' => 'password-baru', 'password_confirmation' => 'password-baru'];
        $this->post(route('password.update'), $payload)->assertSessionHasErrors('email');
        $owner->update(['role' => UserRole::Employee]);
        $this->post(route('password.update'), [...$payload, 'email' => $owner->email])->assertSessionHasErrors('email');
    }

    public function test_request_has_http_throttle(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('password.email'), ['identifier' => 'unknown@example.test'])->assertRedirect();
        }
        $this->post(route('password.email'), ['identifier' => 'unknown@example.test'])->assertStatus(429);
    }

    public function test_help_uses_configured_phone_and_google_suggestion_is_not_account_specific(): void
    {
        config(['rancaka.support_whatsapp' => '+62 812-3456-7890', 'services.google.client_id' => 'client', 'services.google.client_secret' => 'secret']);
        $this->get(route('password.request'))->assertOk()->assertInertia(fn (Assert $page) => $page->component('Auth/ForgotPassword')->where('supportWhatsappUrl', 'https://wa.me/6281234567890')->where('googleAuthEnabled', true));
        config(['rancaka.support_whatsapp' => 'https://evil.example']);
        $this->get(route('password.request'))->assertInertia(fn (Assert $page) => $page->where('supportWhatsappUrl', null));
        $this->get(route('password.reset', ['token' => 'test-token', 'email' => 'owner@example.test']))->assertInertia(fn (Assert $page) => $page->component('Auth/ResetPassword')->where('token', 'test-token')->where('email', 'owner@example.test'));
    }
}
