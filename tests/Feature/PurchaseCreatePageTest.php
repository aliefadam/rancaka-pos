<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\RawMaterial;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\User;
use App\Services\PurchaseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PurchaseCreatePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_page_provides_latest_purchase_cost_for_current_tenant_only(): void
    {
        $tenant = Tenant::factory()->create();
        $owner = User::factory()->create(['tenant_id' => $tenant->id, 'role' => UserRole::Owner]);
        $category = Category::factory()->create(['tenant_id' => $tenant->id]);
        $product = Product::factory()->create([
            'tenant_id' => $tenant->id,
            'category_id' => $category->id,
            'stock' => 0,
            'cost' => 0,
            'is_active' => true,
            'track_stock' => true,
        ]);
        $supplier = Supplier::create(['tenant_id' => $tenant->id, 'name' => 'Pemasok Utama', 'is_active' => true]);

        $this->purchase($owner, $supplier, $product, today()->subDay()->toDateString(), 12000);
        $this->purchase($owner, $supplier, $product, today()->toDateString(), 15000);

        $otherTenant = Tenant::factory()->create();
        $otherOwner = User::factory()->create(['tenant_id' => $otherTenant->id, 'role' => UserRole::Owner]);
        $otherSupplier = Supplier::create(['tenant_id' => $otherTenant->id, 'name' => 'Pemasok Lain', 'is_active' => true]);
        $otherCategory = Category::factory()->create(['tenant_id' => $otherTenant->id]);
        $otherProduct = Product::factory()->create([
            'tenant_id' => $otherTenant->id,
            'category_id' => $otherCategory->id,
            'stock' => 0,
            'cost' => 0,
        ]);
        $foreignPurchase = $this->purchase($otherOwner, $otherSupplier, $otherProduct, today()->toDateString(), 99000);
        // Even a line marked as local must not expose a foreign purchase's cost.
        $foreignPurchase->items()->update([
            'tenant_id' => $tenant->id,
            'purchasable_id' => $product->id,
            'purchasable_type' => $product->getMorphClass(),
        ]);

        $this->actingAs($owner)
            ->get(route('tenant.purchases.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Tenant/Purchases/Create')
                ->has('products', 1)
                ->where('products.0.id', $product->id)
                ->where('products.0.last_unit_cost', fn ($cost) => (float) $cost === 15000.0)
            );
    }

    public function test_create_page_leaves_last_purchase_cost_null_when_item_has_never_been_purchased(): void
    {
        $tenant = Tenant::factory()->create();
        $owner = User::factory()->create(['tenant_id' => $tenant->id, 'role' => UserRole::Owner]);
        $category = Category::factory()->create(['tenant_id' => $tenant->id]);
        Product::factory()->create([
            'tenant_id' => $tenant->id,
            'category_id' => $category->id,
            'is_active' => true,
            'track_stock' => true,
        ]);

        $this->actingAs($owner)
            ->get(route('tenant.purchases.create'))
            ->assertInertia(fn (Assert $page) => $page->where('products.0.last_unit_cost', null));
    }

    public function test_latest_cost_uses_purchase_date_then_id_and_excludes_void_purchases(): void
    {
        $tenant = Tenant::factory()->create();
        $owner = User::factory()->create(['tenant_id' => $tenant->id, 'role' => UserRole::Owner]);
        $product = Product::factory()->create([
            'tenant_id' => $tenant->id,
            'category_id' => Category::factory()->create(['tenant_id' => $tenant->id])->id,
            'stock' => 0,
            'is_active' => true,
            'track_stock' => true,
        ]);
        $supplier = Supplier::create(['tenant_id' => $tenant->id, 'name' => 'Pemasok', 'is_active' => true]);

        $this->purchase($owner, $supplier, $product, today()->toDateString(), 11000);
        $this->purchase($owner, $supplier, $product, today()->toDateString(), 22000);
        $this->purchase($owner, $supplier, $product, today()->subDay()->toDateString(), 33000);

        $this->actingAs($owner)->get(route('tenant.purchases.create'))
            ->assertInertia(fn (Assert $page) => $page->where('products.0.last_unit_cost', fn ($cost) => (float) $cost === 22000.0));

        $void = $this->purchase($owner, $supplier, $product, today()->toDateString(), 44000);
        $void->update(['document_status' => 'void']);

        $this->actingAs($owner)->get(route('tenant.purchases.create'))
            ->assertInertia(fn (Assert $page) => $page->where('products.0.last_unit_cost', fn ($cost) => (float) $cost === 22000.0));
    }

    public function test_raw_material_cost_is_tenant_scoped_and_never_purchased_material_has_null_cost(): void
    {
        $tenant = Tenant::factory()->create();
        $owner = User::factory()->create(['tenant_id' => $tenant->id, 'role' => UserRole::Owner]);
        $material = RawMaterial::factory()->create(['tenant_id' => $tenant->id, 'stock' => 0, 'name' => 'A Bahan']);
        $neverPurchased = RawMaterial::factory()->create(['tenant_id' => $tenant->id, 'stock' => 0, 'name' => 'Z Bahan']);
        $supplier = Supplier::create(['tenant_id' => $tenant->id, 'name' => 'Pemasok', 'is_active' => true]);
        $this->purchase($owner, $supplier, $material, today()->toDateString(), 12000);

        $otherTenant = Tenant::factory()->create();
        $otherOwner = User::factory()->create(['tenant_id' => $otherTenant->id, 'role' => UserRole::Owner]);
        $otherMaterial = RawMaterial::factory()->create(['tenant_id' => $otherTenant->id, 'stock' => 0]);
        $otherSupplier = Supplier::create(['tenant_id' => $otherTenant->id, 'name' => 'Pemasok Lain', 'is_active' => true]);
        $foreignPurchase = $this->purchase($otherOwner, $otherSupplier, $otherMaterial, today()->toDateString(), 99000);
        $foreignPurchase->items()->update([
            'tenant_id' => $tenant->id,
            'purchasable_id' => $material->id,
            'purchasable_type' => $material->getMorphClass(),
        ]);

        $this->actingAs($owner)->get(route('tenant.purchases.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('rawMaterials', 2)
                ->where('rawMaterials.0.id', $material->id)
                ->where('rawMaterials.0.last_unit_cost', fn ($cost) => (float) $cost === 12000.0)
                ->where('rawMaterials.1.id', $neverPurchased->id)
                ->where('rawMaterials.1.last_unit_cost', null)
            );
    }

    private function purchase(User $owner, Supplier $supplier, Product|RawMaterial $item, string $date, int $unitCost): Purchase
    {
        return app(PurchaseService::class)->create($owner, [
            'supplier_id' => $supplier->id,
            'purchase_date' => $date,
            'payment_term' => 'paid',
            'initial_payment_method' => 'cash',
            'items' => [[
                'item_type' => $item instanceof Product ? 'product' : 'raw_material',
                'item_id' => $item->id,
                'quantity' => 1,
                'unit_cost' => $unitCost,
            ]],
        ]);
    }
}
