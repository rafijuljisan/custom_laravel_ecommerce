<?php

namespace App\Services\Finance;

use App\Models\Finance\ProfitRuleVersion;
use App\Models\User;
use DomainException;
use Illuminate\Support\Carbon;

class ProfitRuleService
{
    public function saveVersion($effectiveFrom, float $reinvestment, float $reserve, float $distributable, ?User $by = null, ?string $notes = null): ProfitRuleVersion
    {
        $reinvestment  = round($reinvestment, 2);
        $reserve       = round($reserve, 2);
        $distributable = round($distributable, 2);

        if (min($reinvestment, $reserve, $distributable) < 0) {
            throw new DomainException('Percentages cannot be negative.');
        }

        $total = round($reinvestment + $reserve + $distributable, 2);

        if (abs($total - 100) > 0.05) {
            throw new DomainException('Reinvestment + Reserve + Distributable must add up to 100% (currently ' . number_format($total, 2) . '%).');
        }

        $date = Carbon::parse($effectiveFrom)->startOfDay();

        if (ProfitRuleVersion::where('effective_from', $date->toDateString())->exists()) {
            throw new DomainException('A profit rule already starts on this date.');
        }

        return ProfitRuleVersion::create([
            'effective_from'    => $date->toDateString(),
            'reinvestment_pct'  => $reinvestment,
            'reserve_pct'       => $reserve,
            'distributable_pct' => $distributable,
            'created_by'        => $by?->id,
            'notes'             => $notes,
        ]);
    }

    public function latest(): ?ProfitRuleVersion
    {
        return ProfitRuleVersion::orderByDesc('effective_from')->first();
    }

    public function forDate($date): ?ProfitRuleVersion
    {
        return ProfitRuleVersion::where('effective_from', '<=', Carbon::parse($date)->toDateString())
            ->orderByDesc('effective_from')
            ->first();
    }
}
