<?php

namespace App\Services\Finance;

use App\Models\Finance\FinancialPeriod;
use App\Models\Finance\InvestorDistribution;
use App\Models\Finance\LedgerEntry;
use App\Models\Finance\ProfitDistribution;
use App\Models\Product;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Splits ONE product's margin for a closed period between its investors and the
 * business, per that product's own dynamic rule (basis, loss sharing, fixed
 * deduction). The investor pool amount is later subtracted from the business's
 * Net Profit by DistributionService, so a business owner and a product investor
 * never both get paid out of the same money (see the patch to DistributionService).
 */
class InvestorDistributionService
{
    public function __construct(
        protected LedgerService $ledger,
        protected InvestmentService $investment,
        protected InvestmentProfitRuleService $rules,
        protected ProfitCalculator $calculator
    ) {
    }

    public function run(Product $product, FinancialPeriod $period, ?User $by = null): InvestorDistribution
    {
        return DB::transaction(function () use ($product, $period, $by) {
            $period = FinancialPeriod::whereKey($period->id)->lockForUpdate()->firstOrFail();

            if (! $period->isClosed()) {
                throw new DomainException('The period must be closed before investor shares can be calculated.');
            }

            if (InvestorDistribution::where('product_id', $product->id)->where('financial_period_id', $period->id)->where('status', 'posted')->exists()) {
                throw new DomainException('This product has already been distributed for this period. Reverse it first to redo it.');
            }

            $rule = $this->rules->forDate($product->id, $period->ends_on);

            if (! $rule) {
                throw new DomainException("No profit-sharing rule is set for \"{$product->name}\" yet.");
            }

            $ownership = $this->investment->ownershipForDate($product->id, $period->ends_on);

            if (! $ownership || $ownership->allocations->isEmpty()) {
                throw new DomainException("No ownership split is set for \"{$product->name}\" yet.");
            }

            $result = $this->calculator->resolve($period);
            $row    = collect($result['by_product'])->firstWhere('product_id', $product->id);

            $revenue = (float) ($row['revenue'] ?? 0);
            $cogs    = (float) ($row['cogs'] ?? 0);
            $direct  = (float) ($row['direct_expense'] ?? 0);

            $basisAmount = $rule->basis === 'gross_margin' ? round($revenue - $cogs, 2) : round($revenue - $cogs - $direct, 2);

            $fixedDeduction = 0.0;
            $poolBase       = $basisAmount;

            if ($basisAmount > 0 && (float) $rule->fixed_deduction_pct > 0) {
                $fixedDeduction = round($basisAmount * (float) $rule->fixed_deduction_pct / 100, 2);
                $poolBase       = round($basisAmount - $fixedDeduction, 2);
            }

            $shareable = ($poolBase < 0 && ! $rule->loss_sharing) ? 0.0 : $poolBase;

            $investorAllocations = $ownership->allocations->whereNotNull('investor_id');
            $investorPctSum      = (float) $investorAllocations->sum('percentage');
            $investorPool        = round($shareable * $investorPctSum / 100, 2);
            $businessRemainder   = round($basisAmount - $fixedDeduction - $investorPool, 2);

            $distribution = InvestorDistribution::create([
                'product_id'                => $product->id,
                'financial_period_id'       => $period->id,
                'pi_profit_rule_id'         => $rule->id,
                'ownership_version_id'      => $ownership->id,
                'basis_used'                => $rule->basis,
                'basis_amount'              => $basisAmount,
                'fixed_deduction_amount'    => $fixedDeduction,
                'investor_pool_amount'      => $investorPool,
                'business_remainder_amount' => $businessRemainder,
                'status'                    => 'posted',
                'created_by'                => $by?->id,
            ]);

            $assigned = 0.0;
            $largest  = $investorAllocations->sortByDesc('percentage')->first();

            foreach ($ownership->allocations as $allocation) {
                if ($allocation->isCompany()) {
                    $distribution->items()->create(['investor_id' => null, 'percentage' => $allocation->percentage, 'amount' => 0]);
                    continue;
                }

                $amount = $allocation->id === $largest?->id
                    ? 0.0 // filled below with the rounding remainder
                    : round($investorPool * (float) $allocation->percentage / max(0.01, $investorPctSum), 2);

                if ($allocation->id !== $largest?->id) {
                    $assigned += $amount;
                    $distribution->items()->create(['investor_id' => $allocation->investor_id, 'percentage' => $allocation->percentage, 'amount' => $amount]);

                    if ($amount >= 0.005) {
                        $this->postShare($distribution, $product, $allocation->investor_id, $amount, $period, $by);
                    }
                }
            }

            if ($largest) {
                $largestAmount = round($investorPool - $assigned, 2);
                $distribution->items()->create(['investor_id' => $largest->investor_id, 'percentage' => $largest->percentage, 'amount' => $largestAmount]);

                if ($largestAmount >= 0.005) {
                    $this->postShare($distribution, $product, $largest->investor_id, $largestAmount, $period, $by);
                }
            }

            return $distribution->load('items.investor');
        });
    }

    public function reverse(InvestorDistribution $distribution, string $reason, ?User $by = null): InvestorDistribution
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw new DomainException('A reason is required to reverse an investor distribution.');
        }

        return DB::transaction(function () use ($distribution, $reason, $by) {
            $distribution = InvestorDistribution::whereKey($distribution->id)->lockForUpdate()->firstOrFail();

            if (! $distribution->isPosted()) {
                throw new DomainException('This distribution has already been reversed.');
            }

            if (ProfitDistribution::where('financial_period_id', $distribution->financial_period_id)->where('status', 'posted')->exists()) {
                throw new DomainException('The business-wide profit distribution for this period has already run. Reverse that first, otherwise owners were paid using a Net Profit that already excluded this investor share.');
            }

            $entries = LedgerEntry::query()
                ->where('reference_type', 'investor_distribution')
                ->where('reference_id', $distribution->id)
                ->whereNull('reverses_entry_id')
                ->whereDoesntHave('reversedBy')
                ->get();

            foreach ($entries as $entry) {
                $this->ledger->reverse($entry, $reason);
            }

            $distribution->update([
                'status'         => 'reversed',
                'reversed_by'    => $by?->id,
                'reversed_at'    => now(),
                'reverse_reason' => $reason,
            ]);

            return $distribution;
        });
    }

    protected function postShare(InvestorDistribution $distribution, Product $product, int $investorId, float $amount, FinancialPeriod $period, ?User $by): void
    {
        $this->ledger->post([
            'entry_type'     => 'investor_distribution',
            'direction'      => LedgerEntry::OUT,
            'amount'         => $amount,
            'entry_date'     => $period->ends_on,
            'product_id'     => $product->id,
            'reference_type' => 'investor_distribution',
            'reference_id'   => $distribution->id,
            'source_key'     => "investor_distribution:{$distribution->id}:investor:{$investorId}",
            'description'    => "{$product->name} ({$period->name}): investor profit share",
            'meta'           => ['investor_id' => $investorId],
            'created_by'     => $by?->id,
        ]);
    }
}
