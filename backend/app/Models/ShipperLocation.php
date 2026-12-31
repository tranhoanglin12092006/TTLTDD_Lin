<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShipperLocation extends Model
{
    public $timestamps = false;

    protected $fillable = ['shipper_id', 'latitude', 'longitude', 'recorded_at'];

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
        'recorded_at' => 'datetime',
    ];

    public function shipper(): BelongsTo
    {
        return $this->belongsTo(Shipper::class, 'shipper_id');
    }
}
