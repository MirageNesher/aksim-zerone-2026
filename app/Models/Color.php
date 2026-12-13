<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Color extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'hex_code',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    public function getHexAttribute(): ?string
    {
        return $this->hex_code;
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }
}
