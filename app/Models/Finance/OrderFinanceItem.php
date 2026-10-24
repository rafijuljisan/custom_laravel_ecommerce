<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrderFinanceItem extends Model
{
    protected $fillable = [
        'order_finance_id', 'order_id', 'order_item_id', 'product_id', 'product_name',
        'qty', 'qty_delivered', 'qty_restocked', 'qty_damaged', 'qty_lost', 'unit_price', 'unit_cost',
    ];

    protected $casts = [
        'qty'           => 'integer',
        'qty_delivered' => 'integer',
        'qty_restocked' => 'integer',
        'qty_damaged'   => 'integer',
        'qty_lost'      => 'integer',
        'unit_price'    => 'decimal:2',
        'unit_cost'     => 'decimal:4',
    ];

    public function finance(): BelongsTo
    {
        return $this->belongsTo(OrderFinance::class, 'order_finance_id');
    }

    public function components(): HasMany
    {
        return $this->hasMany(OrderFinanceComponent::class);
    }

    /** Units that left the warehouse but are not yet delivered, restocked or written off. */
    public function pendingUnits(): int
    {
        return max(0, (int) $this->qty - (int) $this->qty_delivered - (int) $this->qty_restocked - (int) $this->qty_damaged - (int) $this->qty_lost);
    }
}
