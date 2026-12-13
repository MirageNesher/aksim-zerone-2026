<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Order extends Model
{
    use SoftDeletes;

    public const STATUS_NEW = 'new';
    public const STATUS_AWAITING_PAYMENT = 'awaiting_payment';
    public const STATUS_PAID = 'paid';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_ASSEMBLING = 'assembling';
    public const STATUS_SHIPPED = 'shipped';
    public const STATUS_DELIVERED = 'delivered';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_RETURNED = 'returned';

    protected $fillable = [
        'order_number',
        'user_id',
        'promo_code_id',
        'status',
        'payment_method',
        'payment_status',
        'delivery_method',
        'delivery_status',
        'customer_name',
        'customer_phone',
        'customer_email',
        'city_id',
        'district_id',
        'city_name',
        'district_name',
        'street',
        'building',
        'apartment',
        'floor',
        'has_elevator',
        'delivery_comment',
        'subtotal',
        'discount_amount',
        'delivery_cost',
        'services_cost',
        'total',
        'promo_code_snapshot',
        'notes',
        'payment_expires_at',
        'paid_at',
        'cancelled_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'has_elevator' => 'boolean',
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'delivery_cost' => 'decimal:2',
            'services_cost' => 'decimal:2',
            'total' => 'decimal:2',
            'payment_expires_at' => 'datetime',
            'paid_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function promoCode(): BelongsTo
    {
        return $this->belongsTo(PromoCode::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->orderBy('created_at');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function latestPayment(): HasOne
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }

    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class);
    }

    public function latestShipment(): HasOne
    {
        return $this->hasOne(Shipment::class)->latestOfMany();
    }

    public function shipment(): HasOne
    {
        return $this->latestShipment();
    }

    public function getCanBeCancelledAttribute(): bool
    {
        return in_array($this->status, [
            self::STATUS_NEW,
            self::STATUS_AWAITING_PAYMENT,
            self::STATUS_PAID,
            self::STATUS_CONFIRMED,
        ], true);
    }

    public function getCanBePaidAttribute(): bool
    {
        return $this->status === self::STATUS_AWAITING_PAYMENT;
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    public function integrationLogs(): HasMany
    {
        return $this->hasMany(IntegrationLog::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }
}
