<?php

namespace App\Models\Finance;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class FinancialPeriod extends Model
{
    use LogsActivity;

    public const STATUS_OPEN   = 'open';
    public const STATUS_CLOSED = 'closed';

    protected $fillable = [
        'name', 'starts_on', 'ends_on', 'status',
        'closed_at', 'closed_by', 'notes',
    ];

    protected $casts = [
        'starts_on' => 'date',
        'ends_on'   => 'date',
        'closed_at' => 'datetime',
    ];

    public function closedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(LedgerEntry::class);
    }

    public function isOpen(): bool
    {
        return $this->status === self::STATUS_OPEN;
    }

    public function isClosed(): bool
    {
        return $this->status === self::STATUS_CLOSED;
    }

    public function scopeOpen($query)
    {
        return $query->where('status', self::STATUS_OPEN);
    }

    public function scopeClosed($query)
    {
        return $query->where('status', self::STATUS_CLOSED);
    }

    /** Period whose date range contains the given date. */
    public function scopeContaining($query, $date)
    {
        $d = Carbon::parse($date)->toDateString();

        return $query->where('starts_on', '<=', $d)->where('ends_on', '>=', $d);
    }

    /** Periods that overlap the given range. */
    public function scopeOverlapping($query, $start, $end, ?int $ignoreId = null)
    {
        return $query
            ->where('starts_on', '<=', Carbon::parse($end)->toDateString())
            ->where('ends_on', '>=', Carbon::parse($start)->toDateString())
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId));
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'starts_on', 'ends_on', 'status', 'closed_at', 'closed_by', 'notes'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('finance');
    }
}
