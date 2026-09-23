<?php

namespace App\Models\Finance;

use App\Models\Product;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** Append-only stock history. Corrections are new movements, never edits. */
class InventoryMovement extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'product_id', 'movement_date', 'type', 'quantity', 'unit_cost', 'total_cost',
        'balance_qty', 'balance_value', 'avg_cost_after', 'cost_variance', 'cost_missing',
        'reference_type', 'reference_id', 'source_key', 'notes', 'created_by',
    ];

    protected $casts = [
        'movement_date'  => 'date',
        'quantity'       => 'integer',
        'unit_cost'      => 'decimal:4',
        'total_cost'     => 'decimal:2',
        'balance_qty'    => 'integer',
        'balance_value'  => 'decimal:2',
        'avg_cost_after' => 'decimal:4',
        'cost_variance'  => 'decimal:2',
        'cost_missing'   => 'boolean',
        'created_at'     => 'datetime',
    ];

    protected static function booted(): void
    {
        static::updating(function () {
            throw new LogicException('Stock movements are immutable. Post a new movement instead.');
        });

        static::deleting(function () {
            throw new LogicException('Stock movements cannot be deleted. Post a new movement instead.');
        });
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function getTypeLabelAttribute(): string
    {
        return config("finance.movement_types.{$this->type}", ucfirst(str_replace('_', ' ', (string) $this->type)));
    }
}
