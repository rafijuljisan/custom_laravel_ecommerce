<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\ProductReview;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

#[Layout('components.layouts.admin')]
#[Title('Product Reviews')]
class ProductReviews extends Component
{
    use WithPagination;

    public string $filterStatus = 'pending';   // pending | approved | all
    public string $search = '';

    public function updatingSearch(): void { $this->resetPage(); }
    public function updatingFilterStatus(): void { $this->resetPage(); }

    public function approve(int $id): void
    {
        ProductReview::findOrFail($id)->update(['is_approved' => true]);
        session()->flash('success', 'Review approved.');
    }

    public function reject(int $id): void
    {
        ProductReview::findOrFail($id)->update(['is_approved' => false]);
        session()->flash('success', 'Review rejected.');
    }

    public function delete(int $id): void
    {
        ProductReview::findOrFail($id)->delete();
        session()->flash('success', 'Review deleted.');
    }

    public function render()
    {
        $query = ProductReview::with('product')->latest();

        if ($this->filterStatus === 'pending') {
            $query->where('is_approved', false);
        } elseif ($this->filterStatus === 'approved') {
            $query->where('is_approved', true);
        }

        if ($this->search) {
            $query->where(fn($q) =>
                $q->where('reviewer_name', 'like', "%{$this->search}%")
                  ->orWhereHas('product', fn($q2) => $q2->where('name', 'like', "%{$this->search}%"))
            );
        }

        return view('livewire.admin.product-reviews', [
            'reviews'      => $query->paginate(20),
            'pendingCount' => ProductReview::where('is_approved', false)->count(),
        ]);
    }
}
