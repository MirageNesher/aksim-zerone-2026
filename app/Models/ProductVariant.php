<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductVariant extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'product_id',
        'color_id',
        'material_id',
        'name',
        'sku',
        'size_label',
        'price',
        'old_price',
        'width_cm',
        'height_cm',
        'depth_cm',
        'weight_kg',
        'is_default',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'old_price' => 'decimal:2',
            'width_cm' => 'integer',
            'height_cm' => 'integer',
            'depth_cm' => 'integer',
            'weight_kg' => 'decimal:2',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function getAvailableStockAttribute(): int
    {
        if ($this->relationLoaded('stocks')) {
            return (int) $this->getRelation('stocks')
                ->filter(fn (Stock $stock) => ! $stock->relationLoaded('warehouse') || ($stock->warehouse?->is_active ?? true))
                ->sum(fn (Stock $stock) => max(0, $stock->quantity - $stock->reserved_quantity));
        }

        return (int) Stock::query()
            ->where('product_variant_id', $this->id)
            ->whereHas('warehouse', fn ($q) => $q->where('is_active', true))
            ->get()
            ->sum(fn (Stock $stock) => max(0, $stock->quantity - $stock->reserved_quantity));
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function color(): BelongsTo
    {
        return $this->belongsTo(Color::class);
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(Stock::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }
}
