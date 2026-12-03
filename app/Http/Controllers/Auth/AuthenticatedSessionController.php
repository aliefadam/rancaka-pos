<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Support\PermissionCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/Login', [
            'status' => session('status'),
            'googleAuthEnabled' => (bool) (config('services.google.client_id') && config('services.google.client_secret')),
        ]);
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        $user = $request->user();
        if ($user->must_change_password) {
            return redirect()->route('password.new');
        }

        $defaultRoute = match (true) {
            $user->role === UserRole::Superadmin => 'admin.dashboard',
            $user->role === UserRole::Developer => 'admin.development-tickets.index',
            $user->role === UserRole::Sales => 'sales.dashboard',
            $user->isOwner() && ! $user->tenant_id => 'onboarding.store.create',
            default => PermissionCatalog::firstAccessibleRoute($user),
        };

        return redirect()->route($defaultRoute);
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
