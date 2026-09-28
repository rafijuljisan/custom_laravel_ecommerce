<?php

namespace App\Livewire\Admin\Finance;

use App\Livewire\Concerns\AuthorizesFinance;
use App\Livewire\Concerns\LoadsFinanceOptions;
use App\Models\Finance\Expense;
use App\Models\Finance\ExpenseCategory;
use App\Models\Finance\FinanceSetting;
use App\Models\Finance\FinancialAccount;
use App\Models\Finance\Vendor;
use App\Services\Finance\ExpenseService;
use DomainException;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
#[Title('Expenses')]
class Expenses extends Component
{
    use AuthorizesFinance, LoadsFinanceOptions, WithFileUploads, WithPagination;
    use \App\Livewire\Concerns\WithPerPage;

    // ── Filters ───────────────────────────────────────────────
    #[Url(as: 'status')]
    public string  $status     = '';
    public ?string $dateFrom   = null;
    public ?string $dateTo     = null;
    public string  $categoryId = '';
    public string  $accountId  = '';
    public string  $vendorId   = '';
    public string  $search     = '';

    // ── Form ──────────────────────────────────────────────────
    public bool    $showForm  = false;
    public ?int    $editingId = null;

    public ?string $expense_date         = null;
    public string  $amount               = '';
    public string  $expense_category_id  = '';
    public string  $expense_type         = 'indirect';
    public string  $financial_account_id = '';
    public string  $product_id           = '';
    public string  $vendor_id            = '';
    public string  $reference_no         = '';
    public string  $description          = '';

    public $attachment                    = null;
    public bool    $removeAttachment      = false;
    public string  $existingAttachment    = '';

    // ── Modals ────────────────────────────────────────────────
    public ?int   $rejectingId = null;
    public string $rejectReason = '';
    public ?int   $voidingId   = null;
    public string $voidReason  = '';

    public function mount(): void
    {
        $this->authorizeFinance('finance_expenses.view');
    }

    public function updated($property): void
    {
        if (in_array($property, ['status', 'dateFrom', 'dateTo', 'categoryId', 'accountId', 'vendorId', 'search'], true)) {
            $this->resetPage();
        }
    }

    public function updatedExpenseCategoryId($value): void
    {
        $category = $value !== '' ? ExpenseCategory::find($value) : null;

        if ($category) {
            $this->expense_type = $category->default_expense_type;
        }
    }

    public function clearFilters(): void
    {
        $this->reset(['status', 'dateFrom', 'dateTo', 'categoryId', 'accountId', 'vendorId', 'search']);
        $this->resetPage();
    }

    // ── Create / Edit ─────────────────────────────────────────

    public function startCreate(): void
    {
        $this->authorizeFinance('finance_expenses.create');

        $this->resetForm();
        $this->expense_date = now()->toDateString();
        $this->showForm     = true;
    }

    public function edit(int $id): void
    {
        $this->authorizeFinance('finance_expenses.edit');

        $expense = Expense::findOrFail($id);

        if (! $expense->isPending()) {
            session()->flash('error', 'Only pending expenses can be edited.');
            return;
        }

        $this->resetForm();
        $this->editingId            = $expense->id;
        $this->expense_date         = $expense->expense_date->toDateString();
        $this->amount               = (string) $expense->amount;
        $this->expense_category_id  = (string) $expense->expense_category_id;
        $this->expense_type         = $expense->expense_type;
        $this->financial_account_id = (string) $expense->financial_account_id;
        $this->product_id           = (string) ($expense->product_id ?? '');
        $this->vendor_id            = (string) ($expense->vendor_id ?? '');
        $this->reference_no         = (string) $expense->reference_no;
        $this->description          = (string) $expense->description;
        $this->existingAttachment   = (string) $expense->attachment_name;
        $this->showForm             = true;
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    public function save(ExpenseService $service): void
    {
        $this->authorizeFinance($this->editingId ? 'finance_expenses.edit' : 'finance_expenses.create');

        $this->validate([
            'expense_date'         => ['required', 'date', 'before_or_equal:today'],
            'amount'               => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'expense_category_id'  => ['required', Rule::exists('expense_categories', 'id')->where('is_active', true)],
            'expense_type'         => ['required', Rule::in(array_keys(config('finance.expense_types')))],
            'financial_account_id' => ['required', Rule::exists('financial_accounts', 'id')->where('is_active', true)],
            'product_id'           => ['nullable', 'exists:products,id'],
            'vendor_id'            => ['nullable', Rule::exists('vendors', 'id')->where('is_active', true)],
            'reference_no'         => ['nullable', 'string', 'max:100'],
            'description'          => ['nullable', 'string', 'max:500'],
            'attachment'           => [
                'nullable', 'file',
                'max:' . config('finance.attachments.max_kb'),
                'mimes:' . implode(',', config('finance.attachments.mimes')),
            ],
        ]);

        $payload = [
            'expense_date'         => $this->expense_date,
            'amount'               => $this->amount,
            'expense_category_id'  => $this->expense_category_id,
            'expense_type'         => $this->expense_type,
            'financial_account_id' => $this->financial_account_id,
            'product_id'           => $this->product_id ?: null,
            'vendor_id'            => $this->vendor_id ?: null,
            'reference_no'         => trim($this->reference_no) ?: null,
            'description'          => trim($this->description) ?: null,
        ];

        $disk = config('finance.attachments.disk');
        $path = null;
        $name = null;

        if ($this->attachment) {
            $name = Str::limit($this->attachment->getClientOriginalName(), 150, '');
            $path = $this->attachment->store(config('finance.attachments.directory'), $disk);
        }

        try {
            if ($this->editingId) {
                $expense = $service->update(Expense::findOrFail($this->editingId), $payload, $path, $name, $this->removeAttachment);
                $message = 'Expense updated.';
            } else {
                $expense = $service->create($payload, auth()->user(), $path, $name);
                $message = $expense->isPending()
                    ? 'Expense submitted for approval.'
                    : 'Expense recorded and posted to the ledger.';
            }
        } catch (DomainException|InvalidArgumentException $e) {
            if ($path) {
                Storage::disk($disk)->delete($path); // don't leave an orphaned upload
            }

            session()->flash('error', $e->getMessage());
            return;
        }

        $this->resetForm();
        session()->flash('success', $message);
    }

    // ── Approval workflow ─────────────────────────────────────

    public function approve(int $id, ExpenseService $service): void
    {
        $this->authorizeFinance('finance_expenses.approve');

        try {
            $service->approve(Expense::findOrFail($id), auth()->user());
        } catch (DomainException|InvalidArgumentException $e) {
            session()->flash('error', $e->getMessage());
            return;
        }

        session()->flash('success', 'Expense approved and posted to the ledger.');
    }

    public function startReject(int $id): void
    {
        $this->authorizeFinance('finance_expenses.approve');

        $this->rejectingId  = $id;
        $this->rejectReason = '';
        $this->resetValidation();
    }

    public function cancelReject(): void
    {
        $this->rejectingId  = null;
        $this->rejectReason = '';
        $this->resetValidation();
    }

    public function confirmReject(ExpenseService $service): void
    {
        $this->authorizeFinance('finance_expenses.approve');

        $this->validate(['rejectReason' => ['required', 'string', 'min:5', 'max:400']], [
            'rejectReason.required' => 'A reason is required to reject an expense.',
            'rejectReason.min'      => 'Please describe the reason in a few words.',
        ]);

        try {
            $service->reject(Expense::findOrFail($this->rejectingId), auth()->user(), $this->rejectReason);
        } catch (DomainException $e) {
            session()->flash('error', $e->getMessage());
            $this->cancelReject();
            return;
        }

        $this->cancelReject();
        session()->flash('success', 'Expense rejected.');
    }

    public function cancelExpense(int $id, ExpenseService $service): void
    {
        $this->authorizeFinance('finance_expenses.edit');

        try {
            $service->cancel(Expense::findOrFail($id), auth()->user());
        } catch (DomainException $e) {
            session()->flash('error', $e->getMessage());
            return;
        }

        session()->flash('success', 'Expense cancelled.');
    }

    // ── Void (paid expenses) ──────────────────────────────────

    public function startVoid(int $id): void
    {
        $this->authorizeFinance('finance_expenses.void');

        $this->voidingId  = $id;
        $this->voidReason = '';
        $this->resetValidation();
    }

    public function cancelVoid(): void
    {
        $this->voidingId  = null;
        $this->voidReason = '';
        $this->resetValidation();
    }

    public function confirmVoid(ExpenseService $service): void
    {
        $this->authorizeFinance('finance_expenses.void');

        $this->validate(['voidReason' => ['required', 'string', 'min:5', 'max:400']], [
            'voidReason.required' => 'A reason is required to void an expense.',
            'voidReason.min'      => 'Please describe the reason in a few words.',
        ]);

        try {
            $service->void(Expense::findOrFail($this->voidingId), auth()->user(), $this->voidReason);
        } catch (DomainException|InvalidArgumentException $e) {
            $this->addError('voidReason', $e->getMessage());
            return;
        }

        $this->cancelVoid();
        session()->flash('success', 'Expense voided. The money was returned to the account through a reversal entry.');
    }

    // ── Helpers ───────────────────────────────────────────────

    private function resetForm(): void
    {
        $this->reset([
            'showForm', 'editingId', 'expense_date', 'amount', 'expense_category_id', 'expense_type',
            'financial_account_id', 'product_id', 'vendor_id', 'reference_no', 'description',
            'attachment', 'removeAttachment', 'existingAttachment',
        ]);
        $this->resetValidation();
    }

    public function render()
    {
        $base = Expense::query()
            ->when($this->status !== '', fn ($q) => $q->where('status', $this->status))
            ->when($this->dateFrom, fn ($q, $v) => $q->whereDate('expense_date', '>=', $v))
            ->when($this->dateTo, fn ($q, $v) => $q->whereDate('expense_date', '<=', $v))
            ->when($this->categoryId !== '', fn ($q) => $q->where('expense_category_id', (int) $this->categoryId))
            ->when($this->accountId !== '', fn ($q) => $q->where('financial_account_id', (int) $this->accountId))
            ->when($this->vendorId !== '', fn ($q) => $q->where('vendor_id', (int) $this->vendorId))
            ->when($this->search !== '', function ($q) {
                $term = '%' . str_replace(['%', '_'], ['\%', '\_'], $this->search) . '%';
                $q->where(fn ($qq) => $qq->where('description', 'like', $term)->orWhere('reference_no', 'like', $term));
            });

        $paidTotal = (float) (clone $base)->where('status', Expense::STATUS_PAID)->sum('amount');

        $expenses = $base
            ->with(['category.parent', 'account', 'vendor', 'product', 'creator', 'decider'])
            ->orderByDesc('expense_date')
            ->orderByDesc('id')
            ->paginate($this->perPage);

        $pending = Expense::pending();

        return view('livewire.admin.finance.expenses', [
            'expenses'          => $expenses,
            'paidTotal'         => $paidTotal,
            'pendingCount'      => (clone $pending)->count(),
            'pendingTotal'      => (float) (clone $pending)->sum('amount'),
            'categoryOptions'   => $this->expenseCategoryOptions(),
            'productOptions'    => $this->productOptions(),
            'accounts'          => FinancialAccount::orderBy('name')->get(['id', 'name', 'is_active']),
            'vendors'           => Vendor::orderBy('name')->get(['id', 'name', 'is_active']),
            'voidingExpense'    => $this->voidingId ? Expense::find($this->voidingId) : null,
            'allowSelfApproval' => (bool) FinanceSetting::get('allow_self_approval', false),
            'threshold'         => (float) FinanceSetting::get('expense_approval_threshold', 5000),
            'symbol'            => FinanceSetting::get('currency_symbol', '৳'),
        ]);
    }
}
