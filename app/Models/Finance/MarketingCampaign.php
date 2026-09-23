<?php

namespace App\Models\Finance;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class MarketingCampaign extends Model
{
    use LogsActivity;

    protected $fillable = [
        'marketing_platform_id', 'name', 'expense_category_id', 'starts_on', 'ends_on',
        'is_active', 'notes', 'created_by',
    ];

    protected $casts = [
        'starts_on' => 'date',
        'ends_on'   => 'date',
        'is_active' => 'boolean',
    ];

    public function platform(): BelongsTo
    {
        return $this->belongsTo(MarketingPlatform::class, 'marketing_platform_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class, 'expense_category_id');
    }

    public function allocationVersions(): HasMany
    {
        return $this->hasMany(MarketingCampaignAllocationVersion::class)->orderByDesc('effective_from');
    }

    public function spends(): HasMany
    {
        return $this->hasMany(MarketingSpend::class);
    }

    /** The allocation in effect on a given date, or null if none has started yet. */
    public function allocationFor($date): ?MarketingCampaignAllocationVersion
    {
        return $this->allocationVersions()
            ->with('allocations')
            ->where('effective_from', '<=', Carbon::parse($date)->toDateString())
            ->first();
    }

    public function latestAllocation(): ?MarketingCampaignAllocationVersion
    {
        return $this->allocationVersions()->with('allocations')->first();
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'is_active', 'expense_category_id'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('finance');
    }
}
