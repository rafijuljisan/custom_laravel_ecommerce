<?php

namespace App\Livewire\Admin\Finance;

use App\Livewire\Concerns\AuthorizesFinance;
use App\Models\Finance\BusinessOwner;
use App\Services\Finance\OwnershipService;
use DomainException;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.admin')]
#[Title('Business Owners')]
class Owners extends Component
{
    use AuthorizesFinance;

    public bool $showForm  = false;
    public ?int $editingId = null;
    public string $name    = '';
    public string $phone   = '';
    public string $email   = '';
    public string $notes   = '';

    public bool   $showAllocate      = false;
    public ?string $allocation_date  = null;
    public array   $allocationLines  = [];
    public string  $allocation_notes = '';

    public function mount(): void
    {
        $this->authorizeFinance('finance_owners.view');
    }

    public function startCreate(): void
    {
        $this->authorizeFinance('finance_owners.create');
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $this->authorizeFinance('finance_owners.edit');

        $owner = BusinessOwner::findOrFail($id);
        $this->resetForm();
        $this->editingId = $owner->id;
        $this->name      = $owner->name;
        $this->phone     = (string) $owner->phone;
        $this->email     = (string) $owner->email;
        $this->notes     = (string) $owner->notes;
        $this->showForm  = true;
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->reset(['showForm', 'editingId', 'name', 'phone', 'email', 'notes']);
        $this->resetValidation();
    }

    public function save(): void
    {
        $this->authorizeFinance($this->editingId ? 'finance_owners.edit' : 'finance_owners.create');

        $this->validate([
            'name'  => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $payload = ['name' => trim($this->name), 'phone' => trim($this->phone) ?: null, 'email' => trim($this->email) ?: null, 'notes' => trim($this->notes) ?: null];

        if ($this->editingId) {
            BusinessOwner::findOrFail($this->editingId)->update($payload);
            $message = 'Owner updated.';
        } else {
            BusinessOwner::create($payload + ['is_active' => true]);
            $message = 'Owner added. Set the ownership split below to include them.';
        }

        $this->resetForm();
        session()->flash('success', $message);
    }

    public function archive(int $id): void
    {
        $this->authorizeFinance('finance_owners.archive');
        BusinessOwner::findOrFail($id)->update(['is_active' => false]);
        session()->flash('success', 'Owner archived. They can be removed from the ownership split separately.');
    }

    public function restore(int $id): void
    {
        $this->authorizeFinance('finance_owners.archive');
        BusinessOwner::findOrFail($id)->update(['is_active' => true]);
    }

    // ── Ownership split ───────────────────────────────────────

    public function startAllocate(OwnershipService $service): void
    {
        $this->authorizeFinance('finance_ownership.edit');

        $latest = $service->latest();

        $this->allocation_date  = now()->toDateString();
        $this->allocationLines  = $latest
            ? $latest->allocations->map(fn ($a) => ['business_owner_id' => (string) $a->business_owner_id, 'percentage' => (string) $a->percentage])->all()
            : [['business_owner_id' => '', 'percentage' => '100']];
        $this->allocation_notes = '';
        $this->showAllocate     = true;
        $this->resetValidation();
    }

    public function cancelAllocate(): void
    {
        $this->reset(['showAllocate', 'allocation_date', 'allocationLines', 'allocation_notes']);
        $this->resetValidation();
    }

    public function addAllocationLine(): void
    {
        $this->allocationLines[] = ['business_owner_id' => '', 'percentage' => ''];
    }

    public function removeAllocationLine(int $index): void
    {
        unset($this->allocationLines[$index]);
        $this->allocationLines = array_values($this->allocationLines);

        if (empty($this->allocationLines)) {
            $this->allocationLines = [['business_owner_id' => '', 'percentage' => '100']];
        }
    }

    public function getAllocationTotalProperty(): float
    {
        return round(collect($this->allocationLines)->sum(fn ($l) => (float) ($l['percentage'] ?: 0)), 2);
    }

    public function saveAllocation(OwnershipService $service): void
    {
        $this->authorizeFinance('finance_ownership.edit');

        $this->validate([
            'allocation_date'              => ['required', 'date'],
            'allocationLines'              => ['required', 'array', 'min:1', 'max:20'],
            'allocationLines.*.business_owner_id' => ['required', 'integer', Rule::exists('business_owners', 'id')->where('is_active', true)],
            'allocationLines.*.percentage' => ['required', 'numeric', 'min:0.01', 'max:100'],
        ], [
            'allocationLines.*.business_owner_id.required' => 'Select an owner on every line.',
        ]);

        try {
            $service->saveVersion($this->allocation_date, $this->allocationLines, auth()->user(), trim($this->allocation_notes) ?: null);
        } catch (DomainException $e) {
            $this->addError('allocationLines', $e->getMessage());
            return;
        }

        $this->cancelAllocate();
        session()->flash('success', 'Ownership split saved. Distributions dated on or after this date will use it.');
    }

    public function render(OwnershipService $service)
    {
        return view('livewire.admin.finance.owners', [
            'owners'    => BusinessOwner::orderByDesc('is_active')->orderBy('name')->get(),
            'activeOwners' => BusinessOwner::active()->orderBy('name')->get(),
            'history'   => \App\Models\Finance\OwnershipVersion::with('allocations.owner')->orderByDesc('effective_from')->get(),
            'latest'    => $service->latest(),
        ]);
    }
}
