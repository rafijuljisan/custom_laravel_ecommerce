<?php

namespace App\Models\Finance;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProfitSnapshot extends Model
{
    protected $fillable = [
        'financial_period_id', 'revenue', 'cogs', 'direct_expense', 'indirect_expense',
        'gross_profit', 'net_profit', 'by_product', 'created_by',
    ];

    protected $casts = [
        'revenue'          => 'decimal:2',
        'cogs'             => 'decimal:2',
        'direct_expense'   => 'decimal:2',
        'indirect_expense' => 'decimal:2',
        'gross_profit'     => 'decimal:2',
        'net_profit'       => 'decimal:2',
        'by_product'       => 'array',
    ];

    public function period(): BelongsTo
    {
        return $this->belongsTo(FinancialPeriod::class, 'financial_period_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Shape it the same way ProfitCalculator::forPeriod() does, for a uniform view. */
    public function toResultArray(): array
    {
        return [
            'revenue'          => (float) $this->revenue,
            'cogs'             => (float) $this->cogs,
            'direct_expense'   => (float) $this->direct_expense,
            'indirect_expense' => (float) $this->indirect_expense,
            'gross_profit'     => (float) $this->gross_profit,
            'net_profit'       => (float) $this->net_profit,
            'by_product'       => collect($this->by_product ?? []),
            'is_frozen'        => true,
        ];
    }
}
