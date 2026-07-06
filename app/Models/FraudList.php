<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FraudList extends Model
{
    protected $fillable = [
        'type',
        'value',
        'list_type',
        'reason',
        'created_by',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeBlacklist($query)
    {
        return $query->where('list_type', 'blacklist');
    }

    public function scopeWhitelist($query)
    {
        return $query->where('list_type', 'whitelist');
    }

    public function scopeOfType($query, string $type)
    {
        return $query->where('type', $type);
    }
}
