<?php

namespace App\Livewire\Admin\Finance\Widgets;

use App\Livewire\Concerns\AuthorizesFinance;
use App\Models\Finance\FinanceSetting;
use App\Models\Finance\RecurringExpense;
use Livewire\Component;

class UpcomingRecurring extends Component
{
    use AuthorizesFinance;

    public function mount(): void
    {
        $this->authorizeFinance('finance_recurring.view');
    }

    public function render()
    {
        return view('livewire.admin.finance.widgets.upcoming-recurring', [
            'items'  => RecurringExpense::where('is_active', true)
                ->whereNotNull('next_due_date')
                ->orderBy('next_due_date')
                ->take(5)
                ->get(),
            'symbol' => FinanceSetting::get('currency_symbol', '৳'),
        ]);
    }
}
