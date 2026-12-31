<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CodSettlement extends Model
{
    protected $fillable = [
        'shipper_id', 'store_id', 'settlement_date', 'total_cod_collected',
        'total_settled', 'balance_due', 'status', 'confirmed_by', 'confirmed_at', 'note',
    ];

    protected $casts = [
        'settlement_date' => 'date',
        'total_cod_collected' => 'decimal:2',
        'total_settled' => 'decimal:2',
        'balance_due' => 'decimal:2',
        'confirmed_at' => 'datetime',
    ];

    public function shipper(): BelongsTo
    {
        return $this->belongsTo(Shipper::class, 'shipper_id');
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class, 'store_id');
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }
}
