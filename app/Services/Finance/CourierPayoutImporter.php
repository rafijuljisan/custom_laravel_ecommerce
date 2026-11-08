<?php

namespace App\Services\Finance;

use App\Models\Order;
use App\Services\SteadfastService;

/** Imports Steadfast payout parcel details without estimating financial amounts. */
class CourierPayoutImporter
{
    public function __construct(protected SteadfastService $steadfast)
    {
    }

    /**
     * Build prefill data from parcel rows plus the payout-level charges.
     * Parcel COD amounts are combined with payout-level due_bills and charges;
     * no charge is invented or allocated to individual parcels.
     *
     * @return array{payment_id:string,status:string,paid_at:?string,total:float,due_bills:float,cod_charges:float,payout_deductions:float,charge_source:string,rows:array<int,array>}
     */
    public function steadfastPrefill(string $paymentId): array
    {
        $payment = $this->steadfast->payment($paymentId);
        $consignments = collect($payment['consignments'] ?? [])->values();

        if ($consignments->isEmpty()) {
            throw new \RuntimeException('That payout has no parcel details.');
        }

        $rows = [];

        foreach ($consignments as $position => $consignment) {
            $consignment = (array) $consignment;
            $invoice = trim((string) ($consignment['invoice'] ?? ''));
            $status = strtolower(trim((string) ($consignment['status'] ?? '')));

            $consignmentId = trim((string) ($consignment['consignment_id'] ?? ''));

            if ($invoice === '' && $consignmentId === '') {
                $details = collect([
                    'consignment' => $consignment['consignment_id'] ?? null,
                    'tracking'    => $consignment['tracking_code'] ?? null,
                    'recipient'   => $consignment['recipient_name'] ?? null,
                    'phone'       => $consignment['recipient_phone'] ?? null,
                    'COD'         => $consignment['cod_amount'] ?? null,
                ])
                    ->filter(fn ($value) => $value !== null && $value !== '')
                    ->map(fn ($value, $label) => "{$label} {$value}")
                    ->implode(', ');

                throw new \RuntimeException(sprintf(
                    'Payout parcel #%d is missing its invoice (%s); nothing was imported.',
                    $position + 1,
                    $details !== '' ? $details : 'fields received: ' . implode(', ', array_keys($consignment))
                ));
            }

            // Steadfast exposes delivery and COD charges on the payout, not per parcel.

            $codAmount = $consignment['cod_amount'] ?? null;
            if (! is_numeric($codAmount)) {
                throw new \RuntimeException("Payout parcel {$invoice} has no numeric cod_amount; nothing was imported.");
            }

            $outcome = match ($status) {
                'delivered' => 'delivered',
                'partial_delivered' => 'partial',
                'cancelled' => 'returned',
                default => null,
            };
            $collected = $outcome === 'returned' ? 0.0 : round((float) $codAmount, 2);

            $rows[] = [
                'invoice' => $invoice,
                'consignment_id' => $consignmentId,
                'recipient' => trim((string) ($consignment['recipient_name'] ?? '')),
                'phone' => trim((string) ($consignment['recipient_phone'] ?? '')),
                'status' => $status,
                'outcome' => $outcome,
                'cod_amount' => round((float) $codAmount, 2),
                'collected' => $collected,
                'delivery_charge' => 0.0,
                'cod_fee' => 0.0,
                'return_charge' => 0.0,
            ];
        }

        $dueBills = $payment['due_bills'] ?? null;
        $codCharges = $payment['charges'] ?? null;
        if (! is_numeric($dueBills) || ! is_numeric($codCharges)) {
            throw new \RuntimeException('Steadfast payout detail is missing numeric payout-level due_bills or charges; nothing was imported.');
        }
        $total = $payment['total'] ?? $payment['amount'] ?? null;
        if (! is_numeric($total)) {
            throw new \RuntimeException('Steadfast payout is missing its numeric total; nothing was imported.');
        }

        return [
            'payment_id' => (string) ($payment['payment_id'] ?? $paymentId),
            'status' => strtolower((string) ($payment['status_label'] ?? '')),
            'paid_at' => $payment['paid_at'] ?? null,
            'total' => round((float) $total, 2),
            'due_bills' => round((float) $dueBills, 2),
            'cod_charges' => round((float) $codCharges, 2),
            'payout_deductions' => round((float) $dueBills + (float) $codCharges, 2),
            'charge_source' => 'payout_totals',
            'rows' => $rows,
        ];
    }

    /** Mark orders on confirmed paid payouts as paid; retrying is idempotent. */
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
                if ($paymentId === '' || strtolower((string) ($row['status_label'] ?? '')) !== 'paid') {
                    continue;
                }

                $payment = $this->steadfast->payment($paymentId);
                if (strtolower((string) ($payment['status_label'] ?? '')) !== 'paid') {
                    continue;
                }

                foreach ($payment['consignments'] ?? [] as $c) {
                    $c = (array) $c;
                    $invoice = trim((string) ($c['invoice'] ?? ''));
                    $consignmentId = trim((string) ($c['consignment_id'] ?? ''));
                    if ($invoice === '' && $consignmentId === '') {
                        continue;
                    }

                    $order = Order::where('courier', 'steadfast')
                        ->where(fn ($q) => $q
                            ->when($invoice !== '', fn ($q) => $q->where('order_number', $invoice))
                            ->when($consignmentId !== '', fn ($q) => $q->orWhere('consignment_id', $consignmentId)))
                        ->first();

                    if (! $order) {
                        continue;
                    }

                    $status = strtolower((string) ($c['status'] ?? ''));
                    if (! in_array($status, ['delivered', 'partial_delivered'], true)) {
                        continue;
                    }

                    $fields = [
                        'courier_payout_status' => 'paid',
                        'courier_invoice_id' => substr($paymentId, 0, 100),
                        'courier_paid_at' => $payment['paid_at'] ?? now(),
                    ];
                    if (isset($c['cod_amount']) && is_numeric($c['cod_amount'])) {
                        $fields['courier_collected_amount'] = round((float) $c['cod_amount'], 2);
                    }

                    $order->update($fields);
                    $order->markPaidByCourierPayout("Steadfast payout {$paymentId}");
                    $updated++;
                }
            }
        }

        return $updated;
    }
}
