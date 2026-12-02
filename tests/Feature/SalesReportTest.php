<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\TransactionStatus;
use App\Enums\UserRole;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SalesReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_sales_report_is_separate_and_filters_completed_sales_by_tenant_and_period(): void
    {
        $tenant = Tenant::factory()->create();
        $owner = User::factory()->create(['tenant_id' => $tenant->id, 'role' => UserRole::Owner]);
        $other = Tenant::factory()->create();
        $outsider = User::factory()->create(['tenant_id' => $other->id, 'role' => UserRole::Owner]);

        $sale = $this->sale($owner, 120000, '2026-10-15 10:30:00', PaymentMethod::Cash);
        $sale->items()->create(['product_name' => 'Kopi Susu', 'unit_price' => 60000, 'quantity' => 2, 'subtotal' => 120000]);
        $this->sale($owner, 40000, '2026-10-15 11:00:00', PaymentMethod::Qris);
        $this->sale($owner, 50000, '2026-11-01 12:00:00', PaymentMethod::Cash);
        $this->sale($outsider, 900000, '2026-10-15 10:00:00', PaymentMethod::Cash);
        $void = $this->sale($owner, 800000, '2026-10-15 10:00:00', PaymentMethod::Cash);
        $void->update(['status' => TransactionStatus::Voided]);

        $this->actingAs($owner)->get(route('tenant.reports.sales.index', ['period' => 'daily', 'date' => '2026-10-15']))
            ->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Tenant/Reports/Sales/Index')
            ->where('summary.revenue', 160000)
            ->where('summary.transactionCount', 2)
            ->where('summary.average', 80000)
            ->where('topProducts.0.name', 'Kopi Susu')
            ->where('paymentMethods.0.revenue', 120000)
            ->where('paymentMethods.1.revenue', 40000)
            ->has('chart', 24)
            ->where('chart.0.key', '00')
            ->where('chart.0.hour', 0)
            ->where('chart.0.revenue', 0)
            ->where('chart.0.transactions', 0)
            ->where('chart.10.key', '10')
            ->where('chart.10.revenue', 120000)
            ->where('chart.11.revenue', 40000)
            ->where('chart.23.key', '23')
            ->where('chart.23.revenue', 0));

        foreach ([
            ['monthly', ['month' => '2026-10'], 160000, 'daily'],
            ['yearly', ['year' => '2026'], 210000, 'monthly'],
            ['custom', ['start_date' => '2026-10-15', 'end_date' => '2026-11-01'], 210000, 'daily'],
        ] as [$period, $dates, $revenue, $granularity]) {
            $this->actingAs($owner)->get(route('tenant.reports.sales.index', ['period' => $period, ...$dates]))
                ->assertInertia(fn (Assert $page) => $page->where('summary.revenue', $revenue)->where('granularity', $granularity));
        }
    }

    public function test_permission_and_tenant_scope_are_enforced(): void
    {
        $tenant = Tenant::factory()->create();
        $role = Role::create(['tenant_id' => $tenant->id, 'name' => 'Kasir', 'permissions' => ['financial-reports.view']]);
        $employee = User::factory()->create(['tenant_id' => $tenant->id, 'role' => UserRole::Employee, 'employee_role_id' => $role->id]);
        $this->actingAs($employee)->get(route('tenant.reports.sales.index'))->assertForbidden();
        $role->update(['permissions' => ['transactions.view']]);
        $this->actingAs($employee->fresh())->get(route('tenant.reports.sales.index', ['scope' => 'combined']))
            ->assertOk()->assertInertia(fn (Assert $page) => $page->where('outletScope.tenant_ids', [$tenant->id]));
        $this->actingAs($employee->fresh())->get(route('tenant.reports.financial.index'))->assertForbidden();
    }

    private function sale(User $user, int $total, string $date, PaymentMethod $method): Transaction
    {
        $sale = Transaction::create([
            'tenant_id' => $user->tenant_id, 'user_id' => $user->id,
            'invoice_number' => 'TRX-'.uniqid(), 'status' => TransactionStatus::Completed,
            'payment_method' => $method, 'subtotal' => $total, 'total' => $total,
        ]);
        $sale->forceFill(['created_at' => $date, 'updated_at' => $date])->saveQuietly();

        return $sale;
    }
}
