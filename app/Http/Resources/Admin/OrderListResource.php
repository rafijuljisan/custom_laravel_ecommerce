<?php

namespace App\Http\Resources\Admin;

use App\Models\Order;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderListResource extends JsonResource
{
    public function toArray($request): array
    {
        $latest = $this->relationLoaded('latestTrackingEvent') ? $this->latestTrackingEvent : null;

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
            'payment_status'  => $this->payment_status,
            'payment_method'  => $this->payment_method,
            'sales_channel'   => $this->sales_channel_label,
            'traffic_source'       => $this->traffic_source,
            'traffic_source_label' => $this->traffic_source_label,
            'utm_campaign'         => $this->utm_campaign,
            'pathao_rating'        => $this->pathao_rating,
            'badges'               => $this->list_badges,
            'courier'         => $this->courier,
            'consignment_id'  => $this->consignment_id,
            'courier_status'  => $this->courier_status,
            'latest_tracking' => $latest ? [
                'message'       => $latest->message,
                'status'        => $latest->derived_status,
                'is_rider_note' => str_starts_with(strtolower($latest->message), 'rider note'),
                'event_at'      => $latest->event_at?->toIso8601String(),
            ] : null,
            'courier_history'    => $this->courierHistory(),
            'is_direct_delivery' => $this->isDirectDelivery(),
            'is_flagged'      => (bool) $this->is_flagged,
            'needs_attention' => $this->needs_attention,
            'items_count'     => $this->items->count(),
            'created_at'      => $this->created_at->toIso8601String(),
        ];
    }

    /** Same rules as the web <x-admin.courier-history-circle>. Saved data only. */
    private function courierHistory(): array
    {
        $raw     = is_array($this->fraud_data) ? $this->fraud_data : [];
        $success = 0;
        $cancel  = 0;
        $lines   = [];

        foreach (['steadfast', 'pathao', 'redx', 'paperfly', 'carrybee'] as $key) {
            $row = $raw[$key] ?? null;

            if (! is_array($row) || isset($row['error'])) {
                continue;
            }

            $s = (int) ($row['success'] ?? 0);
            $c = (int) ($row['cancel'] ?? 0);

            $success += $s;
            $cancel  += $c;
            $lines[]  = ucfirst($key) . ": ✓{$s} ✗{$c}";
        }

        $delivered = 0.0;
        $cancelled = 0.0;
        $returned  = 0.0;
        $hasData   = false;

        if (($success + $cancel) > 0) {
            $delivered = $success / ($success + $cancel) * 100;
            $cancelled = $cancel / ($success + $cancel) * 100;
            $hasData   = true;
        } else {
            $sf = is_array($this->steadfast_check_data) ? $this->steadfast_check_data : [];

            if ($this->steadfast_checked_at && $sf !== [] && ($sf['has_history'] ?? true) !== false) {
                $delivered = (float) ($sf['delivery_ratio'] ?? 0);
                $cancelled = (float) ($sf['cancellation_ratio'] ?? 0);
                $returned  = (float) ($sf['return_ratio'] ?? 0);
                $hasData   = true;
                $lines[]   = 'Steadfast history';
            }
        }

        $delivered = max(0, min(100, $delivered));
        $cancelled = max(0, min(100 - $delivered, $cancelled));
        $returned  = max(0, min(100 - $delivered - $cancelled, $returned));

        return [
            'has_data'     => $hasData,
            'delivered'    => round($delivered, 1),
            'cancelled'    => round($cancelled, 1),
            'returned'     => round($returned, 1),
            'lines'        => $lines,
            'fraud_status' => $this->fraud_status,
        ];
    }
}
