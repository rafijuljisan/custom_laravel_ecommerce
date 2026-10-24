<?php

namespace App\Models\Finance;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockIncident extends Model
{
    public const STATUS_POSTED   = 'posted';
    public const STATUS_REVERSED = 'reversed';

    protected $fillable = [
        'number', 'batch_token', 'type', 'incident_date', 'product_id', 'product_name',
        'quantity', 'item_qty', 'unit_cost', 'total_cost', 'cost_missing',
        'order_id', 'order_number', 'order_finance_item_id', 'courier',
        'recipient_name', 'reason', 'note', 'status',
        'claim_status', 'claim_amount', 'claim_received',
        'inventory_movement_id', 'created_by', 'reversed_by', 'reversed_at', 'reverse_reason',
    ];

    protected $casts = [
        'incident_date'  => 'date',
        'quantity'       => 'integer',
        'item_qty'       => 'integer',
        'unit_cost'      => 'decimal:4',
        'total_cost'     => 'decimal:2',
        'cost_missing'   => 'boolean',
        'claim_amount'   => 'decimal:2',
        'claim_received' => 'decimal:2',
        'reversed_at'    => 'datetime',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function isPosted(): bool
    {
        return $this->status === self::STATUS_POSTED;
    }

    public function getTypeLabelAttribute(): string
    {
        return config("finance.incident_types.{$this->type}.label", ucfirst(str_replace('_', ' ', (string) $this->type)));
    }

    public function getIsClaimableAttribute(): bool
    {
        return $this->isPosted()
            && $this->order_id !== null
            && ! empty($this->courier)
            && (bool) config("finance.incident_types.{$this->type}.claimable", false);
    }

    public function getClaimOutstandingAttribute(): float
    {
        return max(0.0, (float) $this->claim_amount - (float) $this->claim_received);
    }
}
