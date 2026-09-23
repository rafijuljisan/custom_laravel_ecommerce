<?php

namespace App\Models\Finance;

use App\Models\Product;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MarketingCampaignAllocation extends Model
{
    protected $table = 'mkt_campaign_allocations';

    protected $fillable = ['allocation_version_id', 'product_id', 'percentage'];

    protected $casts = ['percentage' => 'decimal:2'];

    public function version(): BelongsTo
    {
        return $this->belongsTo(MarketingCampaignAllocationVersion::class, 'allocation_version_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
