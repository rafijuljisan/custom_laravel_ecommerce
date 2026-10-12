<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourierTrackingEvent extends Model
{
    protected $fillable = [
        'order_id', 'courier', 'message', 'message_hash', 'event_at', 'derived_status',
    ];

    protected $casts = [
        'event_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
