<?php

namespace App\Livewire\Admin\Finance\Widgets;

use App\Livewire\Concerns\AuthorizesFinance;
use App\Models\Finance\FinanceSetting;
use App\Models\Finance\FinancialAccount;
use App\Services\Finance\LedgerService;
use Livewire\Component;

class CashBalances extends Component
{
    use AuthorizesFinance;

    public function mount(): void
    {
        $this->authorizeFinance('finance_accounts.view');
    }

    public function render()
    {
        $balances = app(LedgerService::class)->accountBalances();

        $rows = FinancialAccount::active()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(fn ($account) => [
                'name'    => $account->name,
                'type'    => $account->type_label,
                'balance' => (float) ($balances[$account->id] ?? 0),
            ]);

        return view('livewire.admin.finance.widgets.cash-balances', [
            'rows'   => $rows,
            'total'  => round($rows->sum('balance'), 2),
            'symbol' => FinanceSetting::get('currency_symbol', '৳'),
        ]);
    }
}
