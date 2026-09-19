<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class Order extends Model
{
    use LogsActivity;

    protected $fillable = [
        'user_id', 'order_number', 'customer_name', 'customer_email',
        'customer_phone', 'shipping_address', 'city', 'postal_code',
        'subtotal', 'shipping_cost', 'total', 'status',
        'payment_status', 'payment_method', 'notes',
        'shipping_zone_id', 'weight_kg', 'tracking_number', 'tracking_url',
        'fraud_status', 'fraud_score', 'fraud_data', 'fraud_checked_at',
        'courier', 'consignment_id', 'courier_status', 'fb_event_id',
        'ip_address', 'user_agent', 'is_flagged', 'flag_reasons',
        'fb_purchase_sent_at', 'purchase_confirmed_by',
        'fbc', 'fbp', 'landing_url',
    ];

    protected $casts = [
        'subtotal'      => 'decimal:2',
        'shipping_cost' => 'decimal:2',
        'total'         => 'decimal:2',
        'fraud_data'       => 'array',
        'fraud_checked_at' => 'datetime',
        'is_flagged'    => 'boolean',
        'flag_reasons'  => 'array',
        'fb_purchase_sent_at' => 'datetime',
    ];

    // Auto-generate order number
    protected static function booted(): void
    {
        static::creating(function ($order) {
            $order->order_number = 'ORD-' . strtoupper(uniqid());
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['status', 'payment_status', 'total', 'tracking_number', 'courier', 'courier_status', 'fraud_status'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('order');
    }
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->orderBy('created_at');
    }
    public function shippingZone(): BelongsTo
    {
        return $this->belongsTo(ShippingZone::class);
    }

    public function purchaseConfirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'purchase_confirmed_by');
    }

    /**
     * Parcel weight in grams for courier booking: sum of (product weight × quantity).
     * Falls back to the order's stored weight_kg when no item has a weight set,
     * so products without a weight behave exactly as before.
     * Clamped to Carrybee's allowed range (1–25,000 g).
     */
    public function calculateParcelWeightGrams(): int
    {
        $this->loadMissing('items.product');

        $grams = $this->items->sum(
            fn ($item) => (int) ($item->product?->weight_grams ?? 0) * (int) $item->quantity
        );

        if ($grams <= 0) {
            $grams = (int) round(((float) ($this->weight_kg ?: 1.0)) * 1000);
        }

        return max(1, min(25000, (int) $grams));
    }

    public function scopeFlagged($query)
    {
        return $query->where('is_flagged', true);
    }

    public function getStatusColorAttribute(): string
    {
        return match($this->status) {
            'pending'    => 'yellow',
            'processing' => 'blue',
            'shipped'    => 'purple',
            'delivered'  => 'green',
            'cancelled'  => 'red',
            default      => 'gray',
        };
    }

    public function getPaymentColorAttribute(): string
    {
        return match($this->payment_status) {
            'paid'     => 'green',
            'unpaid'   => 'red',
            'refunded' => 'yellow',
            default    => 'gray',
        };
    }
}
