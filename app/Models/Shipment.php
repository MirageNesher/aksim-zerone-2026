<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shipment extends Model
{
    protected $fillable = [
        'order_id',
        'driver',
        'tracking_number',
        'status',
        'cost',
        'estimated_days',
        'estimated_delivery_at',
        'shipped_at',
        'delivered_at',
        'payload',
    ];

    protected function casts(): array
    {
        return [
            'cost' => 'decimal:2',
            'estimated_days' => 'integer',
            'estimated_delivery_at' => 'datetime',
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
            'payload' => 'array',
        ];
    }

    public function getTrackNumberAttribute(): ?string
    {
        return $this->tracking_number;
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(ShipmentEvent::class)->orderBy('occurred_at');
    }
}
