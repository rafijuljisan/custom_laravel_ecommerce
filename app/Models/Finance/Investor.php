<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Investor extends Model
{
    use LogsActivity;

    protected $fillable = ['name', 'phone', 'email', 'is_active', 'notes'];

    protected $casts = ['is_active' => 'boolean'];

    public function transactions(): HasMany
    {
        return $this->hasMany(ProductInvestmentTransaction::class);
    }

    public function withdrawals(): HasMany
    {
        return $this->hasMany(InvestorWithdrawal::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['name', 'is_active'])->logOnlyDirty()->dontSubmitEmptyLogs()->useLogName('finance');
    }
}
