<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Product;
use App\Models\Shift;
use App\Models\Tenant;
use App\Models\Transaction;
use App\Models\User;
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
