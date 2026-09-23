<?php

namespace App\Services\Finance;

use App\Exceptions\Finance\PeriodClosedException;
use App\Models\Finance\FinanceSetting;
use App\Models\Finance\FinancialPeriod;
use App\Models\User;
use Carbon\CarbonInterface;
use DomainException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class PeriodService
{
    public function __construct(protected \App\Services\Finance\ProfitCalculator $profit)
    {
    }
    /**
     * Find the period covering $date. Optionally create the calendar-month
     * period when none exists.
     */
    public function forDate(CarbonInterface|string $date, bool $createIfMissing = false): ?FinancialPeriod
    {
        $date = Carbon::parse($date)->startOfDay();

        $period = FinancialPeriod::containing($date)->first();

        if ($period || ! $createIfMissing) {
            return $period;
        }

        $start = $date->copy()->startOfMonth();
        $end   = $date->copy()->endOfMonth()->startOfDay();

        if (FinancialPeriod::overlapping($start, $end)->exists()) {
            throw new DomainException(
                "No period covers {$date->toFormattedDateString()}, and an existing custom period overlaps that month. Create a period manually."
            );
        }

        return FinancialPeriod::create([
            'name'      => $start->format('F Y'),
            'starts_on' => $start->toDateString(),
            'ends_on'   => $end->toDateString(),
            'status'    => FinancialPeriod::STATUS_OPEN,
        ]);
    }

    /** Period that a new ledger entry on $date may be posted into. */
    public function resolveForPosting(CarbonInterface|string $date): FinancialPeriod
    {
        $date = Carbon::parse($date)->startOfDay();

        $autoCreate = (bool) FinanceSetting::get('auto_create_periods', true);
        $period     = $this->forDate($date, $autoCreate);

        if (! $period) {
            throw new DomainException(
                "No financial period exists for {$date->toFormattedDateString()}. Create one first."
            );
        }

        if ($period->isClosed()) {
            throw new PeriodClosedException($period);
        }

        return $period;
    }

    public function create(string $name, CarbonInterface|string $startsOn, CarbonInterface|string $endsOn, ?string $notes = null): FinancialPeriod
    {
        $start = Carbon::parse($startsOn)->startOfDay();
        $end   = Carbon::parse($endsOn)->startOfDay();

        if ($end->lt($start)) {
            throw new DomainException('The end date cannot be before the start date.');
        }

        if (FinancialPeriod::overlapping($start, $end)->exists()) {
            throw new DomainException('This range overlaps an existing financial period.');
        }

        return FinancialPeriod::create([
            'name'      => $name,
            'starts_on' => $start->toDateString(),
            'ends_on'   => $end->toDateString(),
            'status'    => FinancialPeriod::STATUS_OPEN,
            'notes'     => $notes,
        ]);
    }

    /**
     * Lock a period. Later phases hook profit snapshots in here.
     */
    public function close(FinancialPeriod $period, ?User $by = null): FinancialPeriod
    {
        return DB::transaction(function () use ($period, $by) {
            $period = FinancialPeriod::whereKey($period->id)->lockForUpdate()->firstOrFail();

            if ($period->isClosed()) {
                return $period;
            }

            if ($period->ends_on->gt(Carbon::today())) {
                throw new DomainException('A period cannot be closed before its end date.');
            }

            $result = $this->profit->forPeriod($period);

            \App\Models\Finance\ProfitSnapshot::updateOrCreate(
                ['financial_period_id' => $period->id],
                [
                    'revenue'          => $result['revenue'],
                    'cogs'             => $result['cogs'],
                    'direct_expense'   => $result['direct_expense'],
                    'indirect_expense' => $result['indirect_expense'],
                    'gross_profit'     => $result['gross_profit'],
                    'net_profit'       => $result['net_profit'],
                    'by_product'       => $result['by_product']->all(),
                    'created_by'       => $by?->id ?? auth()->id(),
                ]
            );

            $period->update([
                'status'    => FinancialPeriod::STATUS_CLOSED,
                'closed_at' => now(),
                'closed_by' => $by?->id ?? auth()->id(),
            ]);

            return $period;
        });
    }

    public function reopen(FinancialPeriod $period, string $reason, ?User $by = null): FinancialPeriod
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw new DomainException('A reason is required to reopen a closed period.');
        }

        return DB::transaction(function () use ($period, $reason, $by) {
            $period = FinancialPeriod::whereKey($period->id)->lockForUpdate()->firstOrFail();

            if (! $period->isClosed()) {
                throw new DomainException('Only closed periods can be reopened.');
            }

            \App\Models\Finance\ProfitSnapshot::where('financial_period_id', $period->id)->delete();

            $period->update([
                'status'    => FinancialPeriod::STATUS_OPEN,
                'closed_at' => null,
                'closed_by' => null,
            ]);

            activity('finance')
                ->performedOn($period)
                ->causedBy($by ?? auth()->user())
                ->withProperties(['reason' => $reason])
                ->log('period_reopened');

            return $period;
        });
    }
}
