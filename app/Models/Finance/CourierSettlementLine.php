<?php

namespace App\Models\Finance;

use App\Models\Order;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourierSettlementLine extends Model
{
    protected $fillable = [
        'courier_settlement_id', 'order_id', 'order_number', 'outcome',
        'collected_amount', 'delivery_charge', 'cod_fee', 'return_charge',
        'delivered_items', 'status',
    ];

    protected $casts = [
        'collected_amount' => 'decimal:2',
        'delivery_charge'  => 'decimal:2',
        'cod_fee'          => 'decimal:2',
        'return_charge'    => 'decimal:2',
        'delivered_items'  => 'array',
    ];

    public function settlement(): BelongsTo
    {
        return $this->belongsTo(CourierSettlement::class, 'courier_settlement_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function getChargesAttribute(): float
    {
        return round((float) $this->delivery_charge + (float) $this->cod_fee + (float) $this->return_charge, 2);
    }

    public function getNetAttribute(): float
    {
        return round((float) $this->collected_amount - $this->charges, 2);
    }
}
