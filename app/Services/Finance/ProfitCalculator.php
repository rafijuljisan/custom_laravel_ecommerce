<?php

namespace App\Services\Finance;

use App\Models\Finance\FinancialPeriod;
use App\Models\Finance\LedgerEntry;
use App\Models\Finance\ProfitSnapshot;
use App\Models\Product;
use Illuminate\Support\Collection;

/**
 * The single source of truth for profit math. Business P&L, Product P&L and the
 * period-close snapshot all call this instead of querying the ledger themselves,
 * so there is exactly one definition of "profit" in the system.
 *
 * Formula: Gross Profit = Revenue − COGS − Direct Expenses
 *          Net Profit   = Gross Profit − Indirect Expenses (overhead)
 */
class ProfitCalculator
{
    /**
     * Live calculation straight from the ledger. Use this for an open period,
     * or for previewing what a close would freeze.
     */
    public function forPeriod(FinancialPeriod $period): array
    {
        $entries = LedgerEntry::query()
            ->where('financial_period_id', $period->id)
            ->whereIn('pl_class', ['revenue', 'cogs', 'expense'])
            ->get(['pl_class', 'direction', 'amount', 'expense_type', 'product_id']);

        return $this->summarize($entries);
    }

    /** Same shape, but for the snapshot already frozen when the period was closed. */
    public function forSnapshot(FinancialPeriod $period): ?array
    {
        $snapshot = ProfitSnapshot::where('financial_period_id', $period->id)->first();

        return $snapshot?->toResultArray();
    }

    /** Snapshot if the period is closed and one exists, otherwise a live calculation. */
    public function resolve(FinancialPeriod $period): array
    {
        if ($period->isClosed() && ($snapshot = $this->forSnapshot($period))) {
            return $snapshot;
        }

        return $this->forPeriod($period) + ['is_frozen' => false];
    }

    protected function summarize(Collection $entries): array
    {
        $net = fn (Collection $rows, string $inSign) => round(
            $rows->sum(fn ($e) => $e->direction === 'in' ? (float) $e->amount : -(float) $e->amount) * ($inSign === 'in' ? 1 : -1),
            2
        );

        $revenue = $net($entries->where('pl_class', 'revenue'), 'in');
        $cogs    = $net($entries->where('pl_class', 'cogs'), 'out');

        $expenseRows    = $entries->where('pl_class', 'expense');
        $directExpense  = $net($expenseRows->where('expense_type', 'direct'), 'out');
        $indirectExpense = $net(
            $expenseRows->filter(fn ($e) => $e->expense_type !== 'direct'),
            'out'
        );

        $grossProfit = round($revenue - $cogs - $directExpense, 2);
        $netProfit   = round($grossProfit - $indirectExpense, 2);

        return [
            'revenue'          => $revenue,
            'cogs'             => $cogs,
            'direct_expense'   => $directExpense,
            'indirect_expense' => $indirectExpense,
            'gross_profit'     => $grossProfit,
            'net_profit'       => $netProfit,
            'by_product'       => $this->byProduct($entries),
        ];
    }

    /**
     * Product-level rows for contribution-margin reporting: revenue, COGS and
     * DIRECT expense only. Indirect (overhead) is never allocated to a product —
     * it is shown once, separately, as a business-level memo line.
     */
    protected function byProduct(Collection $entries): Collection
    {
        $net = fn (Collection $rows, string $inSign) => round(
            $rows->sum(fn ($e) => $e->direction === 'in' ? (float) $e->amount : -(float) $e->amount) * ($inSign === 'in' ? 1 : -1),
            2
        );

        $productIds = $entries
            ->whereIn('pl_class', ['revenue', 'cogs'])
            ->pluck('product_id')
            ->merge($entries->where('pl_class', 'expense')->where('expense_type', 'direct')->pluck('product_id'))
            ->filter()
            ->unique();

        $names = Product::whereIn('id', $productIds)->pluck('name', 'id');

        $rows = $productIds->map(function ($productId) use ($entries, $names, $net) {
            $revenue = $net($entries->where('pl_class', 'revenue')->where('product_id', $productId), 'in');
            $cogs    = $net($entries->where('pl_class', 'cogs')->where('product_id', $productId), 'out');
            $direct  = $net(
                $entries->where('pl_class', 'expense')->where('expense_type', 'direct')->where('product_id', $productId),
                'out'
            );

            return [
                'product_id'          => $productId,
                'product_name'        => $names[$productId] ?? 'Deleted product',
                'revenue'             => $revenue,
                'cogs'                => $cogs,
                'direct_expense'      => $direct,
                'gross_margin'        => round($revenue - $cogs, 2),
                'contribution_margin' => round($revenue - $cogs - $direct, 2),
            ];
        });

        // Direct expenses with no product tag (e.g. a bulk packaging bill) — never dropped, never allocated.
        $unassignedDirect = $net(
            $entries->where('pl_class', 'expense')->where('expense_type', 'direct')->whereNull('product_id'),
            'out'
        );

        if (abs($unassignedDirect) >= 0.005) {
            $rows->push([
                'product_id'          => null,
                'product_name'        => 'General direct expenses (not tied to one product)',
                'revenue'             => 0.0,
                'cogs'                => 0.0,
                'direct_expense'      => $unassignedDirect,
                'contribution_margin' => -$unassignedDirect,
            ]);
        }

        return $rows->sortByDesc('contribution_margin')->values();
    }
}
