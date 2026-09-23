<?php

namespace App\Models\Finance;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class CourierSettlement extends Model
{
    use LogsActivity;

    public const STATUS_POSTED   = 'posted';
    public const STATUS_REVERSED = 'reversed';

    protected $fillable = [
        'idempotency_key', 'courier', 'settlement_date', 'statement_ref', 'financial_account_id',
        'total_collected', 'other_charge', 'total_charges', 'net_payout', 'parcel_count',
        'status', 'notes', 'created_by', 'reversed_by', 'reversed_at', 'reverse_reason',
    ];

    protected $casts = [
        'settlement_date' => 'date',
        'total_collected' => 'decimal:2',
        'other_charge'    => 'decimal:2',
        'total_charges'   => 'decimal:2',
        'net_payout'      => 'decimal:2',
        'parcel_count'    => 'integer',
        'reversed_at'     => 'datetime',
    ];

    public function lines(): HasMany
    {
        return $this->hasMany(CourierSettlementLine::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(FinancialAccount::class, 'financial_account_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isPosted(): bool
    {
        return $this->status === self::STATUS_POSTED;
    }

    public function getNumberAttribute(): string
    {
        return 'SET-' . str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }

    public function getCourierLabelAttribute(): string
    {
        return config("finance.couriers.{$this->courier}", ucfirst((string) $this->courier));
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['status', 'net_payout', 'reverse_reason'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('finance');
    }
}
