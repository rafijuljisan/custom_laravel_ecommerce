<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderFinanceComponent extends Model
{
    protected $fillable = ['order_finance_item_id', 'stock_product_id', 'qty_per_unit', 'unit_cost'];

    protected $casts = [
        'qty_per_unit' => 'integer',
        'unit_cost'    => 'decimal:4',
    ];

    public function item(): BelongsTo
    {
        return $this->belongsTo(OrderFinanceItem::class, 'order_finance_item_id');
    }
}
