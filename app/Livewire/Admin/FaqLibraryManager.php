<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use App\Models\FaqLibrary;

#[Layout('components.layouts.admin')]
#[Title('FAQ Library')]
class FaqLibraryManager extends Component
{
    use WithPagination;
    use \App\Livewire\Concerns\WithPerPage;

    protected $queryString = [
        'search' => ['except' => ''],
    ];

    public string $search = '';

    // Modal / form state
    public bool $showModal = false;
    public ?int $editingId = null;
    public string $question = '';
    public string $answer   = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function openCreate(): void
    {
        $this->reset(['editingId', 'question', 'answer']);
        $this->showModal = true;
    }

    public function openEdit(int $id): void
    {
        $faq = FaqLibrary::findOrFail($id);
        $this->editingId = $faq->id;
        $this->question  = $faq->question;
        $this->answer    = $faq->answer;
        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->reset(['editingId', 'question', 'answer']);
        $this->resetErrorBag();
    }

    public function save(): void
    {
        $this->validate([
            'question' => 'required|string|max:255',
            'answer'   => 'required|string|max:5000',
        ]);

        if ($this->editingId) {
            FaqLibrary::findOrFail($this->editingId)->update([
                'question' => trim($this->question),
                'answer'   => trim($this->answer),
            ]);
            session()->flash('success', 'FAQ updated.');
        } else {
            FaqLibrary::create([
                'question' => trim($this->question),
                'answer'   => trim($this->answer),
            ]);
            session()->flash('success', 'FAQ added to library.');
        }

        $this->closeModal();
    }

    public function delete(int $id): void
    {
        FaqLibrary::findOrFail($id)->delete();
        session()->flash('success', 'FAQ removed from library.');
    }

    public function render()
    {
        $faqs = FaqLibrary::withCount('productFaqs')
            ->when($this->search, fn ($q) => $q
                ->where('question', 'like', "%{$this->search}%")
                ->orWhere('answer', 'like', "%{$this->search}%")
            )
            ->orderBy('question')
            ->paginate($this->perPage);

        return view('livewire.admin.faq-library-manager', [
            'faqs' => $faqs,
        ]);
    }
}
