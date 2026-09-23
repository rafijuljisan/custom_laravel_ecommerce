<?php

namespace App\Livewire\Admin\Finance;

use App\Livewire\Concerns\AuthorizesFinance;
use App\Models\Finance\FinanceSetting;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.admin')]
#[Title('Finance Settings')]
class Settings extends Component
{
    use AuthorizesFinance;

    public string $currency_symbol            = '৳';
    public string $expense_approval_threshold = '0';
    public bool   $auto_create_periods        = true;
    public bool   $allow_negative_balance     = true;
    public bool   $allow_self_approval        = false;

    public ?string $orders_start_date = null;

    public function mount(): void
    {
        $this->authorizeFinance('finance_settings.view');

        $this->currency_symbol            = (string) FinanceSetting::get('currency_symbol', '৳');
        $this->expense_approval_threshold = (string) FinanceSetting::get('expense_approval_threshold', 5000);
        $this->auto_create_periods        = (bool) FinanceSetting::get('auto_create_periods', true);
        $this->allow_negative_balance     = (bool) FinanceSetting::get('allow_negative_balance', true);
        $this->allow_self_approval        = (bool) FinanceSetting::get('allow_self_approval', false);
        $this->orders_start_date          = FinanceSetting::get('orders_start_date') ?: null;
    }

    public function save(): void
    {
        $this->authorizeFinance('finance_settings.edit');

        $this->validate([
            'orders_start_date'          => ['nullable', 'date'],
            'currency_symbol'            => ['required', 'string', 'max:5'],
            'expense_approval_threshold' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'auto_create_periods'        => ['boolean'],
            'allow_negative_balance'     => ['boolean'],
            'allow_self_approval'        => ['boolean'],
        ]);

        FinanceSetting::put('currency_symbol', trim($this->currency_symbol));
        FinanceSetting::put('expense_approval_threshold', round((float) $this->expense_approval_threshold, 2));
        FinanceSetting::put('auto_create_periods', $this->auto_create_periods);
        FinanceSetting::put('allow_negative_balance', $this->allow_negative_balance);
        FinanceSetting::put('allow_self_approval', $this->allow_self_approval);
        FinanceSetting::put('orders_start_date', $this->orders_start_date ?: null);

        session()->flash('success', 'Finance settings saved.');
    }

    public function render()
    {
        return view('livewire.admin.finance.settings', [
            'canEdit' => auth()->user()->can('finance_settings.edit'),
        ]);
    }
}
