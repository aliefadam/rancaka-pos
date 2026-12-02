<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\TransactionStatus;
use App\Enums\UserRole;
use App\Models\CreditCustomer;
use App\Models\CreditPayment;
use App\Models\CreditSale;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\Transaction;
use App\Models\User;
use App\Support\PermissionCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PosCreditPermissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_without_pos_view_cannot_open_pos(): void
    {
        [$employee] = $this->employeeWithPermissions(['dashboard.view']);

        $this->actingAs($employee)
            ->get(route('tenant.pos.index'))
            ->assertForbidden();
    }

    public function test_employee_with_pos_view_but_without_pos_create_cannot_checkout_hold_or_delete_held_sale(): void
    {
        [$employee] = $this->employeeWithPermissions(['pos.view']);
        $held = $this->transaction($employee, TransactionStatus::Held);

        $this->actingAs($employee)->post(route('tenant.pos.checkout'), [])
            ->assertForbidden()
            ->assertSee('href="'.route('tenant.pos.index').'"', false);
        $this->actingAs($employee)->post(route('tenant.pos.hold'), [])->assertForbidden();
        $this->actingAs($employee)->delete(route('tenant.pos.held.destroy', $held))->assertForbidden();
    }

    public function test_credit_sale_routes_enforce_view_and_pay_permissions(): void
    {
        [$employee, $role] = $this->employeeWithPermissions([]);
        [$creditSale, $payment] = $this->creditSaleWithPayment($employee);

        $this->actingAs($employee)->get(route('tenant.credit-sales.index'))->assertForbidden();
        $this->actingAs($employee)->get(route('tenant.credit-sales.show', $creditSale))->assertForbidden();
        $this->actingAs($employee)->get(route('tenant.credit-payments.receipt', $payment))->assertForbidden();
        $this->actingAs($employee)->post(route('tenant.credit-sales.pay', $creditSale), ['amount' => 100])->assertForbidden();

        $role->update(['permissions' => ['credit-sales.view']]);
        $employee = $employee->fresh();

        $this->actingAs($employee)->get(route('tenant.credit-sales.index'))->assertOk();
        $this->actingAs($employee)->get(route('tenant.credit-sales.show', $creditSale))->assertOk();
        $this->actingAs($employee)->get(route('tenant.credit-payments.receipt', $payment))->assertOk();
        $this->actingAs($employee)->post(route('tenant.credit-sales.pay', $creditSale), ['amount' => 100])->assertForbidden();
    }

    public function test_employee_with_credit_pay_permission_can_record_payment(): void
    {
        [$employee] = $this->employeeWithPermissions(['credit-sales.view', 'credit-sales.pay']);
        [$creditSale] = $this->creditSaleWithPayment($employee);

        $this->actingAs($employee)
            ->from(route('tenant.credit-sales.show', $creditSale))
            ->post(route('tenant.credit-sales.pay', $creditSale), ['amount' => 100])
            ->assertRedirect(route('tenant.credit-sales.show', $creditSale))
            ->assertSessionHasNoErrors();
        $this->assertSame(1_100, $creditSale->fresh()->paid_amount);
    }

    public function test_owner_bypasses_pos_and_credit_sale_permissions(): void
    {
        $tenant = Tenant::factory()->create();
        $owner = User::factory()->create(['tenant_id' => $tenant->id, 'role' => UserRole::Owner]);
        [$creditSale, $payment] = $this->creditSaleWithPayment($owner);

        $this->actingAs($owner)->get(route('tenant.pos.index'))->assertOk();
        $this->actingAs($owner)->get(route('tenant.credit-sales.index'))->assertOk();
        $this->actingAs($owner)->get(route('tenant.credit-sales.show', $creditSale))->assertOk();
        $this->actingAs($owner)->get(route('tenant.credit-payments.receipt', $payment))->assertOk();
        $this->actingAs($owner)
            ->from(route('tenant.credit-sales.show', $creditSale))
            ->post(route('tenant.credit-sales.pay', $creditSale), ['amount' => 100])
            ->assertRedirect(route('tenant.credit-sales.show', $creditSale));
    }

    public function test_permission_catalog_contains_pos_and_credit_sale_permissions(): void
    {
        $this->assertContains('pos.view', PermissionCatalog::keys());
        $this->assertContains('pos.create', PermissionCatalog::keys());
        $this->assertContains('credit-sales.view', PermissionCatalog::keys());
        $this->assertContains('credit-sales.pay', PermissionCatalog::keys());
    }

    public function test_owner_can_save_new_role_permission_keys(): void
    {
        $tenant = Tenant::factory()->create();
        $owner = User::factory()->create(['tenant_id' => $tenant->id, 'role' => UserRole::Owner]);
        $permissions = ['pos.view', 'pos.create', 'credit-sales.view', 'credit-sales.pay'];

        $this->actingAs($owner)
            ->post(route('tenant.roles.store'), ['name' => 'Kasir Bon', 'permissions' => $permissions])
            ->assertSessionHasNoErrors();

        $this->assertSame($permissions, Role::where('tenant_id', $tenant->id)->sole()->permissions);
    }

    public function test_login_redirect_respects_dashboard_and_pos_permissions(): void
    {
        [$dashboardEmployee] = $this->employeeWithPermissions(['dashboard.view']);
        [$posEmployee] = $this->employeeWithPermissions(['pos.view']);
        [$noAccessEmployee] = $this->employeeWithPermissions([]);

        foreach ([
            [$dashboardEmployee, 'tenant.dashboard'],
            [$posEmployee, 'tenant.pos.index'],
            [$noAccessEmployee, 'account.edit'],
        ] as [$employee, $destination]) {
            $this->post(route('login'), ['username' => $employee->username, 'password' => 'password'])
                ->assertRedirect(route($destination));
            $this->post(route('logout'));
        }
    }

    public function test_home_redirect_uses_accessible_permission_instead_of_assuming_pos_access(): void
    {
        [$dashboardEmployee] = $this->employeeWithPermissions(['dashboard.view']);
        [$posEmployee] = $this->employeeWithPermissions(['pos.view']);

        $this->actingAs($dashboardEmployee)->get(route('home'))->assertRedirect(route('tenant.dashboard'));
        $this->actingAs($posEmployee)->get(route('home'))->assertRedirect(route('tenant.pos.index'));
    }

    public function test_migration_grants_new_permissions_to_all_existing_roles_and_down_only_removes_them(): void
    {
        [, $firstRole] = $this->employeeWithPermissions(['products.view']);
        [, $secondRole] = $this->employeeWithPermissions(['expenses.create', 'custom.permission']);
        $migration = require $this->permissionMigrationPath();

        $migration->up();

        foreach ([$firstRole, $secondRole] as $role) {
            $this->assertEqualsCanonicalizing(
                array_merge($role->permissions, ['pos.view', 'pos.create', 'credit-sales.view', 'credit-sales.pay']),
                $role->fresh()->permissions,
            );
        }

        $migration->down();

        $this->assertEqualsCanonicalizing(['products.view'], $firstRole->fresh()->permissions);
        $this->assertEqualsCanonicalizing(['expenses.create', 'custom.permission'], $secondRole->fresh()->permissions);
    }

    /** @param array<int, string> $permissions
     * @return array{User, Role}
     */
    private function employeeWithPermissions(array $permissions): array
    {
        $tenant = Tenant::factory()->create();
        $role = Role::create(['tenant_id' => $tenant->id, 'name' => 'Kasir', 'permissions' => $permissions]);
        $employee = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => UserRole::Employee,
            'employee_role_id' => $role->id,
        ]);

        return [$employee, $role];
    }

    private function transaction(User $user, TransactionStatus $status = TransactionStatus::Completed): Transaction
    {
        return Transaction::create([
            'tenant_id' => $user->tenant_id,
            'user_id' => $user->id,
            'invoice_number' => 'TRX-PERM-'.$user->id.'-'.$status->value,
            'status' => $status,
            'payment_method' => PaymentMethod::Credit,
            'subtotal' => 10_000,
            'discount_type' => 'nominal',
            'discount_value' => 0,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'service_charge_amount' => 0,
            'additional_fee' => 0,
            'total' => 10_000,
            'change_amount' => 0,
        ]);
    }

    /** @return array{CreditSale, CreditPayment} */
    private function creditSaleWithPayment(User $user): array
    {
        $transaction = $this->transaction($user);
        $customer = CreditCustomer::create(['tenant_id' => $user->tenant_id, 'name' => 'Pelanggan Tes']);
        $creditSale = CreditSale::create([
            'tenant_id' => $user->tenant_id,
            'transaction_id' => $transaction->id,
            'credit_customer_id' => $customer->id,
            'total_amount' => 10_000,
            'paid_amount' => 1_000,
            'status' => 'outstanding',
        ]);
        $payment = CreditPayment::create([
            'tenant_id' => $user->tenant_id,
            'credit_sale_id' => $creditSale->id,
            'user_id' => $user->id,
            'amount' => 1_000,
            'note' => 'Pembayaran tes',
        ]);

        return [$creditSale, $payment];
    }

    private function permissionMigrationPath(): string
    {
        $matches = glob(database_path('migrations/*cashier_permissions_to_existing_roles.php'));
        $this->assertCount(1, $matches, 'Migration izin POS dan penjualan bon harus tersedia tepat satu.');

        return $matches[0];
    }
}
