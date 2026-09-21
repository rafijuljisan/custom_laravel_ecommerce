<?php

namespace App\Livewire\Admin\Finance\Widgets;

use App\Livewire\Concerns\AuthorizesFinance;
use App\Models\Finance\Expense;
use App\Models\Finance\FinanceSetting;
use Livewire\Component;

class PendingApprovals extends Component
{
    use AuthorizesFinance;

    public function mount(): void
    {
        $this->authorizeFinance('finance_expenses.approve');
    }

    public function render()
    {
        return view('livewire.admin.finance.widgets.pending-approvals', [
            'count'  => Expense::pending()->count(),
            'total'  => (float) Expense::pending()->sum('amount'),
            'recent' => Expense::pending()->with(['category', 'creator'])->orderBy('expense_date')->take(5)->get(),
            'symbol' => FinanceSetting::get('currency_symbol', '৳'),
        ]);
    }
}
