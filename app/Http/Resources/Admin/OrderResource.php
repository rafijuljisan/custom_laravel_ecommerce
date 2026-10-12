<?php

namespace App\Http\Resources\Admin;

use App\Models\Order;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray($request): array
    {
        $this->resource->loadMissing('trackingEvents');
        $latestTracking = $this->trackingEvents->last();
        // Spatie permission names, synced from config/permissions.php — identical
        // gate to Livewire's OrderShow::render() so access never drifts.
        $canViewNotes = (bool) $request->user()?->can('orders.notes');
        $canAddNotes  = $canViewNotes && (bool) $request->user()?->can('orders.edit');

        return [
            'id'             => $this->id,
            'order_number'   => $this->order_number ?? str_pad($this->id, 6, '0', STR_PAD_LEFT),
            'status'         => $this->status,
            'status_label'   => Order::STATUS_META[$this->status]['label'] ?? $this->status,
            'payment_status' => $this->payment_status,
            'payment_method' => $this->payment_method,
            'sales_channel'  => $this->sales_channel_label,
            'is_flagged'     => (bool) $this->is_flagged,
            'flag_reasons'   => $this->flag_reasons ?? [],

            'customer' => [
                'name'    => $this->customer_name,
                'email'   => $this->customer_email,
                'phone'   => $this->customer_phone,
                'address' => $this->shipping_address,
                'city'    => $this->city,
                'postal'  => $this->postal_code,
            ],

            'totals' => [
                'subtotal'      => (float) $this->subtotal,
                'shipping_cost' => (float) $this->shipping_cost,
                'total'         => (float) $this->total,
                // Same derivation the web admin uses — subtotal + shipping - total,
                // since discount isn't a stored column, only a computed display value.
                'discount'      => max(0, (float) $this->subtotal + (float) $this->shipping_cost - (float) $this->total),
            ],

            'weight_kg' => $this->weight_kg !== null ? (float) $this->weight_kg : null,

            'shipping_zone' => $this->shippingZone ? [
                'id'   => $this->shippingZone->id,
                'name' => $this->shippingZone->name,
            ] : null,

            'courier' => [
                'name'            => $this->courier,
                'consignment_id'  => $this->consignment_id,
                'tracking_number' => $this->tracking_number,
                'tracking_url'    => $this->tracking_url,
                'status'          => $this->courier_status,
                'latest_tracking' => $latestTracking ? [
                    'message'    => $latestTracking->message,
                    'status'     => $latestTracking->derived_status,
                    'event_at'   => $latestTracking->event_at?->toIso8601String(),
                    'is_rider_note' => str_starts_with(strtolower($latestTracking->message), 'rider note'),
                ] : null,
                'tracking_events' => $this->trackingEvents->sortByDesc('event_at')->values()->map(fn ($e) => [
                    'id'           => $e->id,
                    'message'      => $e->message,
                    'status'       => $e->derived_status,
                    'status_label' => $e->derived_status
                        ? (Order::STATUS_META[$e->derived_status]['label'] ?? $e->derived_status)
                        : null,
                    'is_rider_note' => str_starts_with(strtolower($e->message), 'rider note'),
                    'event_at'     => $e->event_at?->toIso8601String(),
                ]),
            ],

            'fraud' => [
                'status'     => $this->fraud_status,
                'score'      => $this->fraud_score !== null ? (float) $this->fraud_score : null,
                'checked_at' => $this->fraud_checked_at?->toIso8601String(),
                'raw'        => $this->fraud_data,
            ],

            'meta_purchase' => [
                'sent_at'      => $this->fb_purchase_sent_at?->toIso8601String(),
                'confirmed_by' => $this->purchaseConfirmedBy?->name,
            ],

            // Same-customer history by phone (excludes this order) — a quick risk signal,
            // identical to OrderShow::render()'s $history query.
            'customer_history' => $this->when($this->customer_phone, function () {
                $row = Order::where('customer_phone', $this->customer_phone)
                    ->where('id', '!=', $this->id)
                    ->selectRaw("count(*) as total, sum(status = 'cancelled') as cancelled, sum(status = 'returned') as returned, sum(status = 'delivered') as delivered")
                    ->first();

                return [
                    'total'     => (int) ($row->total ?? 0),
                    'cancelled' => (int) ($row->cancelled ?? 0),
                    'returned'  => (int) ($row->returned ?? 0),
                    'delivered' => (int) ($row->delivered ?? 0),
                ];
            }),

            'notes_permissions' => [
                'can_view' => $canViewNotes,
                'can_add'  => $canAddNotes,
            ],

            'internal_notes' => $this->when(
                $canViewNotes && $this->relationLoaded('internalNotes'),
                fn () => $this->internalNotes->map(fn ($n) => [
                    'id'         => $n->id,
                    'body'       => $n->body,
                    'user_name'  => $n->user?->name,
                    'created_at' => $n->created_at->toIso8601String(),
                ])
            ),

            'items' => OrderItemResource::collection($this->whenLoaded('items')),

            'status_history' => $this->whenLoaded('statusHistory', fn () =>
                $this->statusHistory->sortByDesc('created_at')->values()->map(fn ($h) => [
                    'status'     => $h->status,
                    'note'       => $h->note,
                    'created_at' => $h->created_at->toIso8601String(),
                ])
            ),

            'notes'       => $this->notes,
            'ship_after'  => $this->ship_after?->toIso8601String(),
            'hold_reason' => $this->hold_reason,
            'created_at'  => $this->created_at->toIso8601String(),
        ];
    }
}
