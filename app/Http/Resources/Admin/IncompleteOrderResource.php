<?php

namespace App\Http\Resources\Admin;

use App\Livewire\Admin\Orders;
use Illuminate\Http\Resources\Json\JsonResource;

class IncompleteOrderResource extends JsonResource
{
    public function toArray($request): array
    {
        $callStatus = $this->call_status ?? 'not_called';
        $callMeta   = Orders::CALL_STATUSES[$callStatus] ?? Orders::CALL_STATUSES['not_called'];

        return [
            'id'                    => $this->id,
            'name'                  => $this->name,
            'phone'                 => $this->phone,
            'email'                 => $this->email,
            'source'                => $this->source,
            'traffic_source'        => $this->traffic_source,
            'traffic_source_label'  => \App\Services\TrafficSource::label($this->traffic_source),
            'utm_campaign'          => $this->utm_campaign,
            'total'                 => $this->total !== null ? (float) $this->total : null,
            'shipping_address'      => $this->shipping_address,
            'city'                  => $this->city,
            'postal_code'           => $this->postal_code,
            'shipping_zone_id'      => $this->shipping_zone_id ? (int) $this->shipping_zone_id : null,
            'shipping_zone_name'    => $this->shippingZone?->name,
            'subtotal'              => $this->subtotal !== null ? (float) $this->subtotal : null,
            'shipping_cost'         => $this->shipping_cost !== null ? (float) $this->shipping_cost : null,
            // Coupon discount inferred from the recorded totals (same as the web confirm modal).
            'discount'              => ($this->subtotal !== null && $this->total !== null)
                ? max(0, round((float) $this->subtotal + (float) $this->shipping_cost - (float) $this->total, 2))
                : 0,
            'items'                 => collect($this->cart_snapshot ?? [])
                ->filter(fn ($i) => is_array($i))
                ->map(fn ($i) => [
                    'product_id' => ! empty($i['product_id']) ? (int) $i['product_id'] : null,
                    'name'       => (string) ($i['name'] ?? 'Unknown product'),
                    'variant'    => isset($i['variant']) && is_scalar($i['variant']) && $i['variant'] !== '' ? (string) $i['variant'] : null,
                    'price'      => (float) ($i['price'] ?? 0),
                    'quantity'   => max(1, (int) ($i['quantity'] ?? 1)),
                ])
                ->values()
                ->all(),
            'cart_version'          => \App\Services\IncompleteCartService::version($this->resource),
            'staff_note'            => $this->staff_note,
            'staff_note_updated_at' => $this->staff_note_updated_at?->toIso8601String(),
            'failed_reason'         => $this->failed_reason,
            'attempts'              => (int) $this->attempts,
            'call_status'           => $callStatus,
            'call_status_label'     => $callMeta['label'],
            'call_status_color'     => $callMeta['color'],
            'call_status_updated_at' => $this->call_status_updated_at?->toIso8601String(),
            'last_activity_at'      => $this->last_activity_at?->toIso8601String(),
        ];
    }
}
