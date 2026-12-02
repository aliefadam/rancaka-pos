<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductImageTest extends TestCase
{
    use RefreshDatabase;

    public function test_images_are_optimized_replaced_removed_and_deleted_after_commit(): void
    {
        Storage::fake('public');
        $tenant = Tenant::factory()->create();
        $owner = User::factory()->create(['tenant_id' => $tenant->id, 'role' => UserRole::Owner]);
        $category = Category::factory()->create(['tenant_id' => $tenant->id]);
        $payload = ['name' => 'Kopi', 'category_id' => $category->id, 'price' => 10000, 'cost' => 0, 'margin_percentage' => 0];
        $this->actingAs($owner)->post(route('tenant.products.store'), [...$payload, 'image' => UploadedFile::fake()->image('kopi.jpg')])->assertSessionHasNoErrors();
        $product = Product::sole();
        $old = $product->image_path;
        $this->assertStringEndsWith('.webp', $old);
        Storage::disk('public')->assertExists($old);
        $this->put(route('tenant.products.update', $product), [...$payload, 'image' => UploadedFile::fake()->image('baru.png')])->assertSessionHasNoErrors();
        Storage::disk('public')->assertMissing($old);
        $old = $product->fresh()->image_path;
        $this->put(route('tenant.products.update', $product), [...$payload, 'remove_image' => true])->assertSessionHasNoErrors();
        Storage::disk('public')->assertMissing($old);
        $this->assertNull($product->fresh()->image_path);
        $this->put(route('tenant.products.update', $product), [...$payload, 'image' => UploadedFile::fake()->image('akhir.jpg')])->assertSessionHasNoErrors();
        $old = $product->fresh()->image_path;
        $this->delete(route('tenant.products.destroy', $product))->assertSessionHasNoErrors();
        Storage::disk('public')->assertMissing($old);
    }

    public function test_invalid_image_is_rejected_without_creating_product(): void
    {
        Storage::fake('public');
        $tenant = Tenant::factory()->create();
        $owner = User::factory()->create(['tenant_id' => $tenant->id, 'role' => UserRole::Owner]);
        $category = Category::factory()->create(['tenant_id' => $tenant->id]);
        $this->actingAs($owner)->post(route('tenant.products.store'), [
            'name' => 'Kopi', 'category_id' => $category->id, 'price' => 10000,
            'cost' => 0, 'margin_percentage' => 0,
            'image' => UploadedFile::fake()->create('dokumen.pdf', 10, 'application/pdf'),
        ])->assertSessionHasErrors('image');
        $this->assertDatabaseCount('products', 0);
    }

    public function test_shared_catalog_image_survives_replacement_and_deletion_until_last_reference(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('products/shared.webp', 'photo');
        $sourceCategory = Category::factory()->create(['tenant_id' => Tenant::factory()->create()->id]);
        $copyCategory = Category::factory()->create(['tenant_id' => Tenant::factory()->create()->id]);
        $source = Product::factory()->create(['tenant_id' => $sourceCategory->tenant_id, 'category_id' => $sourceCategory->id, 'image_path' => 'products/shared.webp']);
        $copy = Product::factory()->create(['tenant_id' => $copyCategory->tenant_id, 'category_id' => $copyCategory->id, 'source_product_id' => $source->id, 'image_path' => $source->image_path]);
        $source->update(['image_path' => null]);
        Storage::disk('public')->assertExists('products/shared.webp');
        $source->delete();
        Storage::disk('public')->assertExists('products/shared.webp');
        $copy->delete();
        Storage::disk('public')->assertMissing('products/shared.webp');
    }
}
