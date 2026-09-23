<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OwnershipVersion extends Model
{
    protected $fillable = ['effective_from', 'created_by', 'notes'];

    protected $casts = ['effective_from' => 'date'];

    public function allocations(): HasMany
    {
        return $this->hasMany(OwnershipAllocation::class);
    }
}
