<?php

namespace App\Livewire\Admin;

use App\Models\FraudList;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
class FraudLists extends Component
{
    use WithPagination;
    use \App\Livewire\Concerns\WithPerPage;

    #[Url(as: 'q', history: true)]
    public string $search = '';

    #[Url(as: 'list', history: true)]
    public string $listType = '';


    public string $newType     = 'phone';
    public string $newValue    = '';
    public string $newListType = 'blacklist';
    public string $newReason   = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingListType(): void
    {
        $this->resetPage();
    }

    public function addEntry(): void
    {
        $this->validate([
            'newType'     => 'required|in:phone,address',
            'newValue'    => 'required|string|max:255',
            'newListType' => 'required|in:blacklist,whitelist',
            'newReason'   => 'nullable|string|max:255',
        ]);

        $value = $this->newType === 'phone'
            ? $this->normalizePhone($this->newValue)
            : trim($this->newValue);

        FraudList::updateOrCreate(
            ['type' => $this->newType, 'value' => $value],
            [
                'list_type'  => $this->newListType,
                'reason'     => $this->newReason ?: null,
                'created_by' => auth()->id(),
            ]
        );

        $this->reset(['newValue', 'newReason']);
        session()->flash('success', 'Entry saved successfully.');
    }

    public function deleteEntry(int $id): void
    {
        FraudList::findOrFail($id)->delete();
        session()->flash('success', 'Entry removed.');
    }

    private function normalizePhone(string $phone): string
    {
        $phone = preg_replace('/[\s\-\(\)]/', '', $phone);

        if (str_starts_with($phone, '+880')) {
            $phone = '0' . substr($phone, 4);
        }

        if (str_starts_with($phone, '880') && strlen($phone) === 13) {
            $phone = '0' . substr($phone, 3);
        }

        return $phone;
    }

    public function render()
    {
        $entries = FraudList::query()
            ->with('creator')
            ->when($this->search !== '', function ($query) {
                $query->where('value', 'like', "%{$this->search}%");
            })
            ->when($this->listType !== '', fn ($query) => $query->where('list_type', $this->listType))
            ->orderByDesc('created_at')
            ->paginate($this->perPage);

        return view('livewire.admin.fraud-lists', [
            'entries' => $entries,
        ]);
    }
}
