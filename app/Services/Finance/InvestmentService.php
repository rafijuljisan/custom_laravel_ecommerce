<?php

namespace App\Services\Finance;

use App\Models\Finance\LedgerEntry;
use App\Models\Finance\PiOwnershipVersion;
use App\Models\Finance\ProductInvestmentTransaction;
use App\Models\User;
use DomainException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class InvestmentService
{
    public function __construct(protected LedgerService $ledger)
    {
    }

    /**
     * Record capital moving in or out of a product. Posts a real cash entry
     * (capital_in / capital_out) since this is money actually changing hands.
     */
    public function recordTransaction(array $data, ?User $by = null): ProductInvestmentTransaction
    {
        $amount = round((float) ($data['amount'] ?? 0), 2);

        if ($amount <= 0) {
            throw new DomainException('The amount must be greater than zero.');
        }

        $type = (string) ($data['type'] ?? '');

        if (! in_array($type, ['investment', 'withdrawal'], true)) {
            throw new DomainException('Choose investment or withdrawal.');
        }

        return DB::transaction(function () use ($data, $amount, $type, $by) {
            $txn = ProductInvestmentTransaction::create([
                'product_id'            => (int) $data['product_id'],
                'investor_id'           => $data['investor_id'] ?: null,
                'type'                  => $type,
                'withdrawal_reason'     => $type === 'withdrawal' ? ($data['withdrawal_reason'] ?? 'other') : null,
                'amount'                => $amount,
                'transaction_date'      => $data['transaction_date'],
                'financial_account_id'  => (int) $data['financial_account_id'],
                'reference'             => $data['reference'] ?? null,
                'notes'                 => $data['notes'] ?? null,
                'status'                => ProductInvestmentTransaction::STATUS_POSTED,
                'created_by'            => $by?->id,
            ]);

            $who = $txn->investor_id ? "Investor #{$txn->investor_id}" : 'Company';

            $entry = $this->ledger->post([
                'entry_type'           => $type === 'investment' ? 'capital_in' : 'capital_out',
                'direction'            => $type === 'investment' ? LedgerEntry::IN : LedgerEntry::OUT,
                'amount'               => $amount,
                'entry_date'           => $txn->transaction_date,
                'financial_account_id' => $txn->financial_account_id,
                'product_id'           => $txn->product_id,
                'reference_type'       => 'product_investment_txn',
                'reference_id'         => $txn->id,
                'source_key'           => "pi_txn:{$txn->id}",
                'description'          => "{$who}: " . ($type === 'investment' ? 'investment' : 'withdrawal') . " in product #{$txn->product_id}",
                'created_by'           => $by?->id,
            ]);

            $txn->update(['ledger_entry_id' => $entry->id]);

            return $txn;
        });
    }

    public function reverseTransaction(ProductInvestmentTransaction $txn, string $reason, ?User $by = null): ProductInvestmentTransaction
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw new DomainException('A reason is required to reverse a transaction.');
        }

        return DB::transaction(function () use ($txn, $reason, $by) {
            $txn = ProductInvestmentTransaction::whereKey($txn->id)->lockForUpdate()->firstOrFail();

            if (! $txn->isPosted()) {
                throw new DomainException('This transaction has already been reversed.');
            }

            $this->ledger->reverse(LedgerEntry::findOrFail($txn->ledger_entry_id), $reason);

            $txn->update([
                'status'         => ProductInvestmentTransaction::STATUS_REVERSED,
                'reversed_by'    => $by?->id,
                'reversed_at'    => now(),
                'reverse_reason' => $reason,
            ]);

            return $txn;
        });
    }

    /** Running capital balance per contributor (0 key = company) for one product, from posted transactions. */
    public function balances(int $productId): array
    {
        $rows = ProductInvestmentTransaction::where('product_id', $productId)
            ->where('status', ProductInvestmentTransaction::STATUS_POSTED)
            ->get();

        $balances = [];

        foreach ($rows as $row) {
            $key = $row->investor_id ?? 0;
            $balances[$key] = ($balances[$key] ?? 0) + $row->signedAmount();
        }

        return array_filter($balances, fn ($v) => $v > 0.005);
    }

    /**
     * Recompute the ownership split from running capital balances and save it
     * as a new "auto" version. Refuses if nothing has capital left (e.g. all
     * withdrawn) or if there's nothing to divide.
     */
    public function recomputeFromTransactions(int $productId, $effectiveFrom, ?User $by = null): PiOwnershipVersion
    {
        $balances = $this->balances($productId);
        $total    = array_sum($balances);

        if ($total <= 0) {
            throw new DomainException('There is no positive capital balance to calculate a split from.');
        }

        $rows = [];

        foreach ($balances as $contributorId => $amount) {
            $rows[] = ['investor_id' => $contributorId ?: null, 'percentage' => round($amount / $total * 100, 2)];
        }

        return $this->saveOwnershipVersion($productId, $effectiveFrom, $rows, 'auto', $by, 'Recomputed from capital transactions.');
    }

    /** Manual override version — same shape, marked "manual" so it's clear it was hand-entered. */
    public function saveManualOwnership(int $productId, $effectiveFrom, array $rows, ?User $by = null, ?string $notes = null): PiOwnershipVersion
    {
        return $this->saveOwnershipVersion($productId, $effectiveFrom, $rows, 'manual', $by, $notes);
    }

    protected function saveOwnershipVersion(int $productId, $effectiveFrom, array $rows, string $source, ?User $by, ?string $notes): PiOwnershipVersion
    {
        if (empty($rows)) {
            throw new DomainException('Add at least one contributor.');
        }

        $date  = Carbon::parse($effectiveFrom)->startOfDay();
        $clean = [];
        $total = 0.0;

        foreach ($rows as $row) {
            $investorId = $row['investor_id'] ?: null;
            $key        = $investorId ?? 'company';
            $percentage = round((float) ($row['percentage'] ?? 0), 2);

            if ($percentage <= 0) {
                throw new DomainException('Every row needs a percentage greater than zero.');
            }

            if (isset($clean[$key])) {
                throw new DomainException('Each contributor can only be listed once.');
            }

            $clean[$key] = ['investor_id' => $investorId, 'percentage' => $percentage];
            $total += $percentage;
        }

        if (abs($total - 100) > 0.05) {
            throw new DomainException('Percentages must add up to 100% (currently ' . number_format($total, 2) . '%).');
        }

        if (PiOwnershipVersion::where('product_id', $productId)->where('effective_from', $date->toDateString())->exists()) {
            throw new DomainException('An ownership version already starts on this date.');
        }

        return DB::transaction(function () use ($productId, $date, $clean, $source, $by, $notes) {
            $version = PiOwnershipVersion::create([
                'product_id'     => $productId,
                'effective_from' => $date->toDateString(),
                'source'         => $source,
                'created_by'     => $by?->id,
                'notes'          => $notes,
            ]);

            foreach ($clean as $row) {
                $version->allocations()->create($row);
            }

            return $version->load('allocations.investor');
        });
    }

    public function latestOwnership(int $productId): ?PiOwnershipVersion
    {
        return PiOwnershipVersion::with('allocations.investor')->where('product_id', $productId)->orderByDesc('effective_from')->first();
    }

    public function ownershipForDate(int $productId, $date): ?PiOwnershipVersion
    {
        return PiOwnershipVersion::with('allocations.investor')
            ->where('product_id', $productId)
            ->where('effective_from', '<=', Carbon::parse($date)->toDateString())
            ->orderByDesc('effective_from')
            ->first();
    }
}
