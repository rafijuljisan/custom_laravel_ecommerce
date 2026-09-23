<?php

namespace App\Models\Finance;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class ProfitDistribution extends Model
{
    use LogsActivity;

    public const STATUS_POSTED   = 'posted';
    public const STATUS_REVERSED = 'reversed';

    protected $fillable = [
        'financial_period_id', 'profit_rule_version_id', 'ownership_version_id',
        'net_profit', 'reinvestment_amount', 'reserve_amount', 'distributable_amount',
        'status', 'created_by', 'reversed_by', 'reversed_at', 'reverse_reason',
    ];

    protected $casts = [
        'net_profit'            => 'decimal:2',
        'reinvestment_amount'   => 'decimal:2',
        'reserve_amount'        => 'decimal:2',
        'distributable_amount'  => 'decimal:2',
        'reversed_at'           => 'datetime',
    ];

    public function period(): BelongsTo
    {
        return $this->belongsTo(FinancialPeriod::class, 'financial_period_id');
    }

    public function ruleVersion(): BelongsTo
    {
        return $this->belongsTo(ProfitRuleVersion::class, 'profit_rule_version_id');
    }

    public function ownershipVersion(): BelongsTo
    {
        return $this->belongsTo(OwnershipVersion::class, 'ownership_version_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ProfitDistributionItem::class);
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
        return LogOptions::defaults()
            ->logOnly(['status', 'net_profit', 'distributable_amount', 'reverse_reason'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('finance');
    }
}
