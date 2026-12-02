<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\TransactionStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Expense;
use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\Role;
use App\Models\Shift;
use App\Models\Tenant;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TenantDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_uses_completed_transactions_from_the_authenticated_tenant(): void
    {
        $tenant = Tenant::factory()->create(['require_cashier_shift' => true]);
        $otherTenant = Tenant::factory()->create();
        $owner = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => UserRole::Owner,
        ]);
        $shift = Shift::factory()->create([
            'tenant_id' => $tenant->id,
            'user_id' => $owner->id,
            'opened_at' => now()->startOfDay(),
        ]);
        $category = Category::factory()->create([
            'tenant_id' => $tenant->id,
        ]);
        $product = Product::factory()->create([
            'tenant_id' => $tenant->id,
            'category_id' => $category->id,
            'name' => 'Kopi Susu',
            'track_stock' => true,
            'is_active' => true,
            'stock' => 3,
        ]);

        $transaction = Transaction::factory()->create([
            'tenant_id' => $tenant->id,
            'shift_id' => $shift->id,
            'user_id' => $owner->id,
            'status' => TransactionStatus::Completed,
            'payment_method' => PaymentMethod::Cash,
            'subtotal' => 30000,
            'additional_fee' => 0,
            'total' => 30000,
            'created_at' => now(),
        ]);
        $transaction->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'unit_price' => 10000,
            'cost_snapshot' => 4000,
            'total_cost_snapshot' => 12000,
            'quantity' => 3,
            'subtotal' => 30000,
        ]);

        Transaction::factory()->create([
            'tenant_id' => $tenant->id,
            'shift_id' => $shift->id,
            'user_id' => $owner->id,
            'status' => TransactionStatus::Held,
            'total' => 90000,
            'created_at' => now(),
        ]);
        Expense::create([
            'tenant_id' => $tenant->id,
            'user_id' => $owner->id,
            'expense_date' => today(),
            'category' => 'Operasional',
            'amount' => 12000,
            'description' => 'Biaya kebersihan',
            'receipt_path' => 'expenses/test-receipt.pdf',
        ]);
        $otherOwner = User::factory()->create([
            'tenant_id' => $otherTenant->id,
            'role' => UserRole::Owner,
        ]);
        $otherShift = Shift::factory()->create([
            'tenant_id' => $otherTenant->id,
            'user_id' => $otherOwner->id,
            'opened_at' => now()->startOfDay(),
        ]);
        Transaction::factory()->create([
            'tenant_id' => $otherTenant->id,
            'shift_id' => $otherShift->id,
            'user_id' => $otherOwner->id,
            'status' => TransactionStatus::Completed,
            'total' => 100000,
            'created_at' => now(),
        ]);

        $response = $this->actingAs($owner)->get(route('tenant.dashboard'));

        $response->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Tenant/Dashboard')
            ->where('filters.period', 'today')
            ->where('summary.0.key', 'revenue')
            ->where('summary.0.value', 'Rp 30.000')
            ->where('summary.1.key', 'profit')
            ->where('summary.1.value', 'Rp 6.000')
            ->where('summary.1.subtitle', 'Hasil jualan dikurangi modal barang dan biaya')
            ->where('summary.2.value', '1')
            ->where('trendTotal', 'Rp 30.000')
            ->where('topProducts.0.name', 'Kopi Susu')
            ->where('topProducts.0.sold', 3)
            ->where('topProducts.0.revenue', 'Rp 30.000')
            ->where('paymentMethods.0.key', 'cash')
            ->where('paymentMethods.0.value', 'Rp 30.000')
            ->where('paymentMethods.0.percentage', 100)
            ->where('attentionItems.0.key', 'stock')
            ->where('hasDashboardData', true)
            ->where('onboarding', null)
            ->where('capabilities.can_view_profit', true)
            ->where('activeShift.cashier', $owner->name)
        );
    }

    public function test_dashboard_shows_only_active_low_raw_material_stock_for_its_tenant(): void
    {
        $tenant = Tenant::factory()->create(['interface_mode' => 'complete']);
        $otherTenant = Tenant::factory()->create();
        $owner = User::factory()->create(['tenant_id' => $tenant->id, 'role' => UserRole::Owner]);

        foreach ([
            [$tenant, 'Pasir curah', 4.75, true],
            [$tenant, 'Pakan curah', 5, true],
            [$tenant, 'Stok cukup', 5.01, true],
            [$tenant, 'Bahan tidak aktif', 0, false],
            [$otherTenant, 'Bahan toko lain', 0, true],
        ] as [$store, $name, $stock, $active]) {
            RawMaterial::factory()->for($store)->create([
                'name' => $name, 'stock' => $stock, 'unit' => 'kg', 'is_active' => $active,
            ]);
        }

        $this->actingAs($owner)->get(route('tenant.dashboard'))->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('attentionItems', 1)
                ->where('attentionItems.0.key', 'raw_material_stock')
                ->where('attentionItems.0.label', '2 bahan baku menipis')
                ->where('attentionItems.0.detail', 'Pasir curah (4,75 kg), Pakan curah (5 kg)')
                ->where('attentionItems.0.href', route('tenant.stock.raw-materials.index')));
    }

    public function test_dashboard_raw_material_alert_respects_inventory_module_and_view_permissions(): void
    {
        $tenant = Tenant::factory()->create(['interface_mode' => 'simple', 'enabled_modules' => ['inventory']]);
        RawMaterial::factory()->for($tenant)->create(['stock' => 3]);

        foreach ([
            [[], null],
            [['raw-materials.view'], 'tenant.raw-materials.index'],
            [['stock-raw-materials.view'], 'tenant.stock.raw-materials.index'],
            [['raw-materials.view', 'stock-raw-materials.view'], 'tenant.stock.raw-materials.index'],
        ] as [$permissions, $destination]) {
            $role = Role::create([
                'tenant_id' => $tenant->id,
                'name' => 'Petugas '.count($permissions).' '.implode(', ', $permissions),
                'permissions' => ['dashboard.view', ...$permissions],
            ]);
            $employee = User::factory()->create([
                'tenant_id' => $tenant->id,
                'role' => UserRole::Employee,
                'employee_role_id' => $role->id,
            ]);

            $this->actingAs($employee)->get(route('tenant.dashboard'))->assertOk()
                ->assertInertia(fn (Assert $page) => $destination
                    ? $page->has('attentionItems', 1)->where('attentionItems.0.href', route($destination))
                    : $page->has('attentionItems', 0));

            if ($destination) {
                $this->get(route($destination))->assertOk();
            }
        }

        $tenant->update(['enabled_modules' => []]);
        $owner = User::factory()->create(['tenant_id' => $tenant->id, 'role' => UserRole::Owner]);
        $this->actingAs($owner)->get(route('tenant.dashboard'))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('attentionItems', 0));
    }

    public function test_dashboard_reminds_about_open_cashier_shift_from_before_today(): void
    {
        $this->travelTo(Carbon::parse('2026-12-02 00:30:00', 'Asia/Jakarta'));

        $tenant = Tenant::factory()->create(['require_cashier_shift' => true]);
        $otherTenant = Tenant::factory()->create(['require_cashier_shift' => true]);
        $owner = User::factory()->create(['tenant_id' => $tenant->id, 'role' => UserRole::Owner]);
        $otherOwner = User::factory()->create(['tenant_id' => $otherTenant->id, 'role' => UserRole::Owner]);

        Shift::factory()->create([
            'tenant_id' => $tenant->id,
            'user_id' => $owner->id,
            'opened_at' => today('Asia/Jakarta')->subDay()->setTime(23, 30),
            'closed_at' => null,
        ]);
        Shift::factory()->create([
            'tenant_id' => $otherTenant->id,
            'user_id' => $otherOwner->id,
            'opened_at' => today('Asia/Jakarta')->subDays(2),
            'closed_at' => null,
        ]);

        $this->actingAs($owner)->get(route('tenant.dashboard'))->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('activeShift.cashier', $owner->name)
                ->where('activeShift.is_stale', true)
                ->where('attentionItems.0.key', 'shift')
                ->where('attentionItems.0.detail', $owner->name.' · Dibuka 01 Des 2026, 23:30 WIB · Tutup sesi agar laporan sesi akurat.')
                ->where('attentionItems.0.href', route('tenant.reports.shifts.index')));
    }

    public function test_dashboard_does_not_remind_about_today_closed_or_other_tenant_shifts(): void
    {
        $tenant = Tenant::factory()->create(['require_cashier_shift' => true]);
        $otherTenant = Tenant::factory()->create(['require_cashier_shift' => true]);
        $owner = User::factory()->create(['tenant_id' => $tenant->id, 'role' => UserRole::Owner]);
        $otherOwner = User::factory()->create(['tenant_id' => $otherTenant->id, 'role' => UserRole::Owner]);

        Shift::factory()->create(['tenant_id' => $tenant->id, 'user_id' => $owner->id, 'opened_at' => now(), 'closed_at' => null]);
        Shift::factory()->create(['tenant_id' => $tenant->id, 'user_id' => $owner->id, 'opened_at' => now()->subDays(2), 'closed_at' => now()->subDay()]);
        Shift::factory()->create(['tenant_id' => $otherTenant->id, 'user_id' => $otherOwner->id, 'opened_at' => now()->subDays(2), 'closed_at' => null]);

        $this->actingAs($owner)->get(route('tenant.dashboard'))->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('activeShift.is_stale', false)
                ->where('attentionItems', fn ($items) => collect($items)->doesntContain('key', 'shift')));
    }

    public function test_dashboard_shift_reminder_requires_report_permission_but_not_mandatory_shifts(): void
    {
        $tenant = Tenant::factory()->create(['require_cashier_shift' => true]);
        $role = Role::create(['tenant_id' => $tenant->id, 'name' => 'Kasir', 'permissions' => ['dashboard.view']]);
        $employee = User::factory()->create(['tenant_id' => $tenant->id, 'role' => UserRole::Employee, 'employee_role_id' => $role->id]);
        Shift::factory()->create(['tenant_id' => $tenant->id, 'user_id' => $employee->id, 'opened_at' => now()->subDay(), 'closed_at' => null]);

        $this->actingAs($employee)->get(route('tenant.dashboard'))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('activeShift.cashier', $employee->name)->has('attentionItems', 0));
        $this->get(route('tenant.reports.shifts.index'))->assertForbidden();

        $role->update(['permissions' => ['dashboard.view', 'shift-reports.view']]);
        $this->actingAs($employee->fresh())->get(route('tenant.dashboard'))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('attentionItems.0.key', 'shift'));
        $this->get(route('tenant.reports.shifts.index'))->assertOk();

        $tenant->update(['require_cashier_shift' => false]);
        $this->actingAs($employee->fresh())->get(route('tenant.dashboard'))->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('attentionItems.0.key', 'shift')
                ->where('attentionItems.0.href', route('tenant.reports.shifts.index')));
    }

    public function test_dashboard_period_filter_applies_to_summary_and_comparison(): void
    {
        $tenant = Tenant::factory()->create();
        $owner = User::factory()->create(['tenant_id' => $tenant->id, 'role' => UserRole::Owner]);
        $shift = Shift::factory()->create(['tenant_id' => $tenant->id, 'user_id' => $owner->id, 'opened_at' => now()]);

        foreach ([
            [now(), 10000],
            [now()->subDays(2), 20000],
            [now()->subDays(8), 10000],
        ] as [$createdAt, $total]) {
            Transaction::factory()->create([
                'tenant_id' => $tenant->id,
                'shift_id' => $shift->id,
                'user_id' => $owner->id,
                'status' => TransactionStatus::Completed,
                'payment_method' => PaymentMethod::Cash,
                'subtotal' => $total,
                'total' => $total,
                'created_at' => $createdAt,
            ]);
        }

        $this->actingAs($owner)
            ->get(route('tenant.dashboard', ['period' => '7days']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.period', '7days')
                ->where('summary.0.value', 'Rp 30.000')
                ->where('summary.0.comparison.percentage', 200)
                ->where('summary.0.comparison.label', '7 hari sebelumnya')
                ->has('salesTrend', 7));
    }

    public function test_employee_without_financial_permission_does_not_receive_profit_summary(): void
    {
        $tenant = Tenant::factory()->create();
        $role = Role::create([
            'tenant_id' => $tenant->id,
            'name' => 'Supervisor Kasir',
            'permissions' => ['dashboard.view'],
        ]);
        $employee = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => UserRole::Employee,
            'employee_role_id' => $role->id,
        ]);

        $this->actingAs($employee)
            ->get(route('tenant.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('summary.1.key', 'products')
                ->has('summary', 3)
                ->where('capabilities.can_view_profit', false)
                ->where('capabilities.can_view_financial_report', false));

        $this->actingAs($employee)
            ->post(route('tenant.onboarding.sample-data.store'))
            ->assertForbidden();
    }

    public function test_new_owner_receives_onboarding_steps_and_empty_dashboard_state(): void
    {
        $tenant = Tenant::factory()->create(['phone' => '081234567890', 'address' => null]);
        $owner = User::factory()->create(['tenant_id' => $tenant->id, 'role' => UserRole::Owner]);

        $this->actingAs($owner)
            ->get(route('tenant.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('hasDashboardData', false)
                ->where('onboarding.completed_steps', 0)
                ->where('onboarding.steps.0.key', 'store')
                ->where('onboarding.steps.0.complete', false)
                ->where('onboarding.steps.1.key', 'product')
                ->where('onboarding.steps.1.complete', false)
                ->where('onboarding.steps.2.key', 'transaction')
                ->where('onboarding.can_create_sample_data', true)
                ->where('sampleData.has_sample_data', false)
                ->where('sampleData.can_manage', true));
    }

    public function test_owner_can_create_and_remove_onboarding_sample_products(): void
    {
        $tenant = Tenant::factory()->create();
        $owner = User::factory()->create(['tenant_id' => $tenant->id, 'role' => UserRole::Owner]);

        $this->actingAs($owner)
            ->post(route('tenant.onboarding.sample-data.store'))
            ->assertRedirect();

        $this->assertDatabaseCount('products', 5);
        $this->assertDatabaseCount('product_price_options', 5);
        $this->assertDatabaseHas('categories', [
            'tenant_id' => $tenant->id,
            'is_onboarding_sample' => true,
        ]);
        $this->assertDatabaseHas('products', [
            'tenant_id' => $tenant->id,
            'name' => 'Kopi Susu',
            'is_onboarding_sample' => true,
        ]);

        $this->actingAs($owner)
            ->delete(route('tenant.onboarding.sample-data.destroy'))
            ->assertRedirect();

        $this->assertDatabaseMissing('products', [
            'tenant_id' => $tenant->id,
            'is_onboarding_sample' => true,
        ]);
        $this->assertDatabaseMissing('categories', [
            'tenant_id' => $tenant->id,
            'is_onboarding_sample' => true,
        ]);
    }
}
