<?php

namespace App\Livewire\Admin\Finance\Widgets;

use App\Livewire\Concerns\AuthorizesFinance;
use App\Models\Finance\FinanceSetting;
use App\Models\Finance\OrderFinance;
use Livewire\Component;

class PendingReturns extends Component
{
    use AuthorizesFinance;

    public function mount(): void
    {
        $this->authorizeFinance('finance_returns.view');
    }

    public function render()
    {
        $finances = OrderFinance::where('status', OrderFinance::STATUS_RETURN_PENDING)->with('items')->get();

        return view('livewire.admin.finance.widgets.pending-returns', [
            'orders'  => $finances->count(),
            'units'   => (int) $finances->sum(fn ($f) => $f->items->sum(fn ($i) => $i->pendingUnits())),
            'value'   => (float) $finances->sum(fn ($f) => $f->items->sum(fn ($i) => $i->pendingUnits() * (float) $i->unit_cost)),
            'issues'  => OrderFinance::where(fn ($q) => $q->where('status', OrderFinance::STATUS_ERROR)->orWhereNotNull('attention_note'))->count(),
            'canCost' => auth()->user()->can('finance_sensitive.view_cost'),
            'symbol'  => FinanceSetting::get('currency_symbol', '৳'),
        ]);
    }
}
