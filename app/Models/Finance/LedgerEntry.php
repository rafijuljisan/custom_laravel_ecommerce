<?php

namespace App\Models\Finance;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;
use LogicException;

/**
 * Append-only ledger. Rows are never updated or deleted; corrections are
 * made by posting a reversal entry (see LedgerService::reverse()).
 */
class LedgerEntry extends Model
{
    public const UPDATED_AT = null;

    public const IN  = 'in';
    public const OUT = 'out';

    protected $fillable = [
        'entry_date', 'financial_period_id', 'entry_type', 'pl_class',
        'direction', 'amount', 'financial_account_id',
        'expense_category_id', 'expense_type', 'product_id',
        'reference_type', 'reference_id', 'source_key',
        'reverses_entry_id', 'description', 'meta', 'created_by',
    ];

    protected $casts = [
        'entry_date' => 'date',
        'amount'     => 'decimal:2',
        'meta'       => 'array',
        'created_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $entry) {
            $entry->uuid ??= (string) Str::uuid();
        });

        static::updating(function () {
            throw new LogicException('Ledger entries are immutable. Post a reversal instead.');
        });

        static::deleting(function () {
            throw new LogicException('Ledger entries cannot be deleted. Post a reversal instead.');
        });
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(FinancialAccount::class, 'financial_account_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class, 'expense_category_id');
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(FinancialPeriod::class, 'financial_period_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** The entry this row reverses (if it is a reversal). */
    public function reverses(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reverses_entry_id');
    }

    /** The reversal entry that cancels this row (if any). */
    public function reversedBy(): HasOne
    {
        return $this->hasOne(self::class, 'reverses_entry_id');
    }

    public function isReversal(): bool
    {
        return ! is_null($this->reverses_entry_id);
    }

    /** +amount for money in, -amount for money out. */
    public function signedAmount(): float
    {
        $amount = (float) $this->amount;

        return $this->direction === self::IN ? $amount : -$amount;
    }

    public function getEntryTypeLabelAttribute(): string
    {
        return config(
            "finance.entry_types.{$this->entry_type}.label",
            ucfirst(str_replace('_', ' ', (string) $this->entry_type))
        );
    }
}
