<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FbCapiEvent extends Model
{
    use HasFactory;

    protected $fillable = [
        'event_name',
        'event_id',
        'order_id',
        'pixel_id',
        'worker_url',
        'request_payload',
        'response_payload',
        'http_status',
        'status',
        'attempts',
        'error_message',
        'platform',
    ];

    protected $casts = [
        'request_payload'  => 'array',
        'response_payload' => 'array',
        'attempts'         => 'integer',
        'http_status'       => 'integer',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function scopeFailed($query)
    {
        return $query->where('status', 'failed');
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }
}
