<?php

namespace App\Services\Admin;

use App\Livewire\Admin\Orders;
use App\Models\Finance\CourierSettlement;
use App\Models\Finance\CourierSettlementLine;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Services\Finance\CourierSettlementService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** The web order list filters (Livewire Orders) that Order::scopeAdminFilter() does not cover. */
class OrderListFilters
{
    public static function rules(): array
    {
        return [
            'payment_status' => ['nullable', Rule::in(['unpaid', 'paid', 'refunded'])],
            'settlement'     => ['nullable', Rule::in(['settled', 'unsettled', 'reversed'])],
            'fraud'          => ['nullable', Rule::in(['fraud', 'suspicious', 'safe', 'unchecked'])],
            'meta'           => ['nullable', Rule::in(['sent', 'not_sent'])],
            'stuck'          => ['nullable', Rule::in(array_merge(['any'], array_keys(Orders::STUCK_RULES)))],
            'courier_status' => 'nullable|string|max:100',
            'zone_id'        => 'nullable|integer',
            'city'           => 'nullable|string|max:100',
            'customer_type'  => ['nullable', Rule::in(['new', 'repeat', 'vip', 'had_return', 'had_cancel'])],
            'product_ids'    => 'nullable|array|max:50',
            'product_ids.*'  => 'integer',
            'delivered_from' => 'nullable|date_format:Y-m-d',
            'delivered_to'   => 'nullable|date_format:Y-m-d',
            'settled_from'   => 'nullable|date_format:Y-m-d',
            'settled_to'     => 'nullable|date_format:Y-m-d',
            'confirmed_by'   => ['nullable', 'regex:/^(none|\d+)$/'],
            'confirmed_from' => 'nullable|date_format:Y-m-d',
            'confirmed_to'   => 'nullable|date_format:Y-m-d',
        ];
    }

    public function apply($query, array $f)
    {
        return $query
            ->when(trim((string) ($f['search'] ?? '')) !== '', fn ($q) => $this->search($q, trim($f['search'])))
            ->when($f['payment_status'] ?? null, fn ($q, $v) => $q->where('payment_status', $v))
            ->when($f['fraud'] ?? null, fn ($q, $v) => $v === 'unchecked'
                ? $q->whereNull('fraud_status')
                : $q->where('fraud_status', $v))
            ->when($f['meta'] ?? null, fn ($q, $v) => $v === 'sent'
                ? $q->whereNotNull('fb_purchase_sent_at')
                : $q->whereNull('fb_purchase_sent_at')->whereNotIn('status', ['cancelled', 'lost']))
            ->when($f['settlement'] ?? null, fn ($q, $v) => $this->settlement($q, $v))
            ->when($f['stuck'] ?? null, fn ($q, $v) => $this->stuck($q, $v))
            ->when($f['courier_status'] ?? null, fn ($q, $v) => $v === '__unbooked'
                ? $this->unbooked($q)
                : $q->where('courier_status', $v))
            ->when($f['zone_id'] ?? null, fn ($q, $v) => $q->where('shipping_zone_id', (int) $v))
            ->when($f['city'] ?? null, fn ($q, $v) => $q->where('city', $v))
            ->when($f['customer_type'] ?? null, fn ($q, $v) => $this->customerType($q, $v))
            ->when($f['product_ids'] ?? null, fn ($q, $ids) =>
                $q->whereHas('items', fn ($i) => $i->whereIn('product_id', array_map('intval', $ids))))
            ->when(! empty($f['delivered_from']) || ! empty($f['delivered_to']), fn ($q) =>
                $this->delivered($q, $f['delivered_from'] ?? null, $f['delivered_to'] ?? null))
            ->when(! empty($f['settled_from']) || ! empty($f['settled_to']), fn ($q) =>
                $this->settledBetween($q, $f['settled_from'] ?? null, $f['settled_to'] ?? null));
    }

    private function search($q, string $term)
    {
        $like = "%{$term}%";

        return $q->where(function ($w) use ($term, $like) {
            foreach ([
                'order_number', 'customer_name', 'customer_email', 'customer_phone', 'consignment_id',
                'tracking_number', 'courier_invoice_id', 'shipping_address', 'city',
            ] as $column) {
                $w->orWhere($column, 'like', $like);
            }

            $w->orWhereIn('id', CourierSettlementLine::query()->select('order_id')
                ->whereIn('courier_settlement_id', CourierSettlement::query()->select('id')->where('statement_ref', 'like', $like)));

            if (preg_match('/^SET-?0*(\d+)$/i', $term, $m)) {
                $w->orWhereIn('id', CourierSettlementLine::query()->select('order_id')->where('courier_settlement_id', (int) $m[1]));
            }
        });
    }

    private function settlement($q, string $value)
    {
        $posted = CourierSettlementLine::query()->select('order_id')->where('status', 'posted');

        return match ($value) {
            'settled'   => $q->whereIn('id', $posted),
            'unsettled' => $q->whereIn('id', app(CourierSettlementService::class)->unsettledDeliveredQuery()->select('id')),
            'reversed'  => $q->whereIn('id', CourierSettlementLine::query()->select('order_id')->where('status', 'reversed'))
                ->whereNotIn('id', $posted),
        };
    }

    private function stuck($q, string $value)
    {
        $rules   = $value === 'any' ? Orders::STUCK_RULES : array_intersect_key(Orders::STUCK_RULES, [$value => true]);
        $orders  = (new Order)->getTable();
        $history = (new OrderStatusHistory)->getTable();

        return $q->where(function ($w) use ($rules, $orders, $history) {
            foreach ($rules as $rule) {
                $w->orWhere(fn ($r) => $r->whereIn("{$orders}.status", $rule['statuses'])->whereRaw(
                    "COALESCE((SELECT MAX(h.created_at) FROM {$history} h WHERE h.order_id = {$orders}.id AND h.status = {$orders}.status), {$orders}.created_at) < ?",
                    [now()->subHours($rule['hours'])->toDateTimeString()]
                ));
            }
        });
    }

    private function unbooked($q)
    {
        return $q->whereIn('status', ['pending', 'processing'])
            ->where(fn ($w) => $w->whereNull('courier')->orWhere('courier', ''))
            ->where(fn ($w) => $w->whereNull('delivery_method')->orWhere('delivery_method', '!=', Order::DELIVERY_DIRECT));
    }

    private function customerType($q, string $type)
    {
        $table = (new Order)->getTable();

        if (in_array($type, ['had_return', 'had_cancel'], true)) {
            $statuses = $type === 'had_return' ? ['returned', 'returning'] : ['cancelled'];

            return $q->whereExists(fn ($sub) => $sub->from("{$table} as prev")
                ->selectRaw('1')
                ->whereColumn('prev.customer_phone', "{$table}.customer_phone")
                ->whereColumn('prev.id', '<>', "{$table}.id")
                ->whereIn('prev.status', $statuses));
        }

        $having = ['new' => 'COUNT(*) = 1', 'repeat' => 'COUNT(*) BETWEEN 2 AND 5', 'vip' => 'COUNT(*) > 5'][$type];

        return $q->whereIn('customer_phone', fn ($sub) => $sub->from($table)
            ->select('customer_phone')
            ->whereNotNull('customer_phone')
            ->where('customer_phone', '!=', '')
            ->groupBy('customer_phone')
            ->havingRaw($having));
    }

    private function delivered($q, ?string $from, ?string $to)
    {
        $history = DB::table((new OrderStatusHistory)->getTable())
            ->select('order_id')
            ->where('status', 'delivered')
            ->groupBy('order_id');

        if ($from) {
            $history->havingRaw('DATE(MAX(created_at)) >= ?', [$from]);
        }

        if ($to) {
            $history->havingRaw('DATE(MAX(created_at)) <= ?', [$to]);
        }

        return $q->where('status', 'delivered')->whereIn('id', $history);
    }

    private function settledBetween($q, ?string $from, ?string $to)
    {
        $settlements = CourierSettlement::query()
            ->select('id')
            ->where('status', CourierSettlement::STATUS_POSTED)
            ->when($from, fn ($s) => $s->whereDate('settlement_date', '>=', $from))
            ->when($to, fn ($s) => $s->whereDate('settlement_date', '<=', $to));

        return $q->whereIn('id', CourierSettlementLine::query()
            ->select('order_id')
            ->where('status', 'posted')
            ->whereIn('courier_settlement_id', $settlements));
    }
}
