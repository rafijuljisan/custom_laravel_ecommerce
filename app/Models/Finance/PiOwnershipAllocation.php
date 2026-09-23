<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PiOwnershipAllocation extends Model
{
    protected $fillable = ['ownership_version_id', 'investor_id', 'percentage'];

    protected $casts = ['percentage' => 'decimal:2'];

    public function version(): BelongsTo
    {
        return $this->belongsTo(PiOwnershipVersion::class, 'ownership_version_id');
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
