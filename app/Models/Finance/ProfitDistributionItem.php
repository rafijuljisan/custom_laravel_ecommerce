<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProfitDistributionItem extends Model
{
    protected $fillable = ['profit_distribution_id', 'business_owner_id', 'percentage', 'amount'];

    protected $casts = ['percentage' => 'decimal:2', 'amount' => 'decimal:2'];

    public function distribution(): BelongsTo
    {
        return $this->belongsTo(ProfitDistribution::class, 'profit_distribution_id');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(BusinessOwner::class, 'business_owner_id');
    }
}
