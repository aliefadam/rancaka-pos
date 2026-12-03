<?php

namespace App\Http\Controllers\Tenant;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\TemporaryPasswordService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class EmployeeController extends Controller
{
    public function index(Request $request): Response
    {
        $tenantId = $request->user()->tenant_id;
        $search = $request->string('search')->toString();

        $employees = User::query()
            ->where('tenant_id', $tenantId)
            ->where('role', UserRole::Employee)
            ->with('employeeRole:id,name')
            ->when($search, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('username', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $roles = $request->user()->tenant->roles()->orderBy('name')->get(['id', 'name']);

        return Inertia::render('Tenant/Employees/Index', [
            'employees' => $employees,
            'filters' => ['search' => $search],
            'roles' => $roles,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validated($request);

        $request->user()->tenant->users()->create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'password' => Hash::make($validated['password']),
            'role' => UserRole::Employee,
            'employee_role_id' => $validated['employee_role_id'],
        ]);

        return redirect()->route('tenant.employees.index')->with('success', 'Karyawan berhasil ditambahkan.');
    }

    public function update(Request $request, User $employee): RedirectResponse
    {
        $this->authorizeTenant($request, $employee);

        $validated = $this->validated($request, $employee);

        DB::transaction(function () use ($employee, $validated) {
            $employee->update([
                'name' => $validated['name'],
                'username' => $validated['username'],
                'employee_role_id' => $validated['employee_role_id'],
            ]);

            if (! empty($validated['password'])) {
                $employee->forceFill([
                    'password' => Hash::make($validated['password']),
                    'must_change_password' => true,
                    'remember_token' => Str::random(60),
                ])->save();

                if (config('session.driver') === 'database') {
                    DB::connection(config('session.connection'))
                        ->table(config('session.table', 'sessions'))
                        ->where('user_id', $employee->id)
                        ->delete();
                }
            }
        });

        return redirect()->route('tenant.employees.index')->with('success', 'Karyawan berhasil diperbarui.');
    }

    public function resetPassword(Request $request, User $employee, TemporaryPasswordService $passwords): JsonResponse
    {
        $this->authorizeTenant($request, $employee);
        abort_if($employee->is($request->user()), 403);

        return response()->json([
            'password' => $passwords->reset($employee, $request->user()),
            'username' => $employee->username,
            'store_name' => $request->user()->tenant->name,
        ])->header('Cache-Control', 'no-store, no-cache, max-age=0');
    }

    public function destroy(Request $request, User $employee): RedirectResponse
    {
        $this->authorizeTenant($request, $employee);

        $employee->delete();

        return redirect()->route('tenant.employees.index')->with('success', 'Karyawan berhasil dihapus.');
    }

    private function authorizeTenant(Request $request, User $employee): void
    {
        abort_unless(
            $employee->tenant_id === $request->user()->tenant_id && $employee->role === UserRole::Employee,
            403
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?User $employee = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => [
                'required', 'string', 'max:255',
                Rule::unique('users', 'username')->ignore($employee?->id),
            ],
            'password' => [$employee ? 'nullable' : 'required', 'string', 'min:8'],
            'employee_role_id' => [
                'nullable',
                Rule::exists('roles', 'id')->where('tenant_id', $request->user()->tenant_id),
            ],
        ]);
    }
}
