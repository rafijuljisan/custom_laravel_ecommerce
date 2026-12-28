<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class SmsLog extends Model
{
    public const TYPE_MANUAL        = 'manual';
    public const TYPE_TEST          = 'test';
    public const TYPE_ORDER_STATUS  = 'order_status';
    public const TYPE_ORDER_SHIPPED = 'order_shipped';
    public const TYPE_OTP           = 'otp';

    /** A status may only move to a higher rank, so late events never downgrade it. */
    public const RANK = [
        'queued' => 0, 'pending' => 1, 'processed' => 2, 'sent' => 3, 'failed' => 4, 'delivered' => 4,
    ];

    protected $fillable = [
        'phone', 'message', 'type', 'status', 'gateway_id', 'error', 'order_id', 'user_id', 'resent_at',
    ];

    protected $casts = ['resent_at' => 'datetime'];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function advanceTo(string $state, ?string $error = null): void
    {
        $state = strtolower($state);

        if (! isset(self::RANK[$state]) || self::RANK[$state] <= (self::RANK[$this->status] ?? 0)) {
            return;
        }

        $this->update([
            'status' => $state,
            'error'  => $state === 'failed' ? Str::limit($error ?: 'The phone could not send it.', 250) : null,
        ]);
    }

    public function canResend(): bool
    {
        return $this->status === 'failed' && $this->type !== self::TYPE_OTP && ! $this->resent_at;
    }
}
