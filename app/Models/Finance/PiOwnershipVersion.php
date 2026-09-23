<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PiOwnershipVersion extends Model
{
    protected $fillable = ['product_id', 'effective_from', 'source', 'created_by', 'notes'];

    protected $casts = ['effective_from' => 'date'];

    public function allocations(): HasMany
    {
        return $this->hasMany(PiOwnershipAllocation::class, 'ownership_version_id');
    }
}
