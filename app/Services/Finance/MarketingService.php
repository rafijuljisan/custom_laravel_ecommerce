<?php

namespace App\Services\Finance;

use App\Models\Finance\LedgerEntry;
use App\Models\Finance\MarketingCampaign;
use App\Models\Finance\MarketingCampaignAllocationVersion;
use App\Models\Finance\MarketingSpend;
use App\Models\User;
use DomainException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class MarketingService
{
    public function __construct(protected LedgerService $ledger)
    {
    }

    /**
     * Save a new allocation version (the split going forward from $effectiveFrom).
     * Never edits an existing version, so past spends keep the mix that was true then.
     *
     * @param array<int, array{product_id:int|string, percentage:float|string}> $rows
     */
    public function saveAllocation(MarketingCampaign $campaign, $effectiveFrom, array $rows, ?User $by = null): MarketingCampaignAllocationVersion
    {
        if (empty($rows)) {
            throw new DomainException('Add at least one product.');
        }

        $date = Carbon::parse($effectiveFrom)->startOfDay();

        $clean = [];
        $total = 0.0;

        foreach ($rows as $row) {
            $productId  = (int) ($row['product_id'] ?? 0);
            $percentage = round((float) ($row['percentage'] ?? 0), 2);

            if ($percentage <= 0) {
                throw new DomainException('Every product needs a percentage greater than zero.');
            }

            if (isset($clean[$productId])) {
                throw new DomainException('Each product can only be listed once. Combine the percentages instead.');
            }

            $clean[$productId] = $percentage;
            $total += $percentage;
        }

        if (abs($total - 100) > 0.05) {
            throw new DomainException('The percentages must add up to 100% (currently ' . number_format($total, 2) . '%).');
        }

        if (MarketingCampaignAllocationVersion::where('marketing_campaign_id', $campaign->id)->where('effective_from', $date->toDateString())->exists()) {
            throw new DomainException('An allocation already starts on this date. Choose a different date or edit that version.');
        }

        return DB::transaction(function () use ($campaign, $date, $clean, $by) {
            $version = MarketingCampaignAllocationVersion::create([
                'marketing_campaign_id' => $campaign->id,
                'effective_from'        => $date->toDateString(),
                'created_by'            => $by?->id,
            ]);

            foreach ($clean as $productId => $percentage) {
                $version->allocations()->create(['product_id' => $productId, 'percentage' => $percentage]);
            }

            return $version->load('allocations');
        });
    }

    /**
     * Log one day's spend for a campaign. Splits automatically across the allocation
     * in effect on $spendDate and posts one direct expense per product.
     */
    public function logSpend(array $data, ?User $by = null): MarketingSpend
    {
        $key = $data['idempotency_key'] ?? null;

        if ($key && ($existing = MarketingSpend::where('idempotency_key', $key)->first())) {
            return $existing;
        }

        $amount = round((float) ($data['amount'] ?? 0), 2);

        if ($amount <= 0) {
            throw new DomainException('The amount must be greater than zero.');
        }

        $date = Carbon::parse($data['spend_date'] ?? now())->startOfDay();

        try {
            return DB::transaction(function () use ($data, $amount, $date, $by, $key) {
                $campaign = MarketingCampaign::with('category')->lockForUpdate()->findOrFail($data['marketing_campaign_id']);

                if (! $campaign->is_active) {
                    throw new DomainException('This campaign is paused. Reactivate it before logging spend.');
                }

                $version = $campaign->allocationFor($date);

                if (! $version) {
                    throw new DomainException("No product allocation is set for \"{$campaign->name}\" on or before {$date->toFormattedDateString()}. Set one first.");
                }

                $version->load('products' , function () {})->loadMissing('allocations.product');

                $spend = MarketingSpend::create([
                    'idempotency_key'       => $key,
                    'marketing_campaign_id' => $campaign->id,
                    'allocation_version_id' => $version->id,
                    'spend_date'            => $date->toDateString(),
                    'amount'                => $amount,
                    'amount_usd'            => isset($data['amount_usd']) && $data['amount_usd'] !== '' ? round((float) $data['amount_usd'], 2) : null,
                    'financial_account_id'  => (int) $data['financial_account_id'],
                    'reference'             => $data['reference'] ?? null,
                    'notes'                 => $data['notes'] ?? null,
                    'status'                => MarketingSpend::STATUS_POSTED,
                    'created_by'            => $by?->id,
                ]);

                $allocations = $version->allocations;
                $assigned    = 0.0;
                $largest     = $allocations->sortByDesc('percentage')->first();

                foreach ($allocations as $allocation) {
                    $share = $allocation->id === $largest->id
                        ? round($amount - $assigned - round($amount * (float) $allocation->percentage / 100, 2) * 0, 2) // placeholder, corrected below
                        : round($amount * (float) $allocation->percentage / 100, 2);

                    if ($allocation->id !== $largest->id) {
                        $assigned += $share;
                    }
                }

                // Compute cleanly (the loop above only reserves the rounding remainder for the largest share).
                $assigned = 0.0;
                foreach ($allocations as $allocation) {
                    if ($allocation->id === $largest->id) {
                        continue;
                    }

                    $share    = round($amount * (float) $allocation->percentage / 100, 2);
                    $assigned += $share;

                    $this->postShare($spend, $campaign, $allocation->product_id, $share, $by);
                }

                $this->postShare($spend, $campaign, $largest->product_id, round($amount - $assigned, 2), $by);

                return $spend;
            });
        } catch (UniqueConstraintViolationException $e) {
            if ($key && ($existing = MarketingSpend::where('idempotency_key', $key)->first())) {
                return $existing;
            }

            throw $e;
        }
    }

    /** A prepaid balance top-up (e.g. Meta wallet). Not an expense — money simply moves accounts. */
    public function topUp(array $data, ?User $by = null): void
    {
        app(TransferService::class)->create([
            'transfer_date'   => $data['transfer_date'],
            'from_account_id' => $data['from_account_id'],
            'to_account_id'   => $data['to_account_id'],
            'amount'          => $data['amount'],
            'reference'       => $data['reference'] ?? null,
            'notes'           => $data['notes'] ?? 'Ad platform wallet top-up',
        ], $by);
    }

    public function reverseSpend(MarketingSpend $spend, string $reason, $date = null, ?User $by = null): MarketingSpend
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw new DomainException('A reason is required to reverse a spend entry.');
        }

        return DB::transaction(function () use ($spend, $reason, $date, $by) {
            $spend = MarketingSpend::whereKey($spend->id)->lockForUpdate()->firstOrFail();

            if (! $spend->isPosted()) {
                throw new DomainException('This spend entry has already been reversed.');
            }

            $date = Carbon::parse($date ?? now())->startOfDay();

            if ($date->lt($spend->spend_date)) {
                throw new DomainException('The reversal cannot be dated before the spend.');
            }

            $entries = LedgerEntry::query()
                ->where('reference_type', 'marketing_spend')
                ->where('reference_id', $spend->id)
                ->whereNull('reverses_entry_id')
                ->whereDoesntHave('reversedBy')
                ->get();

            foreach ($entries as $entry) {
                $this->ledger->reverse($entry, $reason, $date);
            }

            $spend->update([
                'status'         => MarketingSpend::STATUS_REVERSED,
                'reversed_by'    => $by?->id,
                'reversed_at'    => now(),
                'reverse_reason' => $reason,
            ]);

            return $spend;
        });
    }

    protected function postShare(MarketingSpend $spend, MarketingCampaign $campaign, int $productId, float $share, ?User $by): void
    {
        if ($share < 0.005) {
            return;
        }

        $this->ledger->post([
            'entry_type'           => 'expense',
            'direction'            => LedgerEntry::OUT,
            'amount'               => $share,
            'entry_date'           => $spend->spend_date,
            'financial_account_id' => $spend->financial_account_id,
            'expense_category_id'  => $campaign->expense_category_id,
            'expense_type'         => 'direct',
            'product_id'           => $productId,
            'reference_type'       => 'marketing_spend',
            'reference_id'         => $spend->id,
            'source_key'           => "marketing_spend:{$spend->id}:product:{$productId}",
            'description'          => "{$campaign->name}: ad spend",
            'created_by'           => $by?->id,
        ]);
    }
}
