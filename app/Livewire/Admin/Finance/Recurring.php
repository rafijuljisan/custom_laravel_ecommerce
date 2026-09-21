<?php

namespace App\Livewire\Admin\Finance;

use App\Livewire\Concerns\AuthorizesFinance;
use App\Livewire\Concerns\LoadsFinanceOptions;
use App\Models\Finance\ExpenseCategory;
use App\Models\Finance\FinanceSetting;
use App\Models\Finance\FinancialAccount;
use App\Models\Finance\RecurringExpense;
use App\Models\Finance\Vendor;
use App\Services\Finance\RecurringExpenseService;
use InvalidArgumentException;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.admin')]
#[Title('Recurring Expenses')]
class Recurring extends Component
{
    use AuthorizesFinance, LoadsFinanceOptions;

    public bool $showForm  = false;
    public ?int $editingId = null;
    public bool $hasHistory = false; // true once occurrences exist: start date & frequency lock

    public string  $name                 = '';
    public string  $vendor_id            = '';
    public string  $expense_category_id  = '';
    public string  $expense_type         = 'indirect';
    public string  $financial_account_id = '';
    public string  $product_id           = '';
    public string  $amount               = '';
    public string  $frequency            = 'monthly';
    public ?string $start_date           = null;
    public ?string $end_date             = null;
    public string  $description          = '';

    public function mount(): void
    {
        $this->authorizeFinance('finance_recurring.view');
    }

    public function updatedExpenseCategoryId($value): void
    {
        $category = $value !== '' ? ExpenseCategory::find($value) : null;

        if ($category) {
            $this->expense_type = $category->default_expense_type;
        }
    }

    public function startCreate(): void
    {
        $this->authorizeFinance('finance_recurring.create');

        $this->resetForm();
        $this->start_date = now()->toDateString();
        $this->showForm   = true;
    }

    public function edit(int $id): void
    {
        $this->authorizeFinance('finance_recurring.edit');

        $t = RecurringExpense::findOrFail($id);

        $this->resetForm();
        $this->editingId            = $t->id;
        $this->hasHistory           = $t->occurrences_generated > 0;
        $this->name                 = $t->name;
        $this->vendor_id            = (string) ($t->vendor_id ?? '');
        $this->expense_category_id  = (string) $t->expense_category_id;
        $this->expense_type         = $t->expense_type;
        $this->financial_account_id = (string) $t->financial_account_id;
        $this->product_id           = (string) ($t->product_id ?? '');
        $this->amount               = (string) $t->amount;
        $this->frequency            = $t->frequency;
        $this->start_date           = $t->start_date->toDateString();
        $this->end_date             = $t->end_date?->toDateString();
        $this->description          = (string) $t->description;
        $this->showForm             = true;
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    public function save(): void
    {
        $this->authorizeFinance($this->editingId ? 'finance_recurring.edit' : 'finance_recurring.create');

        $this->validate([
            'name'                 => ['required', 'string', 'max:150'],
            'vendor_id'            => ['nullable', Rule::exists('vendors', 'id')->where('is_active', true)],
            'expense_category_id'  => ['required', Rule::exists('expense_categories', 'id')->where('is_active', true)],
            'expense_type'         => ['required', Rule::in(array_keys(config('finance.expense_types')))],
            'financial_account_id' => ['required', Rule::exists('financial_accounts', 'id')->where('is_active', true)],
            'product_id'           => ['nullable', 'exists:products,id'],
            'amount'               => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'frequency'            => ['required', Rule::in(array_keys(config('finance.recurring_frequencies')))],
            'start_date'           => ['required', 'date'],
            'end_date'             => ['nullable', 'date', 'after_or_equal:start_date'],
            'description'          => ['nullable', 'string', 'max:500'],
        ]);

        $payload = [
            'name'                 => trim($this->name),
            'vendor_id'            => $this->vendor_id ?: null,
            'expense_category_id'  => (int) $this->expense_category_id,
            'expense_type'         => $this->expense_type,
            'financial_account_id' => (int) $this->financial_account_id,
            'product_id'           => $this->product_id ?: null,
            'amount'               => round((float) $this->amount, 2),
            'end_date'             => $this->end_date ?: null,
            'description'          => trim($this->description) ?: null,
        ];

        try {
            if ($this->editingId) {
                $template = RecurringExpense::findOrFail($this->editingId);
                $template->fill($payload);

                if ($template->occurrences_generated === 0) {
                    $template->frequency  = $this->frequency;
                    $template->start_date = $this->start_date;
                }

                $template->next_due_date = $template->computeNextDueDate();
                $template->save();
                $message = 'Recurring expense updated. Changes apply to future occurrences only.';
            } else {
                $template = new RecurringExpense($payload + [
                    'frequency'             => $this->frequency,
                    'start_date'            => $this->start_date,
                    'occurrences_generated' => 0,
                    'is_active'             => true,
                    'created_by'            => auth()->id(),
                ]);
                $template->next_due_date = $template->computeNextDueDate();
                $template->save();
                $message = 'Recurring expense created.';
            }
        } catch (InvalidArgumentException $e) {
            session()->flash('error', $e->getMessage());
            return;
        }

        $this->resetForm();
        session()->flash('success', $message);
    }

    public function togglePause(int $id, RecurringExpenseService $service): void
    {
        $this->authorizeFinance('finance_recurring.edit');

        $template = RecurringExpense::findOrFail($id);

        if ($template->is_active) {
            $template->update(['is_active' => false]);
            session()->flash('success', 'Paused. Nothing will be generated until you resume it.');
            return;
        }

        $service->resume($template);
        session()->flash('success', 'Resumed. Occurrences missed while paused were skipped.');
    }

    public function generateNow(RecurringExpenseService $service): void
    {
        $this->authorizeFinance('finance_recurring.edit');

        $count = $service->generateDue();

        session()->flash('success', $count > 0
            ? "{$count} pending expense(s) generated. Review them in Expenses."
            : 'Nothing is due right now.');
    }

    private function resetForm(): void
    {
        $this->reset([
            'showForm', 'editingId', 'hasHistory', 'name', 'vendor_id', 'expense_category_id', 'expense_type',
            'financial_account_id', 'product_id', 'amount', 'frequency', 'start_date', 'end_date', 'description',
        ]);
        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.admin.finance.recurring', [
            'templates'       => RecurringExpense::with(['category.parent', 'account', 'vendor'])
                ->orderByDesc('is_active')
                ->orderBy('next_due_date')
                ->get(),
            'categoryOptions' => $this->expenseCategoryOptions(),
            'productOptions'  => $this->productOptions(),
            'accounts'        => FinancialAccount::active()->orderBy('name')->get(['id', 'name']),
            'vendors'         => Vendor::active()->orderBy('name')->get(['id', 'name']),
            'symbol'          => FinanceSetting::get('currency_symbol', '৳'),
        ]);
    }
}
