<?php

namespace App\Models;

use App\Models\Concerns\HasStockMovements;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

#[Fillable(['name', 'category_id', 'price', 'cost', 'margin_percentage', 'track_stock', 'stock', 'is_active', 'is_onboarding_sample', 'tenant_id', 'source_product_id', 'unit', 'image_path', 'barcode'])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, HasStockMovements;

    protected $appends = ['image_url'];

    protected static function booted(): void
    {
        static::updated(function (Product $product) {
            if ($product->wasChanged('image_path')) {
                $path = $product->getRawOriginal('image_path');
                DB::afterCommit(fn () => self::deleteUnusedImage($path));
            }
        });
        static::deleted(function (Product $product) {
            $path = $product->image_path;
            DB::afterCommit(fn () => self::deleteUnusedImage($path));
        });
    }

    public static function deleteUnusedImage(?string $path): void
    {
        // Catalog copies may share a photo; only the last reference owns cleanup.
        if ($path && ! self::where('image_path', $path)->exists()) {
            Storage::disk('public')->delete($path);
        }
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->image_path ? Storage::disk('public')->url($this->image_path) : null;
    }

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'cost' => 'decimal:4',
            'margin_percentage' => 'decimal:2',
            'track_stock' => 'boolean',
            'is_active' => 'boolean',
            'is_onboarding_sample' => 'boolean',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function rawMaterials(): BelongsToMany
    {
        return $this->belongsToMany(RawMaterial::class, 'product_ingredients')
            ->withPivot('quantity')
            ->withTimestamps();
    }

    public function priceOptions(): HasMany
    {
        return $this->hasMany(ProductPriceOption::class)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function sourceProduct(): BelongsTo
    {
        return $this->belongsTo(self::class, 'source_product_id');
    }
}
