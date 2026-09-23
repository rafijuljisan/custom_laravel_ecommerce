<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvestorDistributionItem extends Model
{
    protected $fillable = ['investor_distribution_id', 'investor_id', 'percentage', 'amount'];

    protected $casts = ['percentage' => 'decimal:2', 'amount' => 'decimal:2'];

    public function distribution(): BelongsTo
    {
        return $this->belongsTo(InvestorDistribution::class, 'investor_distribution_id');
    }

    public function investor(): BelongsTo
    {
        return $this->belongsTo(Investor::class);
    }

    public function isCompany(): bool
    {
        return is_null($this->investor_id);
    }
}
