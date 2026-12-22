<?php

namespace App\Http\Middleware;

use App\Models\ApplicationBranding;
use App\Models\User;
use App\Notifications\SupplierPayableNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user()?->loadMissing('employeeRole');
        $originalUserId = $request->session()->get('impersonation.original_user_id');
        $originalUser = $originalUserId
            ? User::query()->find($originalUserId)
            : null;
        $branding = ApplicationBranding::query()->first();
        $tenant = $user?->tenant;
        $hasActiveBranches = null;

        return [
            ...parent::share($request),
            'app' => [
                'name' => config('app.name'),
                'version' => config('app.version'),
            ],
            'branding' => [
                'light_logo_url' => $branding?->light_logo_url ?? asset('logo.png'),
                'white_logo_url' => $branding?->white_logo_url ?? $branding?->light_logo_url ?? asset('logo.png'),
                'app_logo_url' => $branding?->app_logo_url ?? asset('pwa/icon-512.png'),
            ],
            'auth' => [
                'user' => $user,
                'permissions' => $user?->isEmployee()
                    ? $user->effectivePermissions()
                    : null,
                'impersonation' => ($originalUser?->isSuperadmin() || $originalUser?->isOwner()) && $user?->tenant
                    ? [
                        'admin_name' => $originalUser->name,
                        'actor_role' => $originalUser->role->value,
                        'tenant_name' => $user->tenant->name,
                    ]
                    : null,
                'network' => $tenant ? [
                    'enabled' => (bool) config('billing.branch_network_enabled'),
                    'tenant_type' => $tenant->tenant_type,
                    'has_active_branches' => function () use ($tenant, &$hasActiveBranches): bool {
                        return $hasActiveBranches ??= match ($tenant->tenant_type) {
                            'central' => $tenant->branchRelationships()->where('status', 'active')->exists(),
                            'branch' => $tenant->parentRelationships()->where('status', 'active')->exists(),
                            default => false,
                        };
                    },
                    'unread_notifications' => $user->unreadNotifications()->count(),
                ] : null,
                'supplier_payable_notifications' => $user?->tenant
                    ? $user->unreadNotifications()->where('type', SupplierPayableNotification::class)->count()
                    : 0,
            ],
            'features' => [
                'branch_network' => (bool) config('billing.branch_network_enabled'),
            ],
            'tenant_ui' => $user?->tenant ? [
                'name' => $user->tenant->name,
                'business_type' => $user->tenant->business_type ?? 'retail',
                'mode' => $user->tenant->interface_mode ?? 'complete',
                'enabled_modules' => $user->tenant->enabled_modules ?? [],
            ] : null,
            'flash' => [
                // Penanda unik per respons, supaya pesan yang sama dua kali berturut-turut tetap tampil.
                'id' => fn () => $request->session()->has('success') || $request->session()->has('error')
                    ? (string) Str::uuid()
                    : null,
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'transaction_id' => fn () => $request->session()->get('transaction_id'),
                'transaction_summary' => fn () => $request->session()->get('transaction_summary'),
                'receipt_url' => fn () => $request->session()->get('receipt_url'),
                'bridge_receipt_url' => fn () => $request->session()->get('bridge_receipt_url'),
                'credit_payment_amount' => fn () => $request->session()->get('credit_payment_amount'),
                'credit_payment_remaining' => fn () => $request->session()->get('credit_payment_remaining'),
                'import_errors' => fn () => $request->session()->get('import_errors'),
            ],
        ];
    }
}
