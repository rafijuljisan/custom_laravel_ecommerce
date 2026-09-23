<?php

namespace App\Livewire\Admin\Finance;

use App\Livewire\Concerns\AuthorizesFinance;
use App\Models\Finance\Investor;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.admin')]
#[Title('Investors')]
class Investors extends Component
{
    use AuthorizesFinance;

    public bool $showForm  = false;
    public ?int $editingId = null;
    public string $name  = '';
    public string $phone = '';
    public string $email = '';
    public string $notes = '';

    public function mount(): void
    {
        $this->authorizeFinance('finance_investors.view');
    }

    public function startCreate(): void
    {
        $this->authorizeFinance('finance_investors.create');
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $this->authorizeFinance('finance_investors.edit');
        $investor = Investor::findOrFail($id);
        $this->resetForm();
        $this->editingId = $investor->id;
        $this->name  = $investor->name;
        $this->phone = (string) $investor->phone;
        $this->email = (string) $investor->email;
        $this->notes = (string) $investor->notes;
        $this->showForm = true;
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    public function save(): void
    {
        $this->authorizeFinance($this->editingId ? 'finance_investors.edit' : 'finance_investors.create');

        $this->validate([
            'name'  => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $payload = ['name' => trim($this->name), 'phone' => trim($this->phone) ?: null, 'email' => trim($this->email) ?: null, 'notes' => trim($this->notes) ?: null];

        if ($this->editingId) {
            Investor::findOrFail($this->editingId)->update($payload);
        } else {
            Investor::create($payload + ['is_active' => true]);
        }

        $this->resetForm();
        session()->flash('success', 'Investor saved.');
    }

    public function archive(int $id): void
    {
        $this->authorizeFinance('finance_investors.archive');
        Investor::findOrFail($id)->update(['is_active' => false]);
    }

    public function restore(int $id): void
    {
        $this->authorizeFinance('finance_investors.archive');
        Investor::findOrFail($id)->update(['is_active' => true]);
    }

    private function resetForm(): void
    {
        $this->reset(['showForm', 'editingId', 'name', 'phone', 'email', 'notes']);
        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.admin.finance.investors', [
            'investors' => Investor::orderByDesc('is_active')->orderBy('name')->get(),
        ]);
    }
}
