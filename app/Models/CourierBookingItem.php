<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CourierBookingItem extends Model
{
    public const QUEUED  = 'queued';
    public const BOOKING = 'booking';
    public const BOOKED  = 'booked';
    public const FAILED  = 'failed';
    public const SKIPPED = 'skipped';

    public const ACTIVE = [self::QUEUED, self::BOOKING];

    protected $fillable = [
        'batch_id', 'order_id', 'order_number', 'user_id', 'status', 'message', 'options',
    ];

    protected $casts = [
        'options' => 'array',
    ];
}
