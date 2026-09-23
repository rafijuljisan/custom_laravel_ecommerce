<?php

namespace App\Services\Finance;

use App\Models\Finance\PiProfitRule;
use App\Models\User;
use DomainException;
use Illuminate\Support\Carbon;

class InvestmentProfitRuleService
{
    public function saveVersion(int $productId, array $data, ?User $by = null): PiProfitRule
    {
        $date = Carbon::parse($data['effective_from'] ?? now())->startOfDay();

        if (! array_key_exists($data['basis'] ?? '', config('finance.investment_basis'))) {
            throw new DomainException('Choose a valid basis.');
        }

        if (! array_key_exists($data['model'] ?? '', config('finance.investment_models'))) {
            throw new DomainException('Choose a valid profit-sharing model.');
        }

        if (! array_key_exists($data['capital_return_mode'] ?? '', config('finance.capital_return_modes'))) {
            throw new DomainException('Choose a valid capital return mode.');
        }

        $fixedPct = round((float) ($data['fixed_deduction_pct'] ?? 0), 2);

        if ($fixedPct < 0 || $fixedPct > 100) {
            throw new DomainException('The fixed deduction must be between 0 and 100%.');
        }

        if (PiProfitRule::where('product_id', $productId)->where('effective_from', $date->toDateString())->exists()) {
            throw new DomainException('A profit rule already starts on this date for this product.');
        }

        return PiProfitRule::create([
            'product_id'           => $productId,
            'effective_from'       => $date->toDateString(),
            'basis'                => $data['basis'],
            'loss_sharing'         => (bool) ($data['loss_sharing'] ?? false),
            'model'                => $data['model'],
            'fixed_deduction_pct'  => $fixedPct,
            'capital_return_mode'  => $data['capital_return_mode'],
            'notes'                => $data['notes'] ?? null,
            'created_by'           => $by?->id,
        ]);
    }

    public function latest(int $productId): ?PiProfitRule
    {
        return PiProfitRule::where('product_id', $productId)->orderByDesc('effective_from')->first();
    }

    public function forDate(int $productId, $date): ?PiProfitRule
    {
        return PiProfitRule::where('product_id', $productId)
            ->where('effective_from', '<=', Carbon::parse($date)->toDateString())
            ->orderByDesc('effective_from')
            ->first();
    }
}
