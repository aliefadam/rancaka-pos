<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class TemporaryPasswordService
{
    public function reset(User $user, User $actor): string
    {
        return DB::transaction(function () use ($user, $actor) {
            $user = User::query()->lockForUpdate()->findOrFail($user->id);
            $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789';

            do {
                $password = '';
                for ($i = 0; $i < 12; $i++) {
                    $password .= $alphabet[random_int(0, strlen($alphabet) - 1)];
                }
            } while (Hash::check($password, $user->password));

            $user->forceFill([
                'password' => Hash::make($password),
                'must_change_password' => true,
                'remember_token' => Str::random(60),
            ])->save();

            $tokenTable = config('auth.passwords.users.table', 'password_reset_tokens');
            if ($user->email && Schema::hasTable($tokenTable)) {
                DB::table($tokenTable)->where('email', $user->email)->delete();
            }

            if (config('session.driver') === 'database') {
                DB::connection(config('session.connection'))
                    ->table(config('session.table', 'sessions'))
                    ->where('user_id', $user->id)
                    ->delete();
            }

            Log::info('Temporary password reset', [
                'actor_id' => $actor->id,
                'user_id' => $user->id,
                'tenant_id' => $user->tenant_id,
                'reset_at' => now()->toIso8601String(),
            ]);

            return $password;
        });
    }
}
