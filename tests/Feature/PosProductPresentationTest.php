<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PosProductPresentationTest extends TestCase
{
    use RefreshDatabase;

    public function test_pos_transmits_service_without_stock_limit_and_stock_tracked_product_with_price_options(): void
    {
        $tenant = Tenant::factory()->create();
        $owner = User::factory()->create(['tenant_id' => $tenant->id, 'role' => UserRole::Owner]);
        $category = Category::factory()->create(['tenant_id' => $tenant->id]);
        $service = Product::factory()->create([
            'category_id' => $category->id,
            'tenant_id' => $tenant->id,
            'name' => 'Jasa Bungkus',
            'track_stock' => false,
            'stock' => 95,
        ]);
        $service->priceOptions()->create([
            'name' => 'Paket',
            'price' => 15000,
            'is_default' => false,
            'is_active' => true,
            'sort_order' => 1,
        ]);
        Product::factory()->create([
            'category_id' => $category->id,
            'tenant_id' => $tenant->id,
            'name' => 'Air Mineral',
            'track_stock' => true,
            'stock' => 7,
            'unit' => 'botol',
            'barcode' => '00012345',
        ]);

        $this->actingAs($owner)->get(route('tenant.pos.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Tenant/Pos/Index')
                ->has('products', 2)
                ->where('products.0.name', 'Air Mineral')
                ->where('products.0.barcode', '00012345')
                ->where('products.0.unit', 'botol')
                ->where('products.0.image_url', null)
                ->where('products.0.track_stock', true)
                ->where('products.0.available_quantity', 7)
                ->has('products.0.price_options', 1)
                ->where('products.1.name', 'Jasa Bungkus')
                ->where('products.1.track_stock', false)
                ->where('products.1.stock', 95)
                ->where('products.1.available_quantity', null)
                ->has('products.1.price_options', 2)
                ->where('products.1.price_options.1.name', 'Paket')
                ->etc());
    }
}
