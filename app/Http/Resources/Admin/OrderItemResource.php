<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Resources\Json\JsonResource;

class OrderItemResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id'           => $this->id,
            'product_id'   => $this->product_id,
            'product_name' => $this->product_name,
            'variant_name' => $this->variant_name,
            'quantity'     => $this->quantity,
            'unit_price'   => (float) $this->unit_price,
            'subtotal'     => (float) $this->subtotal,
            'weight_grams' => $this->product?->weight_grams,
            'image_url'    => $this->product?->primary_image_url,
        ];
    }
}