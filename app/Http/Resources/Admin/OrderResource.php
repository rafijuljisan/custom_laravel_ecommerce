<?php

namespace App\Http\Resources\Admin;

use App\Models\Order;
use App\Services\ReturnRequestService;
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

        // Cached lookup (5 min); never throws, so a Steadfast outage can't break this response.
        $returns       = app(ReturnRequestService::class);
        $returnRequest = $returns->current($this->resource);

        // Same source and checks as the Steadfast History card on the web order page.
        $sf        = is_array($this->steadfast_check_data) ? $this->steadfast_check_data : [];
        $sfChecked = $this->steadfast_checked_at !== null && $sf !== [];

        return [
            'id'             => $this->id,
            'order_number'   => $this->order_number ?? str_pad($this->id, 6, '0', STR_PAD_LEFT),
            'status'         => $this->status,
            'status_label'   => Order::STATUS_META[$this->status]['label'] ?? $this->status,
            'cancel_reason'  => $this->status === 'cancelled' ? $this->cancel_reason : null,
            'payment_status' => $this->payment_status,
            'payment_method' => $this->payment_method,
            'sales_channel'  => $this->sales_channel_label,

            // Where the order came from (ads / organic / messenger ...). Null = not tracked.
            'source' => [
                'key'                => $this->traffic_source,
                'label'              => $this->traffic_source_label,
                'campaign'           => $this->utm_campaign,
                'ad_set'             => $this->utm_term,
                'ad'                 => $this->utm_content,
                'campaign_id'        => $this->utm_id,
                'utm_source'         => $this->utm_source,
                'utm_medium'         => $this->utm_medium,
                'referrer_host'      => $this->referrer_host,
                'last_touch_source'  => $this->last_touch_source,
                'last_touch_label'   => $this->last_touch_source
                    ? \App\Services\TrafficSource::label($this->last_touch_source)
                    : null,
                'landing_url'        => $this->landing_url,
                'has_facebook_click' => (bool) ($this->fbclid || $this->fbc),
                'has_tiktok_click'   => (bool) $this->ttclid,
                'has_google_click'   => (bool) $this->gclid,
            ],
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
                'delivery_fee'     => $this->courier_delivery_fee !== null ? (float) $this->courier_delivery_fee : null,
                'cod_fee'          => $this->courier_cod_fee !== null ? (float) $this->courier_cod_fee : null,
                'collected_amount' => $this->courier_collected_amount !== null ? (float) $this->courier_collected_amount : null,
                'payout_status'    => $this->courier_payout_status,
                'payout_ref'       => $this->courier_invoice_id,
                'paid_at'          => $this->courier_paid_at?->toIso8601String(),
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

            'courier_report' => \App\Support\CourierReport::toApi(
                \App\Support\CourierReport::forOrder($this->resource)
            ),

            'is_direct_delivery' => $this->isDirectDelivery(),

            'one_click' => $request->user()?->can('orders.edit')
                ? app(\App\Services\SteadfastOneClickService::class)->toApi($this->resource)
                : null,

            'pathao' => [
                'rating'       => $this->pathao_rating,
                'checked_at'   => $this->pathao_checked_at
                    ? \Illuminate\Support\Carbon::parse($this->pathao_checked_at)->toIso8601String()
                    : null,
                'error'        => $this->pathao_check_error,
                'shop_history' => $this->resource->pathaoShopHistory(),
            ],

            // Shown in the app's IP Location card (null for manual / admin-created orders).
            'ip_address' => $this->ip_address,

            // Same rules as the web order page's Return Request card.
            'return_request' => [
                'is_steadfast' => $returns->isSteadfastParcel($this->resource),
                'can_request'  => $returnRequest === null
                    && (bool) $request->user()?->can('orders.edit')
                    && $returns->canRequest($this->resource),
                'request'      => $returnRequest ? [
                    'id'         => $returnRequest['id'] ?? null,
                    'status'     => strtolower((string) ($returnRequest['status'] ?? '')),
                    'reason'     => $returnRequest['reason'] ?? null,
                    'created_at' => $returnRequest['created_at'] ?? null,
                ] : null,
            ],

            // Same rule as OrderShow::canEditItems(): edit permission, no courier booked, editable status.
            'can_edit_items' => (bool) $request->user()?->can('orders.edit')
                && empty($this->courier)
                && in_array($this->status, \App\Http\Controllers\Api\Admin\OrderController::EDITABLE_ITEM_STATUSES, true),

            'steadfast_history' => [
                'checked'              => $sfChecked,
                'checked_at'           => $this->steadfast_checked_at?->toIso8601String(),
                'error'                => $this->steadfast_check_error,
                'delivery_ratio'       => isset($sf['delivery_ratio']) ? (float) $sf['delivery_ratio'] : null,
                'cancellation_ratio'   => isset($sf['cancellation_ratio']) ? (float) $sf['cancellation_ratio'] : null,
                'return_ratio'         => isset($sf['return_ratio']) ? (float) $sf['return_ratio'] : null,
                'total_reports'        => (int) ($sf['total_reports'] ?? 0),
                'has_doubtful_reports' => ! empty($sf['doubtful_reports']),
                'fraud_categories'     => collect(is_array($sf['fraud_categories'] ?? null) ? $sf['fraud_categories'] : [])
                    ->map(fn ($c) => is_scalar($c) ? (string) $c : json_encode($c))
                    ->values()
                    ->all(),
                'level'                => isset($sf['level']) ? (string) $sf['level'] : null,
                'score'                => isset($sf['score']) ? (string) $sf['score'] : null,
                'volume_range'         => isset($sf['volume_range']) ? (string) $sf['volume_range'] : null,
                'volume_band'          => isset($sf['volume_band']) ? (string) $sf['volume_band'] : null,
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
                    'is_mine'    => (int) $n->user_id === (int) $request->user()?->id,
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
            'hold_reason' => $this->status === 'on_hold' ? $this->hold_reason : null,
            'created_at'  => $this->created_at->toIso8601String(),
        ];
    }
}
