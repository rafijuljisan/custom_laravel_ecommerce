<?php

namespace App\Services\Finance;

use App\Models\Order;
use App\Services\SteadfastService;
use Illuminate\Support\Facades\Cache;

/**
 * Turns Steadfast payouts into (a) prefill data for the Settlements form and
 * (b) paid/unpaid flags on orders. Nothing here posts to the ledger.
 */
class CourierPayoutImporter
{
    public function __construct(protected SteadfastService $steadfast)
    {
    }

    /**
     * Steadfast reports charges per payout, not per parcel. They are split so the
     * net always equals Steadfast's own "total":
     *   due_bills -> delivery charge, shared equally across every parcel in the payout
     *   charges   -> COD fee, shared in proportion to each delivered parcel's COD amount
     *
     * @return array{payment_id:string, status:string, paid_at:?string, total:float, rows:array<int,array>}
     */
    public function steadfastPrefill(string $paymentId): array
    {
        $payment      = $this->steadfast->payment($paymentId);
        $consignments = collect($payment['consignments'] ?? [])->values();

        if ($consignments->isEmpty()) {
            throw new \RuntimeException('That payout has no parcels.');
        }

        $dueBills = round((float) ($payment['due_bills'] ?? 0), 2);
        $charges  = round((float) ($payment['charges'] ?? 0), 2);

        $deliveryShares   = $this->split($dueBills, array_fill(0, $consignments->count(), 1));
        $deliveredWeights = [];

        foreach ($consignments as $i => $c) {
            if (strtolower((string) ($c['status'] ?? '')) === 'delivered') {
                $deliveredWeights[$i] = max((float) ($c['cod_amount'] ?? 0), 0.0);
            }
        }

        $codShares = $this->split($charges, $deliveredWeights);

        $rows = [];

        foreach ($consignments as $i => $c) {
            $status  = strtolower((string) ($c['status'] ?? ''));
            $outcome = match ($status) {
                'delivered' => 'delivered',
                'cancelled' => 'returned',
                default     => null, // partial_delivered etc. must be entered by hand
            };

            $rows[] = [
                'invoice'         => (string) ($c['invoice'] ?? ''),
                'consignment_id'  => (string) ($c['consignment_id'] ?? ''),
                'status'          => $status,
                'outcome'         => $outcome,
                'collected'       => $outcome === 'delivered' ? round((float) ($c['cod_amount'] ?? 0), 2) : 0.0,
                'delivery_charge' => $deliveryShares[$i] ?? 0.0,
                'cod_fee'         => $codShares[$i] ?? 0.0,
            ];
        }

        return [
            'payment_id' => (string) ($payment['payment_id'] ?? $paymentId),
            'status'     => strtolower((string) ($payment['status_label'] ?? '')),
            'paid_at'    => $payment['paid_at'] ?? null,
            'total'      => round((float) ($payment['total'] ?? 0), 2),
            'rows'       => $rows,
        ];
    }

    /**
     * Mark parcels on paid Steadfast payouts as paid. Returns how many orders were updated.
     */
    public function syncSteadfastPaid(int $maxPages = 3): int
    {
        $updated = 0;

        for ($page = 1; $page <= max(1, $maxPages); $page++) {
            $list = $this->steadfast->payments($page);

            if (empty($list)) {
                break;
            }

            foreach ($list as $row) {
                $paymentId = (string) ($row['payment_id'] ?? '');

                if ($paymentId === ''
                    || strtolower((string) ($row['status_label'] ?? '')) !== 'paid'
                    || Cache::has("steadfast_payout_synced:{$paymentId}")) {
                    continue;
                }

                $payment = $this->steadfast->payment($paymentId);

                foreach ($payment['consignments'] ?? [] as $c) {
                    $order = Order::where('courier', 'steadfast')
                        ->where(fn ($q) => $q
                            ->where('order_number', (string) ($c['invoice'] ?? ''))
                            ->orWhere('consignment_id', (string) ($c['consignment_id'] ?? '')))
                        ->first();

                    if (! $order) {
                        continue;
                    }

                    $fields = [
                        'courier_payout_status' => 'paid',
                        'courier_invoice_id'    => substr($paymentId, 0, 100),
                        'courier_paid_at'       => $payment['paid_at'] ?? now(),
                    ];

                    if (strtolower((string) ($c['status'] ?? '')) === 'delivered' && isset($c['cod_amount']) && is_numeric($c['cod_amount'])) {
                        $fields['courier_collected_amount'] = round((float) $c['cod_amount'], 2);
                    }

                    $order->update($fields);
                    $updated++;
                }

                Cache::forever("steadfast_payout_synced:{$paymentId}", true);
            }
        }

        return $updated;
    }

    /**
     * Split $total across $weights (keys preserved) so the parts add up to exactly $total.
     *
     * @param  array<int, int|float>  $weights
     * @return array<int, float>
     */
    private function split(float $total, array $weights): array
    {
        if (empty($weights)) {
            return [];
        }

        $sum      = array_sum($weights);
        $count    = count($weights);
        $out      = [];
        $assigned = 0.0;

        foreach ($weights as $i => $w) {
            $amount   = $sum > 0 ? round($total * $w / $sum, 2) : round($total / $count, 2);
            $out[$i]  = $amount;
            $assigned += $amount;
        }

        $last       = array_key_last($out);
        $out[$last] = round($out[$last] + ($total - $assigned), 2);

        return $out;
    }
}
