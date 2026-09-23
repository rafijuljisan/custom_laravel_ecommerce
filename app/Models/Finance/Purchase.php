<?php

namespace App\Models\Finance;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Purchase extends Model
{
    use LogsActivity;

    public const STATUS_RECEIVED = 'received';
    public const STATUS_VOIDED   = 'voided';

    protected $fillable = [
        'idempotency_key', 'vendor_id', 'purchase_date', 'reference_no',
        'subtotal', 'extra_cost', 'total', 'paid_amount', 'payment_status', 'status',
        'notes', 'created_by', 'voided_by', 'voided_at', 'void_reason',
    ];

    protected $casts = [
        'purchase_date' => 'date',
        'subtotal'      => 'decimal:2',
        'extra_cost'    => 'decimal:2',
        'total'         => 'decimal:2',
        'paid_amount'   => 'decimal:2',
        'voided_at'     => 'datetime',
    ];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(PurchasePayment::class)->orderBy('payment_date')->orderBy('id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isReceived(): bool
    {
        return $this->status === self::STATUS_RECEIVED;
    }

    /** Human-friendly number, e.g. PUR-00012. */
    public function getNumberAttribute(): string
    {
        return 'PUR-' . str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }

    public function getBalanceDueAttribute(): float
    {
        if (! $this->isReceived()) {
            return 0.0;
        }

        return max(0.0, round((float) $this->total - (float) $this->paid_amount, 2));
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['status', 'total', 'paid_amount', 'payment_status', 'vendor_id', 'void_reason'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('finance');
    }
}
