<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderAdjustmentItem extends Model
{
    public const STOCK_NONE    = 'none';
    public const STOCK_RESTOCK = 'restock';
    public const STOCK_DAMAGED = 'damaged';

    public const STOCK_ACTIONS = [
        self::STOCK_NONE    => 'No stock change (customer keeps it)',
        self::STOCK_RESTOCK => 'Return to sellable stock',
        self::STOCK_DAMAGED => 'Write off as damaged',
    ];

    protected $fillable = [
        'order_adjustment_id', 'order_item_id', 'product_name',
        'quantity', 'amount', 'stock_action',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'amount'   => 'decimal:2',
    ];

    public function adjustment(): BelongsTo
    {
        return $this->belongsTo(OrderAdjustment::class, 'order_adjustment_id');
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }
}
