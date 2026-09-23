<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OwnershipAllocation extends Model
{
    protected $fillable = ['ownership_version_id', 'business_owner_id', 'percentage'];

    protected $casts = ['percentage' => 'decimal:2'];

    public function version(): BelongsTo
    {
        return $this->belongsTo(OwnershipVersion::class, 'ownership_version_id');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(BusinessOwner::class, 'business_owner_id');
    }
}
