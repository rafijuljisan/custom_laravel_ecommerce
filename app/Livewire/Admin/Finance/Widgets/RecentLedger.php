<?php

namespace App\Livewire\Admin\Finance\Widgets;

use App\Livewire\Concerns\AuthorizesFinance;
use App\Models\Finance\FinanceSetting;
use App\Models\Finance\LedgerEntry;
use Livewire\Component;

class RecentLedger extends Component
{
    use AuthorizesFinance;

    public function mount(): void
    {
        $this->authorizeFinance('finance_ledger.view');
    }

    public function render()
    {
        return view('livewire.admin.finance.widgets.recent-ledger', [
            'entries' => LedgerEntry::with('account')->latest('id')->take(8)->get(),
            'symbol'  => FinanceSetting::get('currency_symbol', '৳'),
        ]);
    }
}
