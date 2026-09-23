<?php

namespace App\Services\Finance;

use App\Models\Finance\FinancialPeriod;
use App\Models\Finance\LedgerEntry;
use App\Models\Finance\ProfitDistribution;
use App\Models\Finance\ProfitSnapshot;
use App\Models\User;
use DomainException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Turns a period's frozen Net Profit into Reinvestment / Reserve / Distributable,
 * then splits the distributable portion across owners per the ownership split in
 * effect at the time. None of this moves real cash — see OwnerWithdrawalService
 * for the only step where money actually leaves an account.
 */
class DistributionService
{
    public function __construct(
        protected LedgerService $ledger,
        protected OwnershipService $ownership,
        protected ProfitRuleService $rules
    ) {
    }

    public function run(FinancialPeriod $period, ?User $by = null): ProfitDistribution
    {
        return DB::transaction(function () use ($period, $by) {
            $period = FinancialPeriod::whereKey($period->id)->lockForUpdate()->firstOrFail();

            if (! $period->isClosed()) {
                throw new DomainException('The period must be closed before it can be distributed — its numbers need to be final.');
            }

            if (ProfitDistribution::where('financial_period_id', $period->id)->where('status', ProfitDistribution::STATUS_POSTED)->exists()) {
                throw new DomainException('This period has already been distributed. Reverse the existing distribution first if you need to redo it.');
            }

            $snapshot = ProfitSnapshot::where('financial_period_id', $period->id)->first();

            if (! $snapshot) {
                throw new DomainException('No profit snapshot exists for this period yet. Reopen and close it again to generate one.');
            }

            $investorPools = (float) \App\Models\Finance\InvestorDistribution::where('financial_period_id', $period->id)
                ->where('status', 'posted')
                ->sum('investor_pool_amount');

            $netProfit = round((float) $snapshot->net_profit - $investorPools, 2);

            $ruleVersion = $this->rules->forDate($period->ends_on);

            if (! $ruleVersion) {
                throw new DomainException('No profit rule is set yet. Create one in Profit Rules first.');
            }

            $ownershipVersion = $this->ownership->forDate($period->ends_on);

            if (! $ownershipVersion || $ownershipVersion->allocations->isEmpty()) {
                throw new DomainException('No ownership split is set yet. Set one in Owners first.');
            }

            $reinvestment  = round($netProfit * (float) $ruleVersion->reinvestment_pct / 100, 2);
            $reserve       = round($netProfit * (float) $ruleVersion->reserve_pct / 100, 2);
            $distributable = round($netProfit - $reinvestment - $reserve, 2); // remainder, so the three always add up exactly

            $distribution = ProfitDistribution::create([
                'financial_period_id'   => $period->id,
                'profit_rule_version_id' => $ruleVersion->id,
                'ownership_version_id'  => $ownershipVersion->id,
                'net_profit'            => $netProfit,
                'reinvestment_amount'   => $reinvestment,
                'reserve_amount'        => $reserve,
                'distributable_amount'  => $distributable,
                'status'                => ProfitDistribution::STATUS_POSTED,
                'created_by'            => $by?->id,
            ]);

            $base = [
                'entry_date'     => $period->ends_on,
                'reference_type' => 'profit_distribution',
                'reference_id'   => $distribution->id,
                'created_by'     => $by?->id,
            ];

            if ($reinvestment >= 0.005) {
                $this->ledger->post($base + [
                    'entry_type'  => 'reinvestment',
                    'direction'   => LedgerEntry::OUT,
                    'amount'      => $reinvestment,
                    'source_key'  => "distribution:{$distribution->id}:reinvestment",
                    'description' => "{$period->name}: allocated to reinvestment",
                ]);
            }

            if ($reserve >= 0.005) {
                $this->ledger->post($base + [
                    'entry_type'  => 'reserve',
                    'direction'   => LedgerEntry::OUT,
                    'amount'      => $reserve,
                    'source_key'  => "distribution:{$distribution->id}:reserve",
                    'description' => "{$period->name}: allocated to reserve",
                ]);
            }

            $assigned = 0.0;
            $allocations = $ownershipVersion->allocations;
            $largest = $allocations->sortByDesc('percentage')->first();

            foreach ($allocations as $allocation) {
                $amount = $allocation->id === $largest->id
                    ? 0.0 // filled in below with the rounding remainder
                    : round($distributable * (float) $allocation->percentage / 100, 2);

                if ($allocation->id !== $largest->id) {
                    $assigned += $amount;

                    $distribution->items()->create([
                        'business_owner_id' => $allocation->business_owner_id,
                        'percentage'        => $allocation->percentage,
                        'amount'            => $amount,
                    ]);

                    if ($amount >= 0.005) {
                        $this->postOwnerShare($distribution, $allocation->business_owner_id, $amount, $period, $by);
                    }
                }
            }

            $largestAmount = round($distributable - $assigned, 2);

            $distribution->items()->create([
                'business_owner_id' => $largest->business_owner_id,
                'percentage'        => $largest->percentage,
                'amount'            => $largestAmount,
            ]);

            if ($largestAmount >= 0.005) {
                $this->postOwnerShare($distribution, $largest->business_owner_id, $largestAmount, $period, $by);
            }

            activity('finance')
                ->performedOn($distribution)
                ->causedBy($by ?? auth()->user())
                ->withProperties(['net_profit' => $netProfit, 'distributable' => $distributable])
                ->log('distribution_posted');

            return $distribution->load('items.owner');
        });
    }

    public function reverse(ProfitDistribution $distribution, string $reason, ?User $by = null): ProfitDistribution
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw new DomainException('A reason is required to reverse a distribution.');
        }

        return DB::transaction(function () use ($distribution, $reason, $by) {
            $distribution = ProfitDistribution::whereKey($distribution->id)->lockForUpdate()->firstOrFail();

            if (! $distribution->isPosted()) {
                throw new DomainException('This distribution has already been reversed.');
            }

            $entries = LedgerEntry::query()
                ->where('reference_type', 'profit_distribution')
                ->where('reference_id', $distribution->id)
                ->whereNull('reverses_entry_id')
                ->whereDoesntHave('reversedBy')
                ->get();

            foreach ($entries as $entry) {
                $this->ledger->reverse($entry, $reason, now());
            }

            $distribution->update([
                'status'         => ProfitDistribution::STATUS_REVERSED,
                'reversed_by'    => $by?->id,
                'reversed_at'    => now(),
                'reverse_reason' => $reason,
            ]);

            return $distribution;
        });
    }

    protected function postOwnerShare(ProfitDistribution $distribution, int $ownerId, float $amount, FinancialPeriod $period, ?User $by): void
    {
        $this->ledger->post([
            'entry_type'     => 'distribution',
            'direction'      => LedgerEntry::OUT,
            'amount'         => $amount,
            'entry_date'     => $period->ends_on,
            'reference_type' => 'profit_distribution',
            'reference_id'   => $distribution->id,
            'source_key'     => "distribution:{$distribution->id}:owner:{$ownerId}",
            'description'    => "{$period->name}: profit share",
            'meta'           => ['business_owner_id' => $ownerId],
            'created_by'     => $by?->id,
        ]);
    }
}
