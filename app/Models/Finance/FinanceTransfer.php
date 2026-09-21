<?php

namespace App\Models\Finance;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class FinanceTransfer extends Model
{
    use LogsActivity;

    public const STATUS_COMPLETED = 'completed';
    public const STATUS_REVERSED  = 'reversed';

    protected $fillable = [
        'transfer_date', 'from_account_id', 'to_account_id', 'amount', 'fee',
        'reference', 'notes', 'status', 'created_by',
        'reversed_by', 'reversed_at', 'reverse_reason',
    ];

    protected $casts = [
        'transfer_date' => 'date',
        'amount'        => 'decimal:2',
        'fee'           => 'decimal:2',
        'reversed_at'   => 'datetime',
    ];

    public function from(): BelongsTo
    {
        return $this->belongsTo(FinancialAccount::class, 'from_account_id');
    }

    public function to(): BelongsTo
    {
        return $this->belongsTo(FinancialAccount::class, 'to_account_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['transfer_date', 'from_account_id', 'to_account_id', 'amount', 'fee', 'status', 'reverse_reason'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('finance');
    }
}
