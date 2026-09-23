<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseItem extends Model
{
    protected $fillable = [
        'purchase_id', 'product_id', 'product_name', 'quantity',
        'unit_cost', 'line_total', 'allocated_extra', 'landed_unit_cost',
    ];

    protected $casts = [
        'quantity'         => 'integer',
        'unit_cost'        => 'decimal:2',
        'line_total'       => 'decimal:2',
        'allocated_extra'  => 'decimal:2',
        'landed_unit_cost' => 'decimal:4',
    ];

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class);
    }
}
