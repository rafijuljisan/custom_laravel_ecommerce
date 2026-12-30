<?php

namespace App\Http\Resources\Admin;

use App\Models\Order;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Support\CourierReport;

class OrderListResource extends JsonResource
{
    public function toArray($request): array
    {
        $latest = $this->relationLoaded('latestTrackingEvent') ? $this->latestTrackingEvent : null;
        $report = CourierReport::forOrder($this->resource);

        return [
            'id'              => $this->id,
            'order_number'    => $this->order_number ?? str_pad($this->id, 6, '0', STR_PAD_LEFT),
            'customer_name'   => $this->customer_name,
            'customer_phone'  => $this->customer_phone,
            'total'           => (float) $this->total,
            'status'          => $this->status,
            'status_label'    => Order::STATUS_META[$this->status]['label'] ?? $this->status,
            'status_color'    => Order::STATUS_META[$this->status]['color'] ?? 'gray',
            'cancel_reason'   => $this->status === 'cancelled' ? $this->cancel_reason : null,
            'hold_reason'     => $this->status === 'on_hold' ? $this->hold_reason : null,
            'payment_status'  => $this->payment_status,
            'payment_method'  => $this->payment_method,
            'sales_channel'   => $this->sales_channel_label,
            'traffic_source'       => $this->traffic_source,
            'traffic_source_label' => $this->traffic_source_label,
            'utm_campaign'         => $this->utm_campaign,
            'pathao_rating'        => $this->pathao_rating,
            'badges'               => $this->list_badges,
            'one_click'       => $this->resource->getAttributes()['one_click'] ?? null,
            'courier'         => $this->courier,
            'consignment_id'  => $this->consignment_id,
            'courier_status'  => $this->courier_status,
            'latest_tracking' => $latest ? [
                'message'       => $latest->message,
                'status'        => $latest->derived_status,
                'is_rider_note' => str_starts_with(strtolower($latest->message), 'rider note'),
                'event_at'      => $latest->event_at?->toIso8601String(),
            ] : null,
            'courier_history'    => $this->courierHistory($report),
            'courier_summary'    => [
                'level' => $report['level'],
                'label' => CourierReport::badgeLabel($report),
            ],
            'is_direct_delivery' => $this->isDirectDelivery(),
            'is_flagged'      => (bool) $this->is_flagged,
            'needs_attention' => $this->needs_attention,
            'items_count'     => $this->items->count(),
            'created_at'      => $this->created_at->toIso8601String(),
        ];
    }

    /** Same numbers as the web <x-admin.courier-history-circle>. Saved data only. */
    private function courierHistory(array $report): array
    {
        $rate = $report['rate'];

        return [
            'has_data'     => $rate !== null,
            'delivered'    => (float) ($rate ?? 0),
            'cancelled'    => $rate !== null ? (float) (100 - $rate) : 0.0,
            'returned'     => 0.0,
            'lines'        => CourierReport::lines($report),
            'fraud_status' => $this->fraud_status,
        ];
    }
}
