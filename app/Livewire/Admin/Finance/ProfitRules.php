<?php

namespace App\Livewire\Admin\Finance;

use App\Livewire\Concerns\AuthorizesFinance;
use App\Models\Finance\ProfitRuleVersion;
use App\Services\Finance\ProfitRuleService;
use DomainException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.admin')]
#[Title('Profit Rules')]
class ProfitRules extends Component
{
    use AuthorizesFinance;

    public bool    $showForm      = false;
    public ?string $effective_from = null;
    public string  $reinvestment_pct = '30';
    public string  $reserve_pct      = '10';
    public string  $distributable_pct = '60';
    public string  $notes           = '';

    public function mount(): void
    {
        $this->authorizeFinance('finance_profit_rules.view');
    }

    public function updated($property): void
    {
        // Keep the three always adding to 100: adjusting one nudges "distributable" to absorb the difference.
        if (in_array($property, ['reinvestment_pct', 'reserve_pct'], true)) {
            $remainder = 100 - (float) ($this->reinvestment_pct ?: 0) - (float) ($this->reserve_pct ?: 0);
            $this->distributable_pct = (string) round($remainder, 2);
        }
    }

    public function startCreate(): void
    {
        $this->authorizeFinance('finance_profit_rules.edit');
        $this->effective_from = now()->toDateString();
        $this->notes           = '';
        $this->showForm        = true;
        $this->resetValidation();
    }

    public function cancel(): void
    {
        $this->showForm = false;
        $this->resetValidation();
    }

    public function save(ProfitRuleService $service): void
    {
        $this->authorizeFinance('finance_profit_rules.edit');

        $this->validate([
            'effective_from'     => ['required', 'date'],
            'reinvestment_pct'   => ['required', 'numeric', 'min:0', 'max:100'],
            'reserve_pct'        => ['required', 'numeric', 'min:0', 'max:100'],
            'distributable_pct'  => ['required', 'numeric', 'min:0', 'max:100'],
            'notes'              => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $service->saveVersion(
                $this->effective_from,
                (float) $this->reinvestment_pct,
                (float) $this->reserve_pct,
                (float) $this->distributable_pct,
                auth()->user(),
                trim($this->notes) ?: null
            );
        } catch (DomainException $e) {
            $this->addError('distributable_pct', $e->getMessage());
            return;
        }

        $this->showForm = false;
        session()->flash('success', 'Profit rule saved.');
    }

    public function render()
    {
        return view('livewire.admin.finance.profit-rules', [
            'history' => ProfitRuleVersion::orderByDesc('effective_from')->get(),
        ]);
    }
}
