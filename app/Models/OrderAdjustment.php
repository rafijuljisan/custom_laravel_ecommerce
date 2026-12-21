<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class OrderAdjustment extends Model
{
    use LogsActivity;

    public const TYPES = [
        'partial_delivery' => 'Partial delivery',
        'damage'           => 'Damaged item',
        'discount'         => 'Discount',
    ];

    public const STATUS_PENDING  = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_REVERSED = 'reversed';

    public const REFUND_NONE = 'none';
    public const REFUND_DUE  = 'due';
    public const REFUND_PAID = 'paid';

    protected $fillable = [
        'order_id', 'type', 'status', 'amount', 'note', 'old_total', 'new_total',
        'requested_by', 'reviewed_by', 'reviewed_at', 'reject_reason',
        'refund_amount', 'refund_status', 'refund_method', 'refund_reference',
        'refunded_by', 'refunded_at',
        'reversed_by', 'reversed_at', 'reverse_reason',
    ];

    protected $casts = [
        'amount'        => 'decimal:2',
        'old_total'     => 'decimal:2',
        'new_total'     => 'decimal:2',
        'refund_amount' => 'decimal:2',
        'reviewed_at'   => 'datetime',
        'refunded_at'   => 'datetime',
        'reversed_at'   => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderAdjustmentItem::class);
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function refundedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'refunded_by');
    }

    public function reversedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reversed_by');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_APPROVED);
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->type] ?? ucfirst(str_replace('_', ' ', (string) $this->type));
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['order_id', 'type', 'status', 'amount', 'refund_status', 'refund_amount'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('order');
    }
}
