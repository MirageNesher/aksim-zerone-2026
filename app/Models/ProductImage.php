<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductImage extends Model
{
    protected $fillable = [
        'product_id',
        'product_variant_id',
        'path',
        'thumbnail_path',
        'alt',
        'is_main',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_main' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function getUrlAttribute(): string
    {
        $path = (string) ($this->path ?? '');
        if ($path === '') {
            return 'https://images.unsplash.com/photo-1555041469-a586c61ea9bc?w=800&q=80';
        }
        return str_starts_with($path, 'http') ? $path : asset('storage/' . ltrim($path, '/'));
    }

    public function __toString(): string
    {
        return $this->url;
    }
}
