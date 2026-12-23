<?php

namespace App\Services\Finance;

use App\Models\Finance\CourierPayoutCheck;
use App\Models\Finance\CourierSettlement;
use App\Models\Finance\CourierSettlementLine;
use App\Models\Order;
use App\Services\RepeatOrderGuard;
use App\Services\SteadfastService;
use DomainException;
use Illuminate\Support\Str;

/** Finds what stops each Steadfast payout from being posted. Never posts money itself. */
class PayoutReconciliationService
{
    public function __construct(
        protected SteadfastService $steadfast,
        protected CourierPayoutImporter $importer
    ) {
    }

    /** Saves the paid payouts from Steadfast's list. */
    public function refreshList(int $pages = 3): int
    {
        $found = 0;

        for ($page = 1; $page <= $pages; $page++) {
            $rows = $this->steadfast->payments($page);

            if (empty($rows)) {
                break;
            }

            foreach ($rows as $row) {
                $id  = (string) ($row['payment_id'] ?? '');
                $key = CourierPayoutCheck::keyFor($id);

                if ($key === '' || strtolower((string) ($row['status_label'] ?? '')) !== 'paid') {
                    continue;
                }

                CourierPayoutCheck::updateOrCreate(['payment_key' => $key], [
                    'payment_id' => $id,
                    'total'      => (float) ($row['total'] ?? $row['amount'] ?? 0),
                    'paid_at'    => isset($row['paid_at']) ? Str::limit((string) $row['paid_at'], 40, '') : null,
                ]);

                $found++;
            }
        }

        return $found;
    }

    /** @return array<int, string> digit keys of payouts that already have a posted settlement */
    public function postedKeys(): array
    {
        return CourierSettlement::query()
            ->where('courier', 'steadfast')
            ->where('status', CourierSettlement::STATUS_POSTED)
            ->whereNotNull('statement_ref')
            ->pluck('statement_ref')
            ->map(fn ($ref) => CourierPayoutCheck::keyFor((string) $ref))
            ->filter()
            ->values()
            ->all();
    }

    public function check(CourierPayoutCheck $check): void
    {
        try {
            $data = $this->importer->steadfastPrefill($check->payment_id);
        } catch (\Throwable $e) {
            $check->update(['check_error' => Str::limit($e->getMessage(), 250, ''), 'checked_at' => now()]);

            return;
        }

        $ignored = $check->ignored ?? [];
        $issues  = [];

        foreach ($data['rows'] as $row) {
            if (isset($ignored[$row['consignment_id']]) && $row['cod_amount'] == 0) {
                continue;
            }

            if ($issue = $this->inspect($row)) {
                $issues[] = $issue;
            }
        }

        $check->update([
            'total'        => $data['total'],
            'parcel_count' => count($data['rows']),
            'issues'       => $issues,
            'check_error'  => null,
            'checked_at'   => now(),
        ]);
    }

    public function ignore(CourierPayoutCheck $check, string $consignmentId, string $reason, string $by): void
    {
        $reason = trim($reason);

        if (mb_strlen($reason) < 5) {
            throw new DomainException('Write a short reason (at least 5 characters).');
        }

        $issues = collect($check->issues ?? []);
        $issue  = $issues->firstWhere('consignment_id', $consignmentId);

        if (! $issue || ! $issue['can_ignore']) {
            throw new DomainException('This parcel cannot be ignored. Only unmatched parcels with 0 COD can.');
        }

        $ignored = $check->ignored ?? [];
        $ignored[$consignmentId] = [
            'reason' => Str::limit($reason, 200, ''),
            'by'     => $by,
            'at'     => now()->toDateTimeString(),
        ];

        $check->update([
            'ignored' => $ignored,
            'issues'  => $issues->where('consignment_id', '!=', $consignmentId)->values()->all(),
        ]);

        activity('finance')
            ->performedOn($check)
            ->withProperties(['consignment_id' => $consignmentId, 'reason' => $reason])
            ->log('payout_parcel_ignored');
    }

    /** @return array<string, mixed>|null null = this parcel is fine */
    private function inspect(array $row): ?array
    {
        $order = Order::with('items')
            ->where(function ($q) use ($row) {
                $q->whereRaw('1 = 0');

                if ($row['invoice'] !== '') {
                    $q->orWhere('order_number', $row['invoice']);
                }

                if ($row['consignment_id'] !== '') {
                    $q->orWhere('consignment_id', $row['consignment_id']);
                }
            })
            ->first();

        if (! $order) {
            $noMoney = $row['cod_amount'] == 0;

            return $this->issue($row, 'Order not found', $noMoney
                ? 'No money is involved. If this is not a customer order (such as your own return parcel), ignore it with a reason.'
                : 'Money was collected. Open the matching order, use "Link Steadfast parcel" with this consignment ID, then check again.',
                null, true, $noMoney);
        }

        if ($order->isDirectDelivery() || ($order->courier && $order->courier !== 'steadfast')) {
            return $this->issue($row, 'Courier mismatch', 'This order is not marked as a Steadfast booking. Open it and correct the courier before posting.', $order);
        }

        $line = CourierSettlementLine::where('order_id', $order->id)->where('status', 'posted')->first();

        if ($line) {
            return $this->issue($row, 'Already on another settlement', 'Open the order and check its settlement. Reverse that settlement only if it was entered by mistake.', $order);
        }

        if ($row['outcome'] === null) {
            return $this->issue($row, 'Status not final: ' . $row['status'], 'Wait for Steadfast to confirm the status, then check again.', $order);
        }

        if ($row['outcome'] === 'partial' && $order->items->sum('quantity') > 1) {
            return $this->issue($row, 'Partial delivery', 'Press Reconcile and enter how many of each item were delivered before posting.', $order, false);
        }

        return null;
    }

    private function issue(array $row, string $title, string $action, ?Order $order, bool $blocking = true, bool $canIgnore = false): array
    {
        $candidates = [];
        $phoneKey   = $order ? null : RepeatOrderGuard::phoneKey($row['phone']);

        if ($phoneKey) {
            $candidates = Order::where('phone_key', $phoneKey)
                ->latest('id')
                ->limit(3)
                ->get(['id', 'order_number'])
                ->map(fn ($o) => ['id' => $o->id, 'number' => $o->order_number])
                ->all();
        }

        return [
            'consignment_id' => $row['consignment_id'],
            'invoice'        => $row['invoice'],
            'recipient'      => $row['recipient'],
            'phone'          => $row['phone'],
            'cod'            => $row['cod_amount'],
            'title'          => $title,
            'action'         => $action,
            'order_id'       => $order?->id,
            'order_number'   => $order?->order_number,
            'candidates'     => $candidates,
            'blocking'       => $blocking,
            'can_ignore'     => $canIgnore,
        ];
    }
}
