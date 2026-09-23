<?php

namespace App\Models\Finance;

use App\Models\Order;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class OrderFinance extends Model
{
    use LogsActivity;

    public const STATUS_DISPATCHED     = 'dispatched';
    public const STATUS_RETURN_PENDING = 'return_pending';
    public const STATUS_COMPLETED      = 'completed';
    public const STATUS_ERROR          = 'error';

    protected $table = 'order_finance';

    protected $fillable = [
        'order_id', 'status', 'is_legacy', 'cost_missing',
        'dispatched_at', 'settled_at', 'completed_at', 'attention_note', 'error_message',
    ];

    protected $casts = [
        'is_legacy'     => 'boolean',
        'cost_missing'  => 'boolean',
        'dispatched_at' => 'datetime',
        'settled_at'    => 'datetime',
        'completed_at'  => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderFinanceItem::class);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['status', 'attention_note'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('finance');
    }
}
