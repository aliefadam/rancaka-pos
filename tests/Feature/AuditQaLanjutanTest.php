<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\StockMovementType;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\Shift;
use App\Models\StockMovement;
use App\Models\Tenant;
use App\Models\Transaction;
use App\Models\User;
use App\Services\StockMovementService;
use App\Services\TransactionVoidService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Tes untuk temuan di docs/AUDIT_QA_LANJUTAN.md.
 */
class AuditQaLanjutanTest extends TestCase
{
    use RefreshDatabase;

    public function test_l01_cash_checkout_shares_total_received_and_change_for_the_popup(): void
    {
        [$owner, $product] = $this->store();

        $this->actingAs($owner)
            ->followingRedirects()
            ->post(route('tenant.pos.checkout'), $this->sale($product, ['amount_received' => 20000]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('flash.transaction_summary.payment_method', PaymentMethod::Cash->value)
                ->where('flash.transaction_summary.total', 19000)
                ->where('flash.transaction_summary.amount_received', 20000)
                ->where('flash.transaction_summary.change_amount', 1000));
    }

    public function test_l03_each_action_sends_one_message_with_a_new_id(): void
    {
        [$owner, $product] = $this->store();
        $ids = [];

        foreach (range(1, 2) as $attempt) {
            $this->actingAs($owner)
                ->followingRedirects()
                ->post(route('tenant.pos.hold'), $this->sale($product))
                ->assertInertia(function (Assert $page) use (&$ids) {
                    $page->where('flash.success', 'Transaksi ditahan.');
                    $ids[] = $page->toArray()['props']['flash']['id'];
                });
        }

        $this->assertCount(2, array_unique(array_filter($ids)));
        $this->get(route('tenant.pos.index'))
            ->assertInertia(fn (Assert $page) => $page->where('flash.id', null));
    }

    public function test_l03_unpaid_credit_sale_message_states_the_remaining_debt(): void
    {
        [$owner, $product] = $this->store();
        $credit = [
            'payment_method' => PaymentMethod::Credit->value,
            'amount_received' => null,
            'credit_customer_name' => 'Bu Sari',
        ];

        $this->actingAs($owner)
            ->post(route('tenant.pos.checkout'), $this->sale($product, [...$credit, 'credit_initial_payment' => 0]))
            ->assertSessionHas('success', 'Bon tercatat. Sisa hutang Rp 19.000.');

        $this->actingAs($owner)
            ->post(route('tenant.pos.checkout'), $this->sale($product, [...$credit, 'credit_initial_payment' => 5000]))
            ->assertSessionHas('success', fn (string $message) => str_starts_with($message, 'Transaksi TRX'));
    }

    public function test_l02_payment_summary_excludes_voided_transactions_and_reports_them_separately(): void
    {
        [$owner, $product] = $this->store();

        foreach (range(1, 2) as $attempt) {
            $this->actingAs($owner)->post(route('tenant.pos.checkout'), $this->sale($product));
        }
        $voided = Transaction::query()->latest('id')->firstOrFail();
        app(TransactionVoidService::class)->voidMany($owner, [$voided->id], 'Salah input');

        $this->actingAs($owner)
            ->get(route('tenant.reports.transactions.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('transactions.data', 2)
                ->where('paymentSummary.0.method', PaymentMethod::Cash->value)
                ->where('paymentSummary.0.transaction_count', 1)
                ->where('paymentSummary.0.total_amount', 19000)
                ->where('voidedSummary.transaction_count', 1)
                ->where('voidedSummary.total_amount', 19000));

        $this->actingAs($owner)
            ->get(route('tenant.reports.transactions.index', ['status' => 'completed']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('paymentSummary.0.total_amount', 19000)
                ->where('voidedSummary.transaction_count', 0));
    }

    public function test_l09_closing_a_shift_requires_a_counted_amount(): void
    {
        [$owner] = $this->store();

        $this->actingAs($owner)
            ->post(route('tenant.shift.close'), ['closing_cash' => ''])
            ->assertSessionHasErrors('closing_cash');

        $this->assertNull(Shift::query()->sole()->closed_at);
    }

    public function test_l10_price_above_the_limit_is_rejected_for_the_product_and_its_price_options(): void
    {
        [$owner, , $category] = $this->store();
        $message = 'Harga maksimal Rp 99.999.999.';
        $option = fn (string $name, int $price, bool $default) => [
            'name' => $name, 'price' => $price, 'is_default' => $default, 'is_active' => true,
        ];
        $payload = [
            'name' => 'Kandang Besar',
            'category_id' => $category->id,
            'price' => 999_999_999_999,
            'cost' => 0,
            'margin_percentage' => 0,
        ];

        $this->actingAs($owner)
            ->post(route('tenant.products.store'), $payload)
            ->assertSessionHasErrors(['price' => $message]);
        $this->actingAs($owner)
            ->post(route('tenant.products.store'), [...$payload, 'name' => ''])
            ->assertSessionHasErrors(['name', 'price' => $message]);
        $this->actingAs($owner)
            ->post(route('tenant.products.store'), [
                ...$payload,
                'price_options' => [$option('Harga utama', 50000, true), $option('Grosir', 100_000_000, false)],
            ])
            ->assertSessionHasErrors(['price_options.1.price' => $message]);

        $this->assertDatabaseMissing('products', ['name' => 'Kandang Besar']);
    }

    public function test_l05_products_without_stock_tracking_cannot_receive_stock_changes(): void
    {
        [$owner, $product, $category] = $this->store();
        $service = Product::factory()->create([
            'tenant_id' => $owner->tenant_id, 'category_id' => $category->id,
            'name' => 'Grooming Kucing', 'track_stock' => false, 'stock' => 0,
        ]);
        $adjustment = ['direction' => 'increase', 'quantity' => 3, 'reason' => 'Barang ditemukan'];

        $this->actingAs($owner)
            ->post(route('tenant.stock.products.in'), ['product_id' => $service->id, 'quantity' => 3])
            ->assertSessionHasErrors('product_id');
        $this->actingAs($owner)
            ->post(route('tenant.stock.products.adjustment'), ['product_id' => $service->id, ...$adjustment])
            ->assertSessionHasErrors('product_id');
        $this->assertDatabaseCount('stock_movements', 0);

        $this->actingAs($owner)
            ->post(route('tenant.stock.products.in'), ['product_id' => $product->id, 'quantity' => 3])
            ->assertSessionHasNoErrors();
        $this->actingAs($owner)
            ->post(route('tenant.stock.products.adjustment'), ['product_id' => $product->id, ...$adjustment])
            ->assertSessionHasNoErrors();
        $this->assertSame(26, (int) $product->fresh()->stock);
    }

    public function test_l06_voided_sales_return_stock_with_their_own_movement_type(): void
    {
        [$owner, $product] = $this->store();
        $shampoo = RawMaterial::factory()->create([
            'tenant_id' => $owner->tenant_id, 'name' => 'Shampoo', 'unit' => 'ml', 'stock' => 4700,
        ]);
        $product->rawMaterials()->sync([$shampoo->id => ['quantity' => 50]]);

        $this->actingAs($owner)->post(route('tenant.pos.checkout'), $this->sale($product));
        app(TransactionVoidService::class)->voidMany($owner, [Transaction::query()->sole()->id], 'Tes QA');

        $this->assertSame(20, (int) $product->fresh()->stock);
        $this->assertSame('4700.00', $shampoo->fresh()->stock);
        $this->assertDatabaseHas('stock_movements', ['stockable_type' => Product::class, 'type' => 'sale_void', 'quantity' => 2]);
        $this->assertDatabaseHas('stock_movements', ['stockable_type' => RawMaterial::class, 'type' => 'sale_void', 'quantity' => 100]);
        $this->assertDatabaseMissing('stock_movements', ['type' => 'adjustment']);
    }

    public function test_l06_migration_relabels_only_old_void_movements(): void
    {
        [$owner, $product] = $this->store();
        $void = StockMovementService::record($product, StockMovementType::Adjustment, 2, 'Pembatalan transaksi TRX20261207-0002 (Kasir: Rina; Alasan: Tes)', $owner->id);
        $manual = StockMovementService::record($product, StockMovementType::Adjustment, 1, 'Penambahan: Pembatalan transaksi', $owner->id);
        $purchase = StockMovementService::record($product, StockMovementType::Adjustment, -1, 'Pembatalan belanja stok BL-1: salah', $owner->id);

        $migration = require database_path('migrations/2026_12_22_000000_separate_sale_void_stock_movements.php');
        $migration->up();

        $this->assertSame(StockMovementType::SaleVoid, $void->fresh()->type);
        $this->assertSame(StockMovementType::Adjustment, $manual->fresh()->type);
        $this->assertSame(StockMovementType::Adjustment, $purchase->fresh()->type);

        $migration->down();
        $this->assertSame(StockMovementType::Adjustment, $void->fresh()->type);
    }

    public function test_l07_new_items_and_direct_stock_edits_keep_the_history_equal_to_the_stock(): void
    {
        [$owner, , $category] = $this->store();
        $productData = [
            'name' => 'Pasir Kucing', 'category_id' => $category->id, 'price' => 20000, 'cost' => 12000,
            'margin_percentage' => 66.67, 'track_stock' => true, 'stock' => 200_000_000, 'is_active' => true,
        ];
        $materialData = ['name' => 'Shampoo Curah', 'unit' => 'ml', 'stock' => 5000, 'average_cost' => 10, 'is_active' => true];

        $this->actingAs($owner)->post(route('tenant.products.store'), $productData)->assertSessionHasNoErrors();
        $this->actingAs($owner)->post(route('tenant.products.store'), [...$productData, 'name' => 'Stok Kosong', 'stock' => 0])->assertSessionHasNoErrors();
        $this->actingAs($owner)->post(route('tenant.raw-materials.store'), $materialData)->assertSessionHasNoErrors();

        $product = Product::where('name', 'Pasir Kucing')->sole();
        $material = RawMaterial::sole();
        foreach ([$product, $material] as $item) {
            $movement = $item->stockMovements()->sole();
            $this->assertSame(StockMovementType::Opening, $movement->type);
            $this->assertEquals($item->stock, $movement->quantity);
        }
        $this->assertSame(200_000_000, (int) $product->stock);
        $this->assertSame(12000.0, (float) $product->cost);
        $this->assertSame(0, Product::where('name', 'Stok Kosong')->sole()->stockMovements()->count());

        // Simpan tanpa mengubah stok tidak menambah catatan; mengubah stok menambah satu penyesuaian.
        $this->actingAs($owner)->put(route('tenant.products.update', $product), [...$productData, 'price' => 21000])->assertSessionHasNoErrors();
        $this->assertSame(1, $product->stockMovements()->count());
        $this->actingAs($owner)->put(route('tenant.products.update', $product), [...$productData, 'stock' => 30])->assertSessionHasNoErrors();
        $this->actingAs($owner)->put(route('tenant.raw-materials.update', $material), [...$materialData, 'stock' => 4500.5])->assertSessionHasNoErrors();

        foreach ([$product, $material] as $item) {
            $this->assertSame(2, $item->stockMovements()->count());
            $this->assertEquals((float) $item->fresh()->stock, (float) $item->stockMovements()->sum('quantity'));
        }
    }

    public function test_l07_sample_products_record_opening_stock(): void
    {
        $tenant = Tenant::factory()->create();
        $owner = User::factory()->create(['tenant_id' => $tenant->id, 'role' => UserRole::Owner]);

        $this->actingAs($owner)->post(route('tenant.onboarding.sample-data.store'))->assertSessionHasNoErrors();

        $this->assertSame(5, StockMovement::where('type', StockMovementType::Opening)->count());
        $this->assertEquals(Product::sum('stock'), StockMovement::sum('quantity'));
    }

    public function test_l07_backfill_command_previews_then_records_missing_opening_stock_once(): void
    {
        [$owner, $product] = $this->store();
        StockMovementService::record($product, StockMovementType::Sale, -3, 'Terjual', $owner->id);

        $this->artisan('stock:backfill-opening')->assertSuccessful();
        $this->assertSame(1, $product->stockMovements()->count());

        $this->artisan('stock:backfill-opening', ['--apply' => true])->assertSuccessful();
        $this->artisan('stock:backfill-opening', ['--apply' => true])->assertSuccessful();

        $opening = $product->stockMovements()->where('type', StockMovementType::Opening)->sole();
        $this->assertSame('20.00', $opening->quantity);
        $this->assertSame(17, (int) $product->fresh()->stock);
        $this->assertEquals(17, $product->stockMovements()->sum('quantity'));
    }

    public function test_l08_product_page_reports_low_stock_materials_correctly(): void
    {
        [$owner] = $this->store();
        foreach (['Kantong Plastik' => 300, 'Pasir Curah' => 3, 'Shampoo' => 4700] as $name => $stock) {
            RawMaterial::factory()->create(['tenant_id' => $owner->tenant_id, 'name' => $name, 'stock' => $stock]);
        }

        $this->actingAs($owner)
            ->get(route('tenant.products.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('rawMaterials.0.is_low_stock', false)
                ->where('rawMaterials.1.is_low_stock', true)
                ->where('rawMaterials.2.is_low_stock', false));
    }

    public function test_l14_transaction_detail_data_matches_the_receipt(): void
    {
        [$owner, $product] = $this->store();
        $this->actingAs($owner)->post(route('tenant.pos.checkout'), $this->sale($product, [
            'payment_method' => PaymentMethod::Credit->value, 'amount_received' => null,
            'credit_customer_name' => 'Bu Sari', 'credit_initial_payment' => 5000,
        ]));
        $this->actingAs($owner)->post(route('tenant.pos.checkout'), $this->sale($product, ['amount_received' => 20000]));

        $this->actingAs($owner)
            ->get(route('tenant.reports.transactions.index', ['payment_method' => 'cash']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('transactions.data.0.amount_received', 20000)
                ->where('transactions.data.0.change_amount', 1000));
        $this->actingAs($owner)
            ->get(route('tenant.reports.transactions.index', ['payment_method' => 'credit']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('transactions.data.0.credit_sale.customer.name', 'Bu Sari')
                ->where('transactions.data.0.credit_sale.total_amount', 19000)
                ->where('transactions.data.0.credit_sale.paid_amount', 5000));
    }

    public function test_l11_stock_history_can_be_filtered_by_type_and_period(): void
    {
        [$owner, $product] = $this->store();
        $old = StockMovementService::record($product, StockMovementType::In, 5, 'Lama', $owner->id);
        $old->forceFill(['created_at' => now()->subDays(10)])->saveQuietly();
        StockMovementService::record($product, StockMovementType::In, 1, 'Baru', $owner->id);
        StockMovementService::record($product, StockMovementType::Sale, -1, 'Terjual', $owner->id);

        $assertTotal = fn (int $expected, array $filters) => $this->actingAs($owner)
            ->get(route('tenant.stock.products.index', $filters))
            ->assertInertia(fn (Assert $page) => $page
                ->reloadOnly('history', fn (Assert $page) => $page->where('history.total', $expected)));

        $today = now()->toDateString();
        $assertTotal(3, []);
        $assertTotal(2, ['history_type' => 'in']);
        $assertTotal(2, ['history_from' => $today, 'history_to' => $today]);
        $assertTotal(1, ['history_type' => 'in', 'history_from' => $today]);
        $assertTotal(1, ['history_to' => now()->subDays(10)->toDateString()]);
        $assertTotal(3, ['history_type' => 'ngawur', 'history_from' => '2026-99-99']);
    }

    /**
     * @return array{User, Product, Category}
     */
    private function store(): array
    {
        $tenant = Tenant::factory()->create();
        $owner = User::factory()->create(['tenant_id' => $tenant->id, 'role' => UserRole::Owner]);
        $category = Category::factory()->create(['tenant_id' => $tenant->id]);
        $product = Product::factory()->create([
            'tenant_id' => $tenant->id,
            'category_id' => $category->id,
            'name' => 'Makanan Kucing',
            'price' => 9500,
            'cost' => 5000,
            'track_stock' => true,
            'stock' => 20,
            'is_active' => true,
        ]);
        Shift::create([
            'tenant_id' => $tenant->id,
            'user_id' => $owner->id,
            'opening_cash' => 200000,
            'opened_at' => now(),
        ]);

        return [$owner, $product, $category];
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function sale(Product $product, array $overrides = []): array
    {
        return [
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
            'payment_method' => PaymentMethod::Cash->value,
            'amount_received' => 19000,
            ...$overrides,
        ];
    }
}
