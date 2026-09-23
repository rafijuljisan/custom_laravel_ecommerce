<?php

namespace App\Models\Finance;

use App\Models\Product;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class ProductInventory extends Model
{
    use LogsActivity;

    protected $table = 'product_inventory';

    protected $fillable = ['product_id', 'qty_on_hand', 'avg_cost', 'inventory_value', 'fallback_cost'];

    protected $casts = [
        'qty_on_hand'     => 'integer',
        'avg_cost'        => 'decimal:4',
        'inventory_value' => 'decimal:2',
        'fallback_cost'   => 'decimal:2',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** Best known unit cost: weighted average, otherwise the manual fallback. */
    public function effectiveCost(): float
    {
        $avg = (float) $this->avg_cost;

        return $avg > 0 ? $avg : (float) $this->fallback_cost;
    }

    public function getActivitylogOptions(): LogOptions
    {
        // Quantities are audited through the immutable movement history.
        return LogOptions::defaults()
            ->logOnly(['fallback_cost'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('finance');
    }
}
