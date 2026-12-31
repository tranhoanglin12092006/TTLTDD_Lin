<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use HasFactory;

    protected $table = 'orders';

    protected $fillable = [
        'user_id',
        'store_id',
        'shipper_id',
        'order_code',
        'receiver_name',
        'phone',
        'address',
        'customer_lat',
        'customer_lng',
        'payment_method',
        'payment_status',
        'payment_expired_at',
        'order_type',
        'is_manual_pos',
        'voucher_code',
        'discount_amount',
        'shipping_fee',
        'delivery_distance_km',
        'shipper_earning',
        'total_amount',
        'points_earned',
        'points_awarded',
        'note',
        'cancel_reason',
        'status',
        'lifecycle_status',
        'ready_at',
        'delivered_at',
    ];

    protected $casts = [
        'discount_amount' => 'decimal:2',
        'shipping_fee' => 'decimal:2',
        'delivery_distance_km' => 'decimal:2',
        'shipper_earning' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'customer_lat' => 'float',
        'customer_lng' => 'float',
        'is_manual_pos' => 'boolean',
        'points_earned' => 'integer',
        'points_awarded' => 'boolean',
        'status' => 'integer',
        'payment_expired_at' => 'datetime',
        'ready_at' => 'datetime',
        'delivered_at' => 'datetime',
    ];

    /**
     * Quan hệ: Đơn hàng thuộc về 1 Người dùng (có thể null nếu là khách vãng lai).
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Quan hệ: Đơn hàng thuộc về 1 Chi nhánh pha chế.
     */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class, 'store_id');
    }

    /**
     * Quan hệ: 1 Đơn hàng có nhiều Chi tiết đơn hàng.
     */
    public function orderDetails(): HasMany
    {
        return $this->hasMany(OrderDetail::class, 'order_id');
    }

    public function shipper(): BelongsTo
    {
        return $this->belongsTo(Shipper::class, 'shipper_id');
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class, 'order_id')->orderBy('id', 'asc');
    }

    public function deliveryAssignments(): HasMany
    {
        return $this->hasMany(DeliveryAssignment::class, 'order_id');
    }

    public function deliveryFailure()
    {
        return $this->hasOne(DeliveryFailure::class, 'order_id')->latestOfMany();
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'order_id');
    }
}
