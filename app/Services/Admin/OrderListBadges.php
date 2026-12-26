<?php

namespace App\Services\Admin;

use App\Livewire\Admin\Orders;
use App\Models\Finance\CourierSettlementLine;
use App\Models\Finance\FinanceSetting;
use App\Models\Finance\OrderFinance;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Services\DuplicateOrderFinder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** Row badges for one page of orders, using batched queries (same rules as the web list). */
class OrderListBadges
{
    public function attach(Collection $orders): void
    {
        if ($orders->isEmpty()) {
            return;
        }

        $ids    = $orders->pluck('id')->all();
        $phones = $orders->pluck('customer_phone')->filter()->unique()->values();

        $customerCounts = Order::whereIn('customer_phone', $phones)
            ->selectRaw('customer_phone, count(*) as total')
            ->groupBy('customer_phone')
            ->pluck('total', 'customer_phone');

        $duplicates = app(DuplicateOrderFinder::class)->countsFor($orders);
        $lines      = CourierSettlementLine::whereIn('order_id', $ids)->get()->groupBy('order_id');
        $finance    = OrderFinance::with('items')->whereIn('order_id', $ids)->get()->keyBy('order_id');

        $since = OrderStatusHistory::whereIn('order_id', $ids)
            ->selectRaw('order_id, status, MAX(created_at) as since')
            ->groupBy('order_id', 'status')
            ->get()
            ->groupBy('order_id');

        $start   = FinanceSetting::get('orders_start_date');
        $startAt = $start ? Carbon::parse($start)->startOfDay() : null;

        foreach ($orders as $order) {
            $rows   = $lines->get($order->id, collect());
            $posted = $rows->firstWhere('status', 'posted');

            $order->setAttribute('list_badges', [
                'confirmed_by'    => $order->confirmed_at ? ($order->confirmedBy?->name ?? 'Unknown') : null,
                'duplicates'      => $duplicates[$order->id] ?? 0,
                'customer_orders' => (int) ($customerCounts[$order->customer_phone] ?? 1),
                'age'             => $this->age($order, $since->get($order->id)),
                'settlement'      => $this->settlement($order, $rows, $posted, $startAt),
                'profit'          => $this->profit($order, $posted, $finance->get($order->id)),
            ]);
        }
    }

    private function age(Order $order, ?Collection $history): ?array
    {
        $rule = collect(Orders::STUCK_RULES)->first(fn ($r) => in_array($order->status, $r['statuses'], true));

        if (! $rule) {
            return null;
        }

        $row   = $history?->firstWhere('status', $order->status);
        $from  = $row ? Carbon::parse($row->since) : $order->created_at;
        $hours = max(0, (int) floor($from->diffInHours(now())));

        return [
            'label' => $hours < 1 ? '<1h' : ($hours < 48 ? "{$hours}h" : intdiv($hours, 24) . 'd'),
            'stuck' => $hours >= $rule['hours'],
        ];
    }

    private function settlement(Order $order, Collection $rows, $posted, ?Carbon $startAt): ?string
    {
        if ($posted) {
            return 'SET-' . str_pad((string) $posted->courier_settlement_id, 5, '0', STR_PAD_LEFT);
        }

        if ($rows->isNotEmpty()) {
            return 'Settlement reversed';
        }

        if ($order->status === 'delivered' && (! $startAt || $order->created_at->gte($startAt))) {
            return 'Awaiting payout';
        }

        return null;
    }

    private function profit(Order $order, $line, $finance): ?array
    {
        if ($line) {
            $byId = $finance?->items->keyBy('id') ?? collect();
            $cogs = 0.0;

            foreach ((array) $line->delivered_items as $row) {
                $item = $byId->get((int) ($row['finance_item_id'] ?? 0));

                if ($item) {
                    $cogs += (int) ($row['qty'] ?? 0) * (float) $item->unit_cost;
                }
            }

            return [
                'kind'  => 'actual',
                'value' => round((float) $line->collected_amount - (float) $line->charges - $cogs, 2),
            ];
        }

        if (! $finance || $order->items->isEmpty()
            || in_array($order->status, ['cancelled', 'lost', 'returned', 'returning'], true)) {
            return null;
        }

        $byOrderItem = $finance->items->keyBy('order_item_id');
        $cogs        = 0.0;

        foreach ($order->items as $item) {
            $cost = $byOrderItem->get($item->id);

            if (! $cost) {
                return null;
            }

            $cogs += (int) $item->quantity * (float) $cost->unit_cost;
        }

        return [
            'kind'  => 'estimate',
            'value' => round((float) $order->total - (float) $order->courier_delivery_fee - (float) $order->courier_cod_fee - $cogs, 2),
        ];
    }
}
