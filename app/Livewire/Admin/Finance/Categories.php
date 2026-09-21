<?php

namespace App\Livewire\Admin\Finance;

use App\Livewire\Concerns\AuthorizesFinance;
use App\Models\Finance\ExpenseCategory;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.admin')]
#[Title('Expense Categories')]
class Categories extends Component
{
    use AuthorizesFinance;

    public bool $showForm     = false;
    public bool $showArchived = false;
    public ?int $editingId    = null;

    public string $name                 = '';
    public string $parent_id            = '';
    public string $default_expense_type = 'indirect';
    public        $sort_order           = 0;

    public function mount(): void
    {
        $this->authorizeFinance('finance_categories.view');
    }

    // ── Form ──────────────────────────────────────────────────

    public function startCreate(?int $parentId = null): void
    {
        $this->authorizeFinance('finance_categories.create');

        $this->resetForm();

        if ($parentId) {
            $parent = ExpenseCategory::roots()->active()->find($parentId);

            if ($parent) {
                $this->parent_id            = (string) $parent->id;
                $this->default_expense_type = $parent->default_expense_type;
            }
        }

        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $this->authorizeFinance('finance_categories.edit');

        $category = ExpenseCategory::findOrFail($id);

        $this->resetForm();
        $this->editingId            = $category->id;
        $this->name                 = $category->name;
        $this->parent_id            = (string) ($category->parent_id ?? '');
        $this->default_expense_type = $category->default_expense_type;
        $this->sort_order           = $category->sort_order;
        $this->showForm             = true;
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    public function save(): void
    {
        $this->authorizeFinance($this->editingId ? 'finance_categories.edit' : 'finance_categories.create');

        $this->validate([
            'name'                 => ['required', 'string', 'max:100'],
            'default_expense_type' => ['required', Rule::in(array_keys(config('finance.expense_types')))],
            'sort_order'           => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);

        $name     = trim($this->name);
        $parentId = $this->parent_id === '' ? null : (int) $this->parent_id;
        $parent   = null;

        if ($parentId) {
            $parent = ExpenseCategory::find($parentId);

            if (! $parent || $parent->parent_id !== null) {
                $this->addError('parent_id', 'Choose a top-level category as the parent.');
                return;
            }

            if (! $parent->is_active) {
                $this->addError('parent_id', 'The parent category is archived.');
                return;
            }

            if ($this->editingId && $parent->id === $this->editingId) {
                $this->addError('parent_id', 'A category cannot be its own parent.');
                return;
            }

            if ($this->editingId && ExpenseCategory::where('parent_id', $this->editingId)->exists()) {
                $this->addError('parent_id', 'This category has sub-categories, so it must stay top-level.');
                return;
            }
        }

        $duplicate = ExpenseCategory::query()
            ->where('parent_id', $parentId)
            ->where('name', $name)
            ->when($this->editingId, fn ($q) => $q->where('id', '!=', $this->editingId))
            ->exists();

        if ($duplicate) {
            $this->addError('name', 'A category with this name already exists here.');
            return;
        }

        $payload = [
            'name'                 => $name,
            'parent_id'            => $parentId,
            'default_expense_type' => $this->default_expense_type,
            'sort_order'           => (int) $this->sort_order,
        ];

        if ($this->editingId) {
            // Slug is intentionally kept stable when renaming.
            ExpenseCategory::findOrFail($this->editingId)->update($payload);
            $message = 'Category updated.';
        } else {
            ExpenseCategory::create($payload + [
                'slug'      => $this->uniqueSlug($parent ? "{$parent->slug}-{$name}" : $name),
                'is_active' => true,
            ]);
            $message = 'Category created.';
        }

        $this->resetForm();
        session()->flash('success', $message);
    }

    // ── Archive / Restore ─────────────────────────────────────

    public function archive(int $id): void
    {
        $this->authorizeFinance('finance_categories.archive');

        $category = ExpenseCategory::findOrFail($id);

        if ($category->is_system) {
            session()->flash('error', 'System categories cannot be archived.');
            return;
        }

        if ($category->children()->where('is_active', true)->exists()) {
            session()->flash('error', 'Archive its sub-categories first.');
            return;
        }

        $category->update(['is_active' => false]);
        session()->flash('success', 'Category archived.');
    }

    public function restore(int $id): void
    {
        $this->authorizeFinance('finance_categories.archive');

        $category = ExpenseCategory::with('parent')->findOrFail($id);

        if ($category->parent && ! $category->parent->is_active) {
            session()->flash('error', 'Restore the parent category first.');
            return;
        }

        $category->update(['is_active' => true]);
        session()->flash('success', 'Category restored.');
    }

    // ── Helpers ───────────────────────────────────────────────

    private function uniqueSlug(string $base): string
    {
        $slug = Str::slug($base) ?: 'category';
        $candidate = $slug;
        $i = 2;

        while (ExpenseCategory::where('slug', $candidate)->exists()) {
            $candidate = "{$slug}-{$i}";
            $i++;
        }

        return $candidate;
    }

    private function resetForm(): void
    {
        $this->reset(['showForm', 'editingId', 'name', 'parent_id', 'default_expense_type', 'sort_order']);
        $this->resetValidation();
    }

    public function render()
    {
        $roots = ExpenseCategory::query()
            ->roots()
            ->when(! $this->showArchived, fn ($q) => $q->active())
            ->with(['children' => fn ($q) => $q->when(! $this->showArchived, fn ($qq) => $qq->where('is_active', true))])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $parentOptions = ExpenseCategory::roots()
            ->active()
            ->when($this->editingId, fn ($q) => $q->where('id', '!=', $this->editingId))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('livewire.admin.finance.categories', [
            'roots'              => $roots,
            'parentOptions'      => $parentOptions,
            'editingHasChildren' => $this->editingId
                ? ExpenseCategory::where('parent_id', $this->editingId)->exists()
                : false,
        ]);
    }
}
