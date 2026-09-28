<?php

namespace App\Livewire\Admin\Finance;

use App\Livewire\Concerns\AuthorizesFinance;
use App\Models\Finance\FinanceSetting;
use App\Models\Finance\OrderFinance;
use App\Services\Finance\OrderCostingService;
use DomainException;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
#[Title('Returns')]
class Returns extends Component
{
    use AuthorizesFinance, WithPagination;
    use \App\Livewire\Concerns\WithPerPage;

    public ?int  $processingId = null;
    public array $decisions    = [];

    public function mount(): void
    {
        $this->authorizeFinance('finance_returns.view');
    }

    public function startProcess(int $id): void
    {
        $this->authorizeFinance('finance_returns.process');

        $finance = OrderFinance::with('items')->findOrFail($id);

        if ($finance->status !== OrderFinance::STATUS_RETURN_PENDING) {
            session()->flash('error', 'This order has no returns waiting for a decision.');
            return;
        }

        $this->decisions = [];

        foreach ($finance->items as $item) {
            if ($item->pendingUnits() > 0) {
                $this->decisions[$item->id] = ['restock' => (string) $item->pendingUnits(), 'damaged' => '0'];
            }
        }

        $this->processingId = $finance->id;
        $this->resetValidation();
    }

    public function cancelProcess(): void
    {
        $this->reset(['processingId', 'decisions']);
        $this->resetValidation();
    }

    public function saveReturn(OrderCostingService $service): void
    {
        $this->authorizeFinance('finance_returns.process');

        $this->validate([
            'decisions.*.restock' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'decisions.*.damaged' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ]);

        try {
            $service->processReturn(OrderFinance::findOrFail($this->processingId), $this->decisions, auth()->user());
        } catch (DomainException|InvalidArgumentException $e) {
            $this->addError('decisions', $e->getMessage());
            return;
        }

        $this->cancelProcess();
        session()->flash('success', 'Return processed. Restocked units are back in inventory, and damaged units were written off.');
    }

    /** One click: everything that came back is good. */
    public function restockAll(int $id, OrderCostingService $service): void
    {
        $this->authorizeFinance('finance_returns.process');

        $finance   = OrderFinance::with('items')->findOrFail($id);
        $decisions = [];

        foreach ($finance->items as $item) {
            if ($item->pendingUnits() > 0) {
                $decisions[$item->id] = ['restock' => $item->pendingUnits(), 'damaged' => 0];
            }
        }

        try {
            $service->processReturn($finance, $decisions, auth()->user());
        } catch (DomainException|InvalidArgumentException $e) {
            session()->flash('error', $e->getMessage());
            return;
        }

        session()->flash('success', 'Everything was returned to stock.');
    }

    public function retry(int $id, OrderCostingService $service): void
    {
        $this->authorizeFinance('finance_returns.process');

        try {
            $service->retry(OrderFinance::findOrFail($id));
        } catch (DomainException|InvalidArgumentException|\Throwable $e) {
            session()->flash('error', $e->getMessage());
            return;
        }

        session()->flash('success', 'Costing completed.');
    }

    public function dismissNote(int $id): void
    {
        $this->authorizeFinance('finance_returns.process');

        OrderFinance::findOrFail($id)->update(['attention_note' => null]);
    }

    public function render()
    {
        $pending = OrderFinance::query()
            ->where('status', OrderFinance::STATUS_RETURN_PENDING)
            ->with(['order', 'items'])
            ->orderBy('updated_at')
            ->paginate($this->perPage);

        $issues = OrderFinance::query()
            ->where(fn ($q) => $q->where('status', OrderFinance::STATUS_ERROR)->orWhereNotNull('attention_note'))
            ->with('order')
            ->orderByDesc('updated_at')
            ->limit(30)
            ->get();

        return view('livewire.admin.finance.returns', [
            'pending'    => $pending,
            'issues'     => $issues,
            'processing' => $this->processingId ? OrderFinance::with(['order', 'items'])->find($this->processingId) : null,
            'canCost'    => auth()->user()->can('finance_sensitive.view_cost'),
            'symbol'     => FinanceSetting::get('currency_symbol', '৳'),
        ]);
    }
}
