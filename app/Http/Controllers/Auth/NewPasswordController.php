<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Support\PermissionCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class NewPasswordController extends Controller
{
    public function create(Request $request): Response|RedirectResponse
    {
        if (! $request->user()->must_change_password) {
            return redirect()->route('home');
        }

        return Inertia::render('Auth/NewPassword');
    }

    public function store(Request $request): RedirectResponse
    {
        if (! $request->user()->must_change_password) {
            return redirect()->route('home');
        }

        abort_if($request->session()->has('impersonation.original_user_id'), 403);

        $data = $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'current_password.current_password' => 'Password sementara tidak cocok.',
        ], [
            'current_password' => 'password sementara',
            'password' => 'password baru',
        ]);

        if (Hash::check($data['password'], $request->user()->password)) {
            throw ValidationException::withMessages(['password' => 'Password baru harus berbeda dari password sementara.']);
        }

        $user = $request->user();
        $updated = $user->newQuery()->whereKey($user->id)
            ->where('must_change_password', true)->where('password', $user->password)
            ->update([
                'password' => $hash = Hash::make($data['password']),
                'must_change_password' => false,
                'remember_token' => Str::random(60),
            ]);

        if (! $updated) {
            throw ValidationException::withMessages(['current_password' => 'Password sementara sudah berubah. Silakan masuk kembali.']);
        }

        $user->forceFill(['password' => $hash, 'must_change_password' => false]);
        $request->session()->regenerate(true);
        $request->session()->forget('url.intended');

        $route = match (true) {
            $user->role === UserRole::Superadmin => 'admin.dashboard',
            $user->role === UserRole::Developer => 'admin.development-tickets.index',
            $user->role === UserRole::Sales => 'sales.dashboard',
            $user->isOwner() && ! $user->tenant_id => 'onboarding.store.create',
            default => PermissionCatalog::firstAccessibleRoute($user),
        };

        return redirect()->route($route);
    }
}
