<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Product */
class ProductRowResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $range = $this->price_range;

        return [
            'id'             => $this->id,
            'name'           => $this->name,
            'slug'           => $this->slug,
            'category'       => $this->category?->name,
            'image_url'      => $this->primary_image_url,

            'base_price'     => (float) $this->base_price,
            'discount_price' => $this->discount_price ? (float) $this->discount_price : null,
            'price_range'    => $range
                ? ['min' => (float) $range['min'], 'max' => (float) $range['max']]
                : null,
            'variants_count' => $this->variants->count(),

            'track_stock'    => (bool) $this->track_stock,
            'stock_quantity' => (int) $this->stock_quantity,
            'stock_state'    => $this->stockState(),

            'is_active'      => (bool) $this->is_active,
            'is_featured'    => (bool) $this->is_featured,
            'is_flash_sale'  => (bool) $this->is_flash_sale,
            'status'         => $this->status,
            'created_at'     => $this->created_at?->format('M j, Y'),

            'edit_url'       => route('admin.products-v2.edit', $this->id),
            'view_url'       => route('product.detail', $this->slug),
        ];
    }

    private function stockState(): string
    {
        if (! $this->track_stock) {
            return 'untracked';
        }

        $qty = (int) $this->stock_quantity;

        if ($qty <= 0) {
            return 'out';
        }

        return $qty <= (int) $this->low_stock_threshold ? 'low' : 'in';
    }
}
