<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Shipper extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id', 'store_id', 'cccd', 'avatar', 'vehicle_type', 'license_plate',
        'work_status', 'hired_at', 'base_commission', 'rating_avg', 'total_deliveries',
        'consecutive_rejects', 'current_lat', 'current_lng', 'last_location_at',
    ];

    protected $casts = [
        'hired_at' => 'date',
        'base_commission' => 'decimal:2',
        'rating_avg' => 'decimal:2',
        'total_deliveries' => 'integer',
        'consecutive_rejects' => 'integer',
        'current_lat' => 'float',
        'current_lng' => 'float',
        'last_location_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class, 'store_id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(DeliveryAssignment::class, 'shipper_id');
    }

    public function locations(): HasMany
    {
        return $this->hasMany(ShipperLocation::class, 'shipper_id');
    }

    public function earnings(): HasMany
    {
        return $this->hasMany(ShipperEarning::class, 'shipper_id');
    }

    public function codSettlements(): HasMany
    {
        return $this->hasMany(CodSettlement::class, 'shipper_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'shipper_id');
    }
}
