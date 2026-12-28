<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Coupon extends Model
{
    use LogsActivity;

    protected $fillable = [
        'name', 'code', 'code_mode', 'scope', 'type', 'value',
        'min_spend', 'starts_at', 'expires_at', 'is_active', 'card_texts',
    ];

    protected $casts = [
        'value'      => 'float',
        'min_spend'  => 'float',
        'starts_at'  => 'date',
        'expires_at' => 'date',
        'is_active'  => 'boolean',
        'card_texts' => 'array',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('coupon');
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'coupon_product');
    }

    public function cards(): HasMany
    {
        return $this->hasMany(CouponCard::class);
    }

    public function isUnique(): bool
    {
        return $this->code_mode === 'unique';
    }

    /** active | inactive | scheduled | expired. Both dates include the whole day. */
    public function status(): string
    {
        return match (true) {
            ! $this->is_active => 'inactive',
            $this->expires_at !== null && $this->expires_at->lt(today()) => 'expired',
            $this->starts_at !== null && $this->starts_at->gt(today()) => 'scheduled',
            default => 'active',
        };
    }

    public function isValid(float $subtotal): bool
    {
        return $this->status() === 'active' && $subtotal >= (float) $this->min_spend;
    }

    /** $base is the amount the discount applies to (whole cart or eligible products). */
    public function calculateDiscount(float $base): float
    {
        $discount = $this->type === 'percent' ? $base * $this->value / 100 : $this->value;

        return round(max(0, min($discount, $base)), 2);
    }
}
