<?php

namespace App\Livewire\Admin\Finance\Widgets;

use App\Livewire\Concerns\AuthorizesFinance;
use App\Models\Finance\FinanceSetting;
use App\Models\Finance\MarketingSpend;
use Illuminate\Support\Carbon;
use Livewire\Component;

class MarketingSpendSummary extends Component
{
    use AuthorizesFinance;

    public function mount(): void
    {
        $this->authorizeFinance('finance_marketing.view');
    }

    public function render()
    {
        $start = Carbon::now()->startOfMonth();

        $rows = MarketingSpend::query()
            ->where('status', MarketingSpend::STATUS_POSTED)
            ->where('spend_date', '>=', $start)
            ->with('campaign.platform')
            ->get()
            ->groupBy(fn ($s) => $s->campaign?->platform?->name ?? 'Other')
            ->map(fn ($group) => $group->sum('amount'))
            ->sortDesc();

        return view('livewire.admin.finance.widgets.marketing-spend-summary', [
            'rows'   => $rows,
            'total'  => (float) $rows->sum(),
            'symbol' => FinanceSetting::get('currency_symbol', '৳'),
        ]);
    }
}
