<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Product;
use App\Models\Shift;
use App\Models\Tenant;
use App\Models\User;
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
