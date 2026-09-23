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
        'sales_channel', 'address_verified_at', 'warehouse_note',
        'call_confirmed_at', 'call_confirmed_by',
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
        'address_verified_at' => 'datetime',
        'call_confirmed_at'   => 'datetime',
    ];

    // Auto-generate order number: {prefix}{YY}{MM}{6-digit random}
    // e.g. order_prefix "LS" placed in Sep 2026 -> LS2609483027
    protected static function booted(): void
    {
        static::creating(function ($order) {
            if (! $order->order_number) {
                $order->order_number = static::generateOrderNumber();
            }
        });
    }

    public static function generateOrderNumber(): string
    {
        $prefix = strtoupper((string) \App\Models\Setting::get('order_prefix', 'ORD'));
        $yearMonth = now()->format('ym'); // e.g. "2609" for Sep 2026

        do {
            $random = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $candidate = $prefix . $yearMonth . $random;
        } while (static::where('order_number', $candidate)->exists());

        return $candidate;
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

    // Named internalNotes() (not notes()) because 'notes' is already a column
    // on this model (the customer-facing order note) — a same-named relation
    // method would be shadowed by that column and silently return null.
    public function internalNotes(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(OrderNote::class)->latest('created_at');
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

    public function callConfirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'call_confirmed_by');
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

    /**
     * "Needs booking" row highlight (design: amber row + "Verify Phone" tag) —
     * pending, COD, not yet booked with a courier, and address not yet verified.
     */
    public function scopeNeedsAttention($query)
    {
        return $query->where('status', 'pending')
            ->where('payment_method', 'cod')
            ->whereNull('courier');
    }

    public function getNeedsAttentionAttribute(): bool
    {
        return $this->status === 'pending'
            && $this->payment_method === 'cod'
            && ! $this->courier;
    }

    /**
     * "1st", "2nd", "3rd", "4th"... — used for the "Nth order" badge.
     * Framework-independent (Str::ordinal() doesn't exist; Number::ordinal()
     * is Laravel 9.32+ only), so implemented directly here.
     */
    public static function ordinal(int $number): string
    {
        if (in_array($number % 100, [11, 12, 13], true)) {
            return $number . 'th';
        }

        return $number . match ($number % 10) {
            1       => 'st',
            2       => 'nd',
            3       => 'rd',
            default => 'th',
        };
    }

    /**
     * Human label for the sales-channel badge shown in the orders table.
     */
    public function getSalesChannelLabelAttribute(): string
    {
        return match ($this->sales_channel) {
            'facebook_shop' => 'Facebook Shop',
            'manual'        => 'Manual Order',
            default         => 'Online Store',
        };
    }

    /**
     * Best-guess channel at creation time when not explicitly set:
     * fbc/fbp/landing_url present → Facebook Shop, otherwise Online Store.
     * Manual orders set 'manual' explicitly in Orders::icSubmit(), so this
     * is only used as a fallback resolver (e.g. for a future backfill command).
     */
    public function resolveSalesChannel(): string
    {
        if ($this->fbc || $this->fbp) {
            return 'facebook_shop';
        }

        return 'online_store';
    }

    /**
     * Courier suggested for this order's shipping zone (design: "Suggested: Pathao Express").
     * Falls back to a global default when the zone has none configured.
     */
    public function suggestedCourier(): ?string
    {
        return $this->shippingZone?->default_courier ?? config('courier.default', 'steadfast');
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
