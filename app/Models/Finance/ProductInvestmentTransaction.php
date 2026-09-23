<?php

namespace App\Models\Finance;

use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class ProductInvestmentTransaction extends Model
{
    use LogsActivity;

    public const STATUS_POSTED   = 'posted';
    public const STATUS_REVERSED = 'reversed';

    protected $table = 'product_investment_txns';

    protected $fillable = [
        'product_id', 'investor_id', 'type', 'withdrawal_reason', 'amount', 'transaction_date',
        'financial_account_id', 'ledger_entry_id', 'reference', 'notes', 'status',
        'created_by', 'reversed_by', 'reversed_at', 'reverse_reason',
    ];

    protected $casts = ['transaction_date' => 'date', 'amount' => 'decimal:2', 'reversed_at' => 'datetime'];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function investor(): BelongsTo
    {
        return $this->belongsTo(Investor::class);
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

    /** Signed amount toward the running capital balance: +investment, −withdrawal. */
    public function signedAmount(): float
    {
        return $this->type === 'investment' ? (float) $this->amount : -(float) $this->amount;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['type', 'amount', 'status'])->logOnlyDirty()->dontSubmitEmptyLogs()->useLogName('finance');
    }
}
