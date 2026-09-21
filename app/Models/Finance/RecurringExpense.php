<?php

namespace App\Models\Finance;

use App\Models\Product;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use InvalidArgumentException;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class RecurringExpense extends Model
{
    use LogsActivity;

    protected $fillable = [
        'name', 'vendor_id', 'expense_category_id', 'expense_type', 'product_id',
        'financial_account_id', 'amount', 'frequency', 'start_date', 'end_date',
        'occurrences_generated', 'next_due_date', 'is_active', 'description',
        'last_generated_at', 'created_by',
    ];

    protected $casts = [
        'amount'                => 'decimal:2',
        'start_date'            => 'date',
        'end_date'              => 'date',
        'next_due_date'         => 'date',
        'occurrences_generated' => 'integer',
        'is_active'             => 'boolean',
        'last_generated_at'     => 'datetime',
    ];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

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

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function getFrequencyLabelAttribute(): string
    {
        return config("finance.recurring_frequencies.{$this->frequency}", ucfirst((string) $this->frequency));
    }

    /**
     * Due date of the Nth occurrence (0 = the start date). Calculated from the
     * start date every time, so a 31st never drifts to the 28th permanently.
     */
    public function occurrenceDate(int $index): Carbon
    {
        $start = Carbon::parse($this->start_date)->startOfDay();

        return match ($this->frequency) {
            'weekly'    => $start->addWeeks($index),
            'monthly'   => $start->addMonthsNoOverflow($index),
            'quarterly' => $start->addMonthsNoOverflow($index * 3),
            'yearly'    => $start->addYearsNoOverflow($index),
            default     => throw new InvalidArgumentException("Unsupported frequency [{$this->frequency}]."),
        };
    }

    /** Next date to generate, or null when the template has run out. */
    public function computeNextDueDate(): ?Carbon
    {
        $next = $this->occurrenceDate((int) $this->occurrences_generated);

        if ($this->end_date && $next->gt(Carbon::parse($this->end_date))) {
            return null;
        }

        return $next;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'amount', 'frequency', 'start_date', 'end_date', 'is_active', 'financial_account_id', 'expense_category_id'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('finance');
    }
}
