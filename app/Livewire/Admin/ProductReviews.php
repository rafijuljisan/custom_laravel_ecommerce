<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\WithPagination;
use Livewire\WithFileUploads;
use App\Models\ProductReview;
use App\Models\Product;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

#[Layout('components.layouts.admin')]
#[Title('Product Reviews')]
class ProductReviews extends Component
{
    use WithPagination, WithFileUploads;
    use \App\Livewire\Concerns\WithPerPage;

    public string $filterStatus = 'pending';   // pending | approved | all
    public string $search = '';

    // --- Bulk Action Properties ---
    public array $selectedIds  = [];
    public bool  $selectAll    = false;
    public string $bulkAction  = '';

    // --- Add Fake Review Properties ---
    public bool $showAddModal = false;
    public $productId = '';
    public $reviewerName = '';
    public $avatarFile;
    public $rating = 5;
    public $reviewTitle = '';
    public $reviewBody = '';
    public $isVerified = true;
    public $galleryImages = [];

    // --- Edit Review Properties ---
    public bool $showEditModal = false;
    public $editReviewId;
    public $editReviewerName;
    public $editRating;
    public $editReviewTitle;
    public $editReviewBody;
    public $editIsVerified;

    public function updatingSearch(): void { $this->resetPage(); }
    public function updatingFilterStatus(): void { $this->resetPage(); }

    // ─── Single Actions ───────────────────────────────────────────────────────

    public function approve(int $id): void
    {
        ProductReview::findOrFail($id)->update([
            'is_approved' => true,
            'is_verified_purchase' => true // Auto-verify upon approval
        ]);
        session()->flash('success', 'Review approved and marked verified.');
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

    // ─── Bulk Actions ─────────────────────────────────────────────────────────

    public function updatedSelectAll(bool $val): void
    {
        // Select only the IDs visible on the current paginated view
        $this->selectedIds = $val
            ? ProductReview::query()
                ->when($this->filterStatus === 'pending', fn($q) => $q->where('is_approved', false))
                ->when($this->filterStatus === 'approved', fn($q) => $q->where('is_approved', true))
                ->when($this->search, fn($q) =>
                    $q->where('reviewer_name', 'like', "%{$this->search}%")
                      ->orWhereHas('product', fn($q2) => $q2->where('name', 'like', "%{$this->search}%"))
                )
                ->latest()->paginate($this->perPage)->pluck('id')->map(fn($id) => (string) $id)->toArray()
            : [];
    }

    public function applyBulkAction(): void
    {
        if (empty($this->selectedIds)) return;

        match ($this->bulkAction) {
            'approve' => ProductReview::whereIn('id', $this->selectedIds)->update(['is_approved' => true, 'is_verified_purchase' => true]),
            'reject'  => ProductReview::whereIn('id', $this->selectedIds)->update(['is_approved' => false]),
            'delete'  => ProductReview::whereIn('id', $this->selectedIds)->delete(),
            default   => null,
        };

        $this->selectedIds = [];
        $this->selectAll = false;
        $this->bulkAction = '';
        session()->flash('success', 'Bulk action applied successfully!');
    }

    // ─── Edit Review ──────────────────────────────────────────────────────────

    public function openEditModal(int $id): void
    {
        $review = ProductReview::findOrFail($id);

        $this->editReviewId = $review->id;
        $this->editReviewerName = $review->reviewer_name;
        $this->editRating = $review->rating;
        $this->editReviewTitle = $review->title;
        $this->editReviewBody = $review->body;
        $this->editIsVerified = $review->is_verified_purchase;

        $this->showEditModal = true;
    }

    public function updateReview(): void
    {
        $this->validate([
            'editReviewerName' => 'required|string|max:100',
            'editRating'       => 'required|integer|min:1|max:5',
            'editReviewTitle'  => 'nullable|string|max:150',
            'editReviewBody'   => 'required|string|max:2000',
            'editIsVerified'   => 'boolean',
        ]);

        ProductReview::findOrFail($this->editReviewId)->update([
            'reviewer_name'        => $this->editReviewerName,
            'rating'               => $this->editRating,
            'title'                => $this->editReviewTitle,
            'body'                 => $this->editReviewBody,
            'is_verified_purchase' => $this->editIsVerified,
        ]);

        $this->showEditModal = false;
        session()->flash('success', 'Review updated successfully!');
    }

    // ─── Add Fake Review ──────────────────────────────────────────────────────

    public function openAddModal(): void
    {
        $this->reset(['productId', 'reviewerName', 'avatarFile', 'rating', 'reviewTitle', 'reviewBody', 'galleryImages']);
        $this->isVerified = true;
        $this->showAddModal = true;
    }

    public function saveFakeReview(): void
    {
        $this->validate([
            'productId' => 'required|exists:products,id',
            'reviewerName' => 'required|string|max:100',
            'avatarFile' => 'nullable|image|max:2048',
            'rating' => 'required|integer|min:1|max:5',
            'reviewTitle' => 'nullable|string|max:150',
            'reviewBody' => 'required|string|max:2000',
            'isVerified' => 'boolean',
            'galleryImages' => 'array|max:5',
            'galleryImages.*' => 'image|max:5120',
        ]);

        $avatarPath = null;
        if ($this->avatarFile) {
            $path = $this->avatarFile->store('avatars', 'public');
            $avatarPath = 'storage/' . $path;
        }

        $review = ProductReview::create([
            'product_id' => $this->productId,
            'user_id' => null,
            'reviewer_name' => $this->reviewerName,
            'avatar' => $avatarPath,
            'rating' => $this->rating,
            'title' => $this->reviewTitle,
            'body' => $this->reviewBody,
            'is_approved' => true,
            'is_verified_purchase' => $this->isVerified,
        ]);

        if (!empty($this->galleryImages)) {
            foreach ($this->galleryImages as $image) {
                $review->addMedia($image->getRealPath())
                       ->usingName($image->getClientOriginalName())
                       ->toMediaCollection('review_gallery');
            }
        }

        $this->showAddModal = false;
        session()->flash('success', 'Trust review added successfully!');
    }

    // ─── Render ───────────────────────────────────────────────────────────────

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
            'reviews'      => $query->paginate($this->perPage),
            'pendingCount' => ProductReview::where('is_approved', false)->count(),
            'products'     => Product::select('id', 'name')->where('is_active', true)->orderBy('name')->get(),
        ]);
    }
}
