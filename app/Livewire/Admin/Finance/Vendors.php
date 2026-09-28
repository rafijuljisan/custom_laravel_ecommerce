<?php

namespace App\Livewire\Admin\Finance;

use App\Livewire\Concerns\AuthorizesFinance;
use App\Models\Finance\Vendor;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
#[Title('Vendors')]
class Vendors extends Component
{
    use AuthorizesFinance, WithPagination;
    use \App\Livewire\Concerns\WithPerPage;

    public string $search       = '';
    public bool   $showArchived = false;
    public bool   $showForm     = false;
    public ?int   $editingId    = null;

    public string $name           = '';
    public string $contact_person = '';
    public string $phone          = '';
    public string $email          = '';
    public string $address        = '';
    public string $notes          = '';

    public function mount(): void
    {
        $this->authorizeFinance('finance_vendors.view');
    }

    public function updated($property): void
    {
        if (in_array($property, ['search', 'showArchived'], true)) {
            $this->resetPage();
        }
    }

    public function startCreate(): void
    {
        $this->authorizeFinance('finance_vendors.create');

        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $this->authorizeFinance('finance_vendors.edit');

        $vendor = Vendor::findOrFail($id);

        $this->resetForm();
        $this->editingId      = $vendor->id;
        $this->name           = $vendor->name;
        $this->contact_person = (string) $vendor->contact_person;
        $this->phone          = (string) $vendor->phone;
        $this->email          = (string) $vendor->email;
        $this->address        = (string) $vendor->address;
        $this->notes          = (string) $vendor->notes;
        $this->showForm       = true;
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    public function save(): void
    {
        $this->authorizeFinance($this->editingId ? 'finance_vendors.edit' : 'finance_vendors.create');

        $this->validate([
            'name'           => ['required', 'string', 'max:150', Rule::unique('vendors', 'name')->ignore($this->editingId)],
            'contact_person' => ['nullable', 'string', 'max:150'],
            'phone'          => ['nullable', 'string', 'max:30'],
            'email'          => ['nullable', 'email', 'max:150'],
            'address'        => ['nullable', 'string', 'max:255'],
            'notes'          => ['nullable', 'string', 'max:1000'],
        ]);

        $payload = [
            'name'           => trim($this->name),
            'contact_person' => trim($this->contact_person) ?: null,
            'phone'          => trim($this->phone) ?: null,
            'email'          => trim($this->email) ?: null,
            'address'        => trim($this->address) ?: null,
            'notes'          => trim($this->notes) ?: null,
        ];

        if ($this->editingId) {
            Vendor::findOrFail($this->editingId)->update($payload);
            $message = 'Vendor updated.';
        } else {
            Vendor::create($payload + ['is_active' => true]);
            $message = 'Vendor created.';
        }

        $this->resetForm();
        session()->flash('success', $message);
    }

    public function archive(int $id): void
    {
        $this->authorizeFinance('finance_vendors.archive');

        Vendor::findOrFail($id)->update(['is_active' => false]);
        session()->flash('success', 'Vendor archived. Existing records keep it.');
    }

    public function restore(int $id): void
    {
        $this->authorizeFinance('finance_vendors.archive');

        Vendor::findOrFail($id)->update(['is_active' => true]);
        session()->flash('success', 'Vendor restored.');
    }

    private function resetForm(): void
    {
        $this->reset(['showForm', 'editingId', 'name', 'contact_person', 'phone', 'email', 'address', 'notes']);
        $this->resetValidation();
    }

    public function render()
    {
        $vendors = Vendor::query()
            ->withCount('expenses')
            ->when(! $this->showArchived, fn ($q) => $q->active())
            ->when($this->search !== '', function ($q) {
                $term = '%' . str_replace(['%', '_'], ['\%', '\_'], $this->search) . '%';
                $q->where(fn ($qq) => $qq
                    ->where('name', 'like', $term)
                    ->orWhere('phone', 'like', $term)
                    ->orWhere('contact_person', 'like', $term));
            })
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate($this->perPage);

        return view('livewire.admin.finance.vendors', compact('vendors'));
    }
}
