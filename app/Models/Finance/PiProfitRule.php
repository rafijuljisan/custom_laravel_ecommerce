<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Model;

class PiProfitRule extends Model
{
    protected $fillable = [
        'product_id', 'effective_from', 'basis', 'loss_sharing', 'model',
        'fixed_deduction_pct', 'capital_return_mode', 'notes', 'created_by',
    ];

    protected $casts = [
        'effective_from'       => 'date',
        'loss_sharing'         => 'boolean',
        'fixed_deduction_pct'  => 'decimal:2',
    ];
}
