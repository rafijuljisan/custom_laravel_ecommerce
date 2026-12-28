<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CouponCard extends Model
{
    protected $fillable = [
        'coupon_id', 'code', 'order_id', 'customer_name',
        'customer_phone', 'starts_at', 'expires_at', 'redeemed_order_id', 'redeemed_at',
    ];

    protected $casts = [
        'starts_at'   => 'date',
        'expires_at'  => 'date',
        'redeemed_at' => 'datetime',
    ];

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    /** A card is free again if the order that used it was cancelled or deleted. */
    public function isUsed(): bool
    {
        if (! $this->redeemed_order_id) {
            return false;
        }

        return Order::whereKey($this->redeemed_order_id)->where('status', '!=', 'cancelled')->exists();
    }

    public static function generateCode(string $prefix): string
    {
        // No 0/O or 1/I, so codes are easy to read and type.
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

        do {
            $code = strtoupper($prefix);

            for ($i = 0; $i < 4; $i++) {
                $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
        } while (self::where('code', $code)->exists() || Coupon::where('code', $code)->exists());

        return $code;
    }
}
