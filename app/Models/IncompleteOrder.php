<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IncompleteOrder extends Model
{
    protected $fillable = [
        'phone', 'name', 'email', 'shipping_address', 'city', 'postal_code',
        'shipping_zone_id', 'cart_snapshot', 'subtotal', 'shipping_cost', 'total',
        'source', 'landing_slug', 'status', 'attempts', 'failed_reason',
        'ip_address', 'user_agent', 'fbc', 'fbp', 'ttclid', 'ttp', 'landing_url', 'last_activity_at',
        'call_status', 'call_status_updated_at', 'call_status_updated_by',
        'traffic_source', 'utm_source', 'utm_medium', 'utm_campaign', 'utm_term',
        'utm_content', 'utm_id', 'fbclid', 'gclid', 'referrer_host',
        'last_touch_source', 'last_touch',
    ];

    protected $casts = [
        'cart_snapshot'    => 'array',
        'subtotal'         => 'decimal:2',
        'shipping_cost'    => 'decimal:2',
        'total'            => 'decimal:2',
        'last_activity_at'       => 'datetime',
        'call_status_updated_at' => 'datetime',
        'last_touch'             => 'array',
    ];

    public function shippingZone(): BelongsTo
    {
        return $this->belongsTo(ShippingZone::class);
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeNotRecovered($query)
    {
        return $query->where('status', '!=', 'recovered');
    }
}
