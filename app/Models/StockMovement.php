<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    public const TYPE_INCOMING = 'incoming';
    public const TYPE_OUTGOING = 'outgoing';
    public const TYPE_RESERVE = 'reserve';
    public const TYPE_RELEASE = 'release';
    public const TYPE_WRITE_OFF = 'write_off';
    public const TYPE_TRANSFER = 'transfer';
    public const TYPE_INVENTORY = 'inventory_adjustment';
    public const TYPE_RETURN = 'return';

    protected $fillable = [
        'warehouse_id',
        'target_warehouse_id',
        'product_id',
        'product_variant_id',
        'order_id',
        'user_id',
        'type',
        'quantity',
        'balance_after',
        'reason',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'balance_after' => 'integer',
        ];
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function targetWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'target_warehouse_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
