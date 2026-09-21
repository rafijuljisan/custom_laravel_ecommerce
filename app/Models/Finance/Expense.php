<?php

namespace App\Models\Finance;

use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Expense extends Model
{
    use LogsActivity;

    public const STATUS_PENDING   = 'pending';
    public const STATUS_PAID      = 'paid';
    public const STATUS_REJECTED  = 'rejected';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_VOIDED    = 'voided';

    protected $fillable = [
        'expense_date', 'amount', 'expense_category_id', 'expense_type',
        'financial_account_id', 'product_id', 'vendor_id', 'reference_no', 'description',
        'attachment_path', 'attachment_name', 'status',
        'recurring_expense_id', 'recurring_due_date', 'ledger_entry_id',
        'created_by', 'decided_by', 'decided_at', 'decision_note',
        'voided_by', 'voided_at', 'void_reason',
    ];

    protected $casts = [
        'expense_date'       => 'date',
        'amount'             => 'decimal:2',
        'recurring_due_date' => 'date',
        'decided_at'         => 'datetime',
        'voided_at'          => 'datetime',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class, 'expense_category_id');
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(FinancialAccount::class, 'financial_account_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function recurring(): BelongsTo
    {
        return $this->belongsTo(RecurringExpense::class, 'recurring_expense_id');
    }

    public function ledgerEntry(): BelongsTo
    {
        return $this->belongsTo(LedgerEntry::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function isPending(): bool { return $this->status === self::STATUS_PENDING; }
    public function isPaid(): bool    { return $this->status === self::STATUS_PAID; }

    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function getStatusLabelAttribute(): string
    {
        return config("finance.expense_statuses.{$this->status}", ucfirst((string) $this->status));
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['status', 'amount', 'expense_date', 'expense_category_id', 'financial_account_id', 'decision_note', 'void_reason'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('finance');
    }
}
