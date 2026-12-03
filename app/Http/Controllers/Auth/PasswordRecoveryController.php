<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\OwnerResetPasswordNotification;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class PasswordRecoveryController extends Controller
{
    public const REQUEST_STATUS = 'Jika akun ditemukan, link reset sudah dikirim ke email terdaftar. Periksa email dan folder spam. Tunggu sebentar sebelum meminta lagi.';

    public function create(): Response
    {
        $phone = preg_replace('/\D/', '', (string) config('rancaka.support_whatsapp'));
        if (str_starts_with($phone, '0')) {
            $phone = '62'.substr($phone, 1);
        }

        return Inertia::render('Auth/ForgotPassword', [
            'status' => session('status'),
            'googleAuthEnabled' => filled(config('services.google.client_id')) && filled(config('services.google.client_secret')),
            'supportWhatsappUrl' => preg_match('/^[1-9][0-9]{7,14}$/', $phone) ? 'https://wa.me/'.$phone : null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validator = Validator::make($request->all(), ['identifier' => ['required', 'string', 'max:255']]);
        if ($validator->fails()) {
            return back()->withErrors($validator);
        }

        $identifier = Str::lower(trim($validator->validated()['identifier']));
        $column = str_contains($identifier, '@') ? 'email' : 'username';
        $owners = User::query()->where('role', UserRole::Owner)->whereRaw('LOWER('.$column.') = ?', [$identifier])->limit(2)->get();
        $owner = $owners->count() === 1 ? $owners->first() : null;

        if ($owner && filled($owner->email) && filter_var($owner->email, FILTER_VALIDATE_EMAIL) && $this->uniqueOwnerEmail($owner->email)) {
            Password::broker('users')->sendResetLink(
                ['id' => $owner->id, 'email' => $owner->email, 'role' => UserRole::Owner->value],
                fn (User $user, string $token) => $user->notify(new OwnerResetPasswordNotification($token)),
            );
        }

        return back()->with('status', self::REQUEST_STATUS);
    }

    public function edit(Request $request, string $token): Response
    {
        return Inertia::render('Auth/ResetPassword', [
            'token' => $token,
            'email' => is_string($request->query('email')) ? $request->query('email') : '',
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'token' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);
        if ($validator->fails()) {
            return back()->withErrors($validator);
        }

        $data = $validator->validated();
        $email = Str::lower(trim($data['email']));
        $owner = $this->uniqueOwnerEmail($email)
            ? User::where('role', UserRole::Owner)->whereRaw('LOWER(email) = ?', [$email])->first()
            : null;

        $status = $owner ? Password::broker('users')->reset([
            ...$data, 'email' => $owner->email, 'id' => $owner->id, 'role' => UserRole::Owner->value,
        ], function (User $user, string $password) {
            DB::transaction(function () use ($user, $password) {
                $user->forceFill([
                    'password' => $password,
                    'must_change_password' => false,
                    'remember_token' => Str::random(60),
                ])->save();

                if (config('session.driver') === 'database') {
                    DB::connection(config('session.connection'))->table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
                }
            });
            event(new PasswordReset($user));
        }) : Password::INVALID_USER;

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withErrors(['email' => 'Tautan tidak berlaku atau sudah kedaluwarsa. Silakan minta tautan baru.']);
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Password berhasil diubah. Silakan masuk dengan password baru.');
    }

    private function uniqueOwnerEmail(string $email): bool
    {
        return User::where('role', UserRole::Owner)->whereRaw('LOWER(email) = ?', [Str::lower(trim($email))])->count() === 1;
    }
}
