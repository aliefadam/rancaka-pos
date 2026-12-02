<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\DevelopmentTicket;
use App\Models\Expense;
use App\Models\Purchase;
use App\Models\PurchaseInstallment;
use App\Models\StockOpname;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PurchaseDateSerializationTest extends TestCase
{
    use RefreshDatabase;

    private string $originalTimezone;

    protected function setUp(): void
    {
        parent::setUp();

        $this->originalTimezone = date_default_timezone_get();
        config(['app.timezone' => 'Asia/Jakarta']);
        date_default_timezone_set('Asia/Jakarta');
        $this->travelTo('2026-12-02 10:00:00');
    }

    protected function tearDown(): void
    {
        $this->travelBack();
        date_default_timezone_set($this->originalTimezone);

        parent::tearDown();
    }

    public function test_purchase_list_sends_calendar_dates_without_utc_conversion(): void
    {
        $this->createPurchase();

        $this->get(route('tenant.purchases.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Tenant/Purchases/Index')
                ->where('purchases.data.0.purchase_date', '2026-12-02')
                ->where('purchases.data.0.due_date', '2026-12-31')
            );
    }

    public function test_payable_list_sends_calendar_dates_without_utc_conversion(): void
    {
        $this->createPurchase();

        $this->get(route('tenant.supplier-payables.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Tenant/Payables/Index')
                ->where('payables.data.0.purchase_date', '2026-12-02')
                ->where('payables.data.0.due_date', '2026-12-31')
                ->where('payables.data.0.is_overdue', false)
            );
    }

    public function test_purchase_detail_sends_calendar_dates_for_installments_and_payments(): void
    {
        $purchase = $this->createPurchase();
        $purchase->installments()->create([
            'tenant_id' => $purchase->tenant_id,
            'sequence' => 1,
            'due_date' => '2026-12-31',
            'planned_amount' => 100000,
            'paid_amount' => 0,
            'status' => 'unpaid',
        ]);
        $purchase->payments()->create([
            'tenant_id' => $purchase->tenant_id,
            'supplier_id' => $purchase->supplier_id,
            'number' => 'PAY-DATE-001',
            'payment_date' => '2026-12-02',
            'amount' => 10000,
            'payment_method' => 'cash',
            'created_by' => $purchase->created_by,
            'status' => 'valid',
        ]);

        $this->get(route('tenant.purchases.show', $purchase))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Tenant/Purchases/Show')
                ->where('purchase.purchase_date', '2026-12-02')
                ->where('purchase.due_date', '2026-12-31')
                ->where('purchase.installments.0.due_date', '2026-12-31')
                ->where('purchase.payments.0.payment_date', '2026-12-02')
            );
    }

    public function test_pure_date_casts_keep_carbon_access_and_null_dates(): void
    {
        foreach ([
            [new Purchase, 'purchase_date'],
            [new Purchase, 'due_date'],
            [new PurchaseInstallment, 'due_date'],
            [new SupplierPayment, 'payment_date'],
            [new StockOpname, 'opname_date'],
            [new Expense, 'expense_date'],
            [new DevelopmentTicket, 'target_date'],
        ] as [$model, $field]) {
            $model->$field = '2026-12-02';
            $this->assertSame('2026-12-02', $model->toArray()[$field]);
            $this->assertSame('02 Dec 2026', $model->$field->format('d M Y'));
            $model->$field = null;
            $this->assertNull($model->toArray()[$field]);
        }
    }

    private function createPurchase(): Purchase
    {
        $tenant = Tenant::factory()->create();
        $owner = User::factory()->create(['tenant_id' => $tenant->id, 'role' => UserRole::Owner]);
        $supplier = Supplier::create(['tenant_id' => $tenant->id, 'name' => 'Pemasok Tanggal', 'is_active' => true]);
        $this->actingAs($owner);

        return Purchase::create([
            'tenant_id' => $tenant->id,
            'supplier_id' => $supplier->id,
            'number' => 'PUR-DATE-001',
            'purchase_date' => '2026-12-02',
            'payment_term' => 'credit',
            'due_date' => '2026-12-31',
            'items_subtotal' => 100000,
            'discount_amount' => 0,
            'additional_cost_amount' => 0,
            'total_amount' => 100000,
            'paid_amount' => 0,
            'balance_amount' => 100000,
            'document_status' => 'posted',
            'payment_status' => 'unpaid',
            'created_by' => $owner->id,
        ]);
    }
}
