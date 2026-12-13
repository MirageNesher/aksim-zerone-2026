<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Address extends Model
{
    protected $fillable = [
        'user_id',
        'city_id',
        'district_id',
        'label',
        'recipient_name',
        'recipient_phone',
        'street',
        'building',
        'apartment',
        'entrance',
        'floor',
        'has_elevator',
        'postal_code',
        'comment',
        'is_default',
    ];

    protected function casts(): array
    {
        return [
            'has_elevator' => 'boolean',
            'is_default' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }
}
