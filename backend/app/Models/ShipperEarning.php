<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShipperEarning extends Model
{
    protected $fillable = [
        'shipper_id', 'order_id', 'base_fee', 'distance_bonus',
        'peak_bonus', 'total_earning', 'status',
    ];

    protected $casts = [
        'base_fee' => 'decimal:2',
        'distance_bonus' => 'decimal:2',
        'peak_bonus' => 'decimal:2',
        'total_earning' => 'decimal:2',
    ];

    public function shipper(): BelongsTo
    {
        return $this->belongsTo(Shipper::class, 'shipper_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }
}
