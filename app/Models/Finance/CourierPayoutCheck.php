<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Model;

class CourierPayoutCheck extends Model
{
    protected $fillable = [
        'payment_key', 'payment_id', 'total', 'paid_at', 'parcel_count',
        'issues', 'ignored', 'check_error', 'checked_at',
    ];

    protected $casts = [
        'total'      => 'decimal:2',
        'issues'     => 'array',
        'ignored'    => 'array',
        'checked_at' => 'datetime',
    ];

    /** "SFC-34101638" and "34101638" are the same payout. */
    public static function keyFor(string $paymentId): string
    {
        return preg_replace('/\D+/', '', $paymentId);
    }

    /** @return array<string, array> consignment_id => ignore details */
    public static function ignoredFor(string $paymentId): array
    {
        return static::where('payment_key', static::keyFor($paymentId))->first()?->ignored ?? [];
    }
}
