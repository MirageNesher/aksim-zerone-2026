<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_ARCHIVED = 'archived';

    protected $fillable = [
        'category_id',
        'manufacturer_id',
        'collection_id',
        'name',
        'slug',
        'sku',
        'short_description',
        'description',
        'price',
        'old_price',
        'status',
        'is_hit',
        'is_new',
        'is_featured',
        'width_cm',
        'height_cm',
        'depth_cm',
        'weight_kg',
        'warranty_months',
        'rating_avg',
        'reviews_count',
        'views_count',
        'sales_count',
        'dimensions_scheme',
        'meta_title',
        'meta_description',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'old_price' => 'decimal:2',
            'is_hit' => 'boolean',
            'is_new' => 'boolean',
            'is_featured' => 'boolean',
            'width_cm' => 'integer',
            'height_cm' => 'integer',
            'depth_cm' => 'integer',
            'weight_kg' => 'decimal:2',
            'warranty_months' => 'integer',
            'rating_avg' => 'decimal:2',
            'reviews_count' => 'integer',
            'views_count' => 'integer',
            'sales_count' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function manufacturer(): BelongsTo
    {
        return $this->belongsTo(Manufacturer::class);
    }

    public function collection(): BelongsTo
    {
        return $this->belongsTo(Collection::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('sort_order');
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    public function mainImage(): HasOne
    {
        return $this->hasOne(ProductImage::class)->where('is_main', true);
    }

    public function getMainImageAttribute(): ?ProductImage
    {
        if ($this->relationLoaded('mainImage') && $this->getRelation('mainImage')) {
            return $this->getRelation('mainImage');
        }

        if ($this->relationLoaded('images')) {
            return $this->getRelation('images')->firstWhere('is_main', true)
                ?? $this->getRelation('images')->first();
        }

        return $this->mainImage()->first() ?? $this->images()->first();
    }

    public function attributeValues(): HasMany
    {
        return $this->hasMany(AttributeValue::class)->orderBy('sort_order');
    }

    public function rooms(): BelongsToMany
    {
        return $this->belongsToMany(Room::class, 'product_room');
    }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'product_service')
            ->withPivot(['price', 'is_required'])
            ->withTimestamps();
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(Stock::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function stockSubscriptions(): HasMany
    {
        return $this->hasMany(StockSubscription::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    public function favorites(): HasMany
    {
        return $this->hasMany(Favorite::class);
    }

    public function favoritedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'favorites')->withTimestamps();
    }
    public function getBasePriceAttribute($value)
    {
        if (!empty($value) && (float) $value > 0) {
            return $value;
        }
        return $this->price;
    }


    public function getPriceAttribute()
    {
        if (empty($this->attributes['base_price']) || (float) $this->attributes['base_price'] <= 0) {
            if ($this->relationLoaded('variants') && $this->variants->isNotEmpty()) {
                $minLoaded = $this->variants->where('price', '>', 0)->min('price');
                if ($minLoaded) return $minLoaded;
            }
            if (!empty($this->attributes['id'])) {
                $minDb = \Illuminate\Support\Facades\DB::table('product_variants')
                    ->where('product_id', $this->attributes['id'])
                    ->where('price', '>', 0)
                    ->min('price');
                if ($minDb) return $minDb;
            }
        }
        if (!empty($this->attributes['base_price']) && (float)$this->attributes['base_price'] > 0) {
            return $this->attributes['base_price'];
        }
        return $this->variants->min('price') ?? 0;
    }

    public function getInStockAttribute(): bool
    {
        if ($this->relationLoaded('variants') || $this->variants()->exists()) {
            return $this->variants->sum(function ($v) {
                return max(0, (int)($v->available_stock ?? ((int)($v->stock ?? 0) - (int)($v->reserved_stock ?? 0))));
            }) > 0;
        }
        return (int)($this->stock ?? 0) > 0;
    }
}
