<?php

namespace App\Livewire\Admin\Finance\Widgets;

use App\Livewire\Concerns\AuthorizesFinance;
use App\Models\Finance\FinanceSetting;
use App\Models\Finance\OwnerWithdrawal;
use App\Models\Finance\ProfitDistributionItem;
use App\Services\Finance\OwnershipService;
use Livewire\Component;

class OwnerSummary extends Component
{
    use AuthorizesFinance;

    public function mount(): void
    {
        $this->authorizeFinance('finance_owners.view');
    }

    public function render(OwnershipService $service)
    {
        $latest = $service->latest();

        $distributed = ProfitDistributionItem::whereHas('distribution', fn ($q) => $q->where('status', 'posted'))
            ->selectRaw('business_owner_id, SUM(amount) AS total')->groupBy('business_owner_id')->pluck('total', 'business_owner_id');

        $withdrawn = OwnerWithdrawal::where('status', 'posted')
            ->selectRaw('business_owner_id, SUM(amount) AS total')->groupBy('business_owner_id')->pluck('total', 'business_owner_id');

        $rows = $latest
            ? $latest->allocations->map(fn ($a) => [
                'name'       => $a->owner?->name,
                'percentage' => (float) $a->percentage,
                'distributed' => (float) ($distributed[$a->business_owner_id] ?? 0),
                'withdrawn'   => (float) ($withdrawn[$a->business_owner_id] ?? 0),
            ])
            : collect();

        return view('livewire.admin.finance.widgets.owner-summary', [
            'rows'   => $rows,
            'symbol' => FinanceSetting::get('currency_symbol', '৳'),
        ]);
    }
}
