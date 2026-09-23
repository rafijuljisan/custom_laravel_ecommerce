<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Model;

class ProfitRuleVersion extends Model
{
    protected $fillable = ['effective_from', 'reinvestment_pct', 'reserve_pct', 'distributable_pct', 'created_by', 'notes'];

    protected $casts = [
        'effective_from'    => 'date',
        'reinvestment_pct'  => 'decimal:2',
        'reserve_pct'       => 'decimal:2',
        'distributable_pct' => 'decimal:2',
    ];
}
