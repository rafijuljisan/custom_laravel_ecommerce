<?php

namespace App\Services\Finance;

use App\Models\Order;
use App\Services\SteadfastService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Turns Steadfast payouts into (a) prefill data for the Settlements form and
 * (b) paid/unpaid flags on orders. Nothing here posts to the ledger.
 */
class CourierPayoutImporter
{
    /**
     * Steadfast delivery charge per parcel by destination, matched against the
     * end of the consignment's recipient_address. Used only as weights: the
     * payout's own "due_bills" total is always what gets split.
     */
    private const RATE_CARD = [
        'dhaka city'      => 65.0,
        'dhaka sub-urban' => 95.0,
    ];

    private const RATE_DEFAULT = 115.0;

    public function __construct(protected SteadfastService $steadfast)
    {
    }

    /**
     * Prefill data for one Steadfast payout.
     *
     * Steadfast's API gives only payout-level totals (due_bills = all delivery and
     * return charges, charges = COD fee), not a charge per parcel. So:
     *   due_bills -> split across parcels weighted by the zone rate (Dhaka City 65,
     *                Dhaka Sub-Urban 95, elsewhere 115), so it adds up exactly
     *   charges   -> COD fee, shared in proportion to each delivered parcel's COD amount
     * A delivered parcel's charge goes to delivery_charge; a cancelled (returned)
     * parcel's charge goes to return_charge.
     *
     * charge_source is "statement" when the zone rates add up exactly to due_bills
     * (the per-parcel figures match the Steadfast page), otherwise "estimated".
     *
     * @return array{payment_id:string, status:string, paid_at:?string, total:float, charge_source:string, rows:array<int,array>}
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

        $rates          = $consignments->map(fn ($c) => $this->zoneRate((array) $c))->all();
        $chargeShares   = $this->split($dueBills, $rates);
        $matchesRates   = abs(array_sum($rates) - $dueBills) < 0.005;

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

            $charge = $chargeShares[$i] ?? 0.0;

            $rows[] = [
                'invoice'         => (string) ($c['invoice'] ?? ''),
                'consignment_id'  => (string) ($c['consignment_id'] ?? ''),
                'status'          => $status,
                'outcome'         => $outcome,
                'cod_amount'      => round((float) ($c['cod_amount'] ?? 0), 2),
                'est_charge'      => $charge,
                'collected'       => $outcome === 'delivered' ? round((float) ($c['cod_amount'] ?? 0), 2) : 0.0,
                'delivery_charge' => $outcome === 'delivered' ? $charge : 0.0,
                'cod_fee'         => $codShares[$i] ?? 0.0,
                'return_charge'   => $outcome === 'returned' ? $charge : 0.0,
            ];
        }

        return [
            'payment_id'    => (string) ($payment['payment_id'] ?? $paymentId),
            'status'        => strtolower((string) ($payment['status_label'] ?? '')),
            'paid_at'       => $payment['paid_at'] ?? null,
            'total'         => round((float) ($payment['total'] ?? 0), 2),
            'charge_source' => $matchesRates ? 'statement' : 'estimated',
            'rows'          => $rows,
        ];
    }

    /** Steadfast's delivery charge for one parcel, judged by where it was sent. */
    private function zoneRate(array $consignment): float
    {
        $address = strtolower(trim((string) ($consignment['recipient_address'] ?? '')));

        foreach (self::RATE_CARD as $suffix => $rate) {
            if (str_ends_with($address, $suffix)) {
                return $rate;
            }
        }

        return self::RATE_DEFAULT;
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

                    // Steadfast has actually paid this payout out, so delivered COD cash is received.
                    if (in_array(strtolower((string) ($c['status'] ?? '')), ['delivered', 'partial_delivered'], true)) {
                        $order->markPaidByCourierPayout("Steadfast payout {$paymentId}");
                    }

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
