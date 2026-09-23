<?php

namespace App\Models\Finance;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class InvestorWithdrawal extends Model
{
    use LogsActivity;

    public const STATUS_POSTED   = 'posted';
    public const STATUS_REVERSED = 'reversed';

    protected $fillable = [
        'investor_id', 'withdrawal_date', 'amount', 'financial_account_id', 'ledger_entry_id',
        'reference', 'notes', 'status', 'created_by', 'reversed_by', 'reversed_at', 'reverse_reason',
    ];

    protected $casts = ['withdrawal_date' => 'date', 'amount' => 'decimal:2', 'reversed_at' => 'datetime'];

    public function investor(): BelongsTo
    {
        return $this->belongsTo(Investor::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(FinancialAccount::class, 'financial_account_id');
    }

    public function isPosted(): bool
    {
        return $this->status === self::STATUS_POSTED;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['amount', 'status'])->logOnlyDirty()->dontSubmitEmptyLogs()->useLogName('finance');
    }
}
