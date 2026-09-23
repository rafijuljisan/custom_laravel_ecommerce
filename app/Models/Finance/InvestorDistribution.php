<?php

namespace App\Models\Finance;

use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class InvestorDistribution extends Model
{
    use LogsActivity;

    public const STATUS_POSTED   = 'posted';
    public const STATUS_REVERSED = 'reversed';

    protected $fillable = [
        'product_id', 'financial_period_id', 'pi_profit_rule_id', 'ownership_version_id',
        'basis_used', 'basis_amount', 'fixed_deduction_amount', 'investor_pool_amount', 'business_remainder_amount',
        'status', 'created_by', 'reversed_by', 'reversed_at', 'reverse_reason',
    ];

    protected $casts = [
        'basis_amount'              => 'decimal:2',
        'fixed_deduction_amount'    => 'decimal:2',
        'investor_pool_amount'      => 'decimal:2',
        'business_remainder_amount' => 'decimal:2',
        'reversed_at'               => 'datetime',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(FinancialPeriod::class, 'financial_period_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvestorDistributionItem::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isPosted(): bool
    {
        return $this->status === self::STATUS_POSTED;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['status', 'investor_pool_amount'])->logOnlyDirty()->dontSubmitEmptyLogs()->useLogName('finance');
    }
}
