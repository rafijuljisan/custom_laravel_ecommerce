<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MarketingCampaignAllocationVersion extends Model
{
    protected $table = 'mkt_campaign_alloc_versions';

    protected $fillable = ['marketing_campaign_id', 'effective_from', 'created_by'];

    protected $casts = ['effective_from' => 'date'];

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(MarketingCampaign::class, 'marketing_campaign_id');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(MarketingCampaignAllocation::class, 'allocation_version_id');
    }
}
