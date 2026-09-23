<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class ShippingZone extends Model
{
    use LogsActivity;

    protected $fillable = [
        'name',
        'slug',
        'base_charge',
        'per_kg_charge',
        'free_above',
        'is_active',
        'sort_order',
        'default_courier',
    ];

    protected $casts = [
        'base_charge'    => 'float',
        'per_kg_charge'  => 'float',
        'free_above'     => 'float',
        'is_active'      => 'boolean',
    ];

    public const COURIERS = ['steadfast', 'pathao', 'redx', 'carrybee'];

    // ---------------------------------------------------------------
    // Relationships
    // ---------------------------------------------------------------

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    // ---------------------------------------------------------------
    // Business Logic
    // ---------------------------------------------------------------

    /**
     * Calculate the shipping charge for a given subtotal and weight.
     * Returns 0 if the subtotal meets the free-shipping threshold.
     */
        /**
     * Calculate the shipping charge for a given subtotal and weight.
     * Returns 0 if the subtotal meets the free-shipping threshold, OR if
     * $forceFree is true — used when every item in the cart is individually
     * marked as free-shipping-eligible (see CartService::allItemsFreeShipping()).
     */
    public function calculateCharge(float $subtotal, float $weightKg = 0, bool $forceFree = false): float
    {
        if ($forceFree) {
            return 0.0;
        }

        if ($this->free_above !== null && $subtotal >= $this->free_above) {
            return 0.0;
        }

        return $this->base_charge + ($weightKg * $this->per_kg_charge);
    }

    // ---------------------------------------------------------------
    // Scopes
    // ---------------------------------------------------------------

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('sort_order');
    }

    /**
     * Human label for the "Suggested: X" hint on unbooked orders in this zone.
     */
    public function getDefaultCourierLabelAttribute(): ?string
    {
        return $this->default_courier ? ucfirst($this->default_courier) : null;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'base_charge', 'per_kg_charge', 'free_above', 'is_active'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('shipping_zone');
    }
}

