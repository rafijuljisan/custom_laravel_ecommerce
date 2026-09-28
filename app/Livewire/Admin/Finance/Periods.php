<?php

namespace App\Livewire\Admin\Finance;

use App\Livewire\Concerns\AuthorizesFinance;
use App\Models\Finance\FinancialPeriod;
use App\Models\Finance\LedgerEntry;
use App\Services\Finance\PeriodService;
use DomainException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
#[Title('Financial Periods')]
class Periods extends Component
{
    use AuthorizesFinance, WithPagination;
    use \App\Livewire\Concerns\WithPerPage;

    public bool    $showForm = false;
    public string  $name      = '';
    public ?string $starts_on = null;
    public ?string $ends_on   = null;
    public string  $notes     = '';

    public ?int   $reopeningId  = null;
    public string $reopenReason = '';

    public function mount(): void
    {
        $this->authorizeFinance('finance_periods.view');
    }

    // ── Create ────────────────────────────────────────────────

    public function startCreate(): void
    {
        $this->authorizeFinance('finance_periods.create');

        $this->resetForm();
        $this->showForm = true;
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    public function save(PeriodService $periods): void
    {
        $this->authorizeFinance('finance_periods.create');

        $this->validate([
            'name'      => ['required', 'string', 'max:100'],
            'starts_on' => ['required', 'date'],
            'ends_on'   => ['required', 'date', 'after_or_equal:starts_on'],
            'notes'     => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $periods->create($this->name, $this->starts_on, $this->ends_on, $this->notes ?: null);
        } catch (DomainException $e) {
            $this->addError('starts_on', $e->getMessage());
            return;
        }

        $this->resetForm();
        session()->flash('success', 'Period created.');
    }

    // ── Close / Reopen ────────────────────────────────────────

    public function close(int $id, PeriodService $periods): void
    {
        $this->authorizeFinance('finance_periods.close');

        try {
            $periods->close(FinancialPeriod::findOrFail($id), auth()->user());
        } catch (DomainException $e) {
            session()->flash('error', $e->getMessage());
            return;
        }

        session()->flash('success', 'Period closed and locked.');
    }

    public function startReopen(int $id): void
    {
        $this->authorizeFinance('finance_periods.reopen');

        $this->reopeningId  = $id;
        $this->reopenReason = '';
        $this->resetValidation();
    }

    public function cancelReopen(): void
    {
        $this->reopeningId  = null;
        $this->reopenReason = '';
        $this->resetValidation();
    }

    public function reopen(PeriodService $periods): void
    {
        $this->authorizeFinance('finance_periods.reopen');

        $this->validate([
            'reopenReason' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'reopenReason.required' => 'A reason is required to reopen a period.',
            'reopenReason.min'      => 'Please describe the reason in a few words.',
        ]);

        try {
            $periods->reopen(FinancialPeriod::findOrFail($this->reopeningId), $this->reopenReason, auth()->user());
        } catch (DomainException $e) {
            session()->flash('error', $e->getMessage());
            $this->cancelReopen();
            return;
        }

        $this->cancelReopen();
        session()->flash('success', 'Period reopened. The reason was saved in the activity log.');
    }

    // ── Helpers ───────────────────────────────────────────────

    private function resetForm(): void
    {
        $this->reset(['showForm', 'name', 'starts_on', 'ends_on', 'notes']);
        $this->resetValidation();
    }

    public function render()
    {
        $periods = FinancialPeriod::query()
            ->with('closedBy')
            ->orderByDesc('starts_on')
            ->paginate($this->perPage);

        $stats = LedgerEntry::query()
            ->whereIn('financial_period_id', $periods->getCollection()->pluck('id'))
            ->selectRaw("financial_period_id, pl_class, COUNT(*) AS entries,
                         SUM(CASE WHEN direction = 'in'  THEN amount ELSE 0 END) AS total_in,
                         SUM(CASE WHEN direction = 'out' THEN amount ELSE 0 END) AS total_out")
            ->groupBy('financial_period_id', 'pl_class')
            ->get()
            ->groupBy('financial_period_id');

        // Net result = sum of (in - out) over revenue, cogs and expense entries.
        // (Revenue: in-out. Costs reduce profit by out-in, which is the same as adding in-out.)
        $summary = [];
        foreach ($stats as $periodId => $rows) {
            $net = 0.0;
            foreach ($rows as $row) {
                if (in_array($row->pl_class, ['revenue', 'cogs', 'expense'], true)) {
                    $net += (float) $row->total_in - (float) $row->total_out;
                }
            }

            $summary[$periodId] = ['entries' => (int) $rows->sum('entries'), 'net' => round($net, 2)];
        }

        return view('livewire.admin.finance.periods', [
            'periods'      => $periods,
            'summary'      => $summary,
            'canSeeProfit' => auth()->user()->can('finance_sensitive.view_profit'),
            'symbol'       => \App\Models\Finance\FinanceSetting::get('currency_symbol', '৳'),
        ]);
    }
}
