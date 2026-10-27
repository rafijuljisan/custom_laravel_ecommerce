<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use App\Models\Category;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\WithFileUploads;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

#[Layout('components.layouts.admin')]
#[Title('Manage Categories')]
class Categories extends Component
{
    use WithFileUploads;

    // Parent category fields
    public string $name = '';
    public string $slug = '';
    public bool $is_active = true;
    public bool $show_on_menu = false;
    public $image;

    // Subcategory fields
    public string $sub_name = '';
    public string $sub_slug = '';
    public bool $sub_is_active = true;
    public bool $sub_show_on_menu = false;
    public $sub_parent_id = '';
    public $sub_image;

    // Edit state fields
    public $edit_id = null;
    public string $edit_name = '';
    public string $edit_slug = '';
    public $edit_parent_id = '';
    public bool $edit_is_active = true;
    public bool $edit_show_on_menu = false;
    public $edit_image;
    public $current_image;
    public bool $showEditModal = false;

    public function updatedName(string $value): void
    {
        $this->slug = Str::slug($value);
    }

    public function updatedSubName(string $value): void
    {
        $this->sub_slug = Str::slug($value);
    }

    public function updatedEditName(string $value): void
    {
        $this->edit_slug = Str::slug($value);
    }

    public function save(): void
    {
        $this->validate([
            'name'  => 'required|string|max:255',
            'slug'  => 'required|string|max:255|unique:categories,slug',
            'image' => 'nullable|image|max:1024', // 1MB Max
        ]);

        $imagePath = $this->image ? $this->image->store('categories', 'public') : null;

        Category::create([
            'name'         => $this->name,
            'slug'         => $this->slug,
            'image'        => $imagePath,
            'is_active'    => $this->is_active,
            'show_on_menu' => $this->show_on_menu,
            'sort_order'   => $this->nextSortOrder(null),
            'parent_id'    => null,
        ]);

        $this->reset(['name', 'slug', 'image']);
        $this->is_active = true;
        $this->show_on_menu = false;

        session()->flash('success', 'Category created successfully!');
    }

    public function saveSubcategory(): void
    {
        $this->validate([
            'sub_parent_id' => 'required|exists:categories,id',
            'sub_name'      => 'required|string|max:255',
            'sub_slug'      => 'required|string|max:255|unique:categories,slug',
            'sub_image'     => 'nullable|image|max:1024',
        ], [
            'sub_parent_id.required' => 'Please select a parent category.',
            'sub_parent_id.exists'   => 'The selected parent category does not exist.',
        ]);

        $imagePath = $this->sub_image ? $this->sub_image->store('categories', 'public') : null;

        $parentId = (int) $this->sub_parent_id;

        Category::create([
            'name'         => $this->sub_name,
            'slug'         => $this->sub_slug,
            'image'        => $imagePath,
            'is_active'    => $this->sub_is_active,
            'show_on_menu' => $this->sub_show_on_menu,
            'sort_order'   => $this->nextSortOrder($parentId),
            'parent_id'    => $parentId,
        ]);

        $this->reset(['sub_name', 'sub_slug', 'sub_parent_id', 'sub_image']);
        $this->sub_is_active = true;
        $this->sub_show_on_menu = false;

        session()->flash('success', 'Subcategory created successfully!');
    }

    public function edit(int $id): void
    {
        $category = Category::findOrFail($id);

        $this->edit_id = $category->id;
        $this->edit_name = $category->name;
        $this->edit_slug = $category->slug;
        $this->edit_parent_id = $category->parent_id ?? '';
        $this->edit_is_active = $category->is_active;
        $this->edit_show_on_menu = $category->show_on_menu;
        $this->current_image = $category->image;

        $this->showEditModal = true;
    }

    public function update(): void
    {
        $this->validate([
            'edit_name'      => 'required|string|max:255',
            'edit_slug'      => 'required|string|max:255|unique:categories,slug,' . $this->edit_id,
            'edit_parent_id' => 'nullable|exists:categories,id',
            'edit_image'     => 'nullable|image|max:1024',
        ]);

        $category = Category::findOrFail($this->edit_id);

        if ($this->edit_image) {
            // Delete old image
            if ($category->image) {
                Storage::disk('public')->delete($category->image);
            }
            $category->image = $this->edit_image->store('categories', 'public');
        }

        $oldParentId = $category->parent_id !== null ? (int) $category->parent_id : null;
        $newParentId = ($this->edit_parent_id === '' || $this->edit_parent_id === null)
            ? null
            : (int) $this->edit_parent_id;

        $payload = [
            'name'         => $this->edit_name,
            'slug'         => $this->edit_slug,
            'parent_id'    => $newParentId,
            'is_active'    => $this->edit_is_active,
            'show_on_menu' => $this->edit_show_on_menu,
        ];

        // Moved to a different level: put it at the end of its new siblings.
        if ($newParentId !== $oldParentId) {
            $payload['sort_order'] = $this->nextSortOrder($newParentId);
        }

        $category->update($payload);

        $this->closeModal();
        session()->flash('success', 'Category updated successfully!');
    }

    public function closeModal(): void
    {
        $this->showEditModal = false;
        $this->reset(['edit_id', 'edit_name', 'edit_slug', 'edit_parent_id', 'edit_is_active', 'edit_show_on_menu', 'edit_image', 'current_image']);
    }

    public function delete(int $id): void
    {
        $category = Category::with('children')->findOrFail($id);

        // Delete child images
        foreach ($category->children as $child) {
            if ($child->image) Storage::disk('public')->delete($child->image);
        }
        $category->children()->delete();

        // Delete parent image
        if ($category->image) Storage::disk('public')->delete($category->image);
        $category->delete();

        session()->flash('success', 'Category and its subcategories deleted!');
    }

    public function deleteSubcategory(int $id): void
    {
        $category = Category::findOrFail($id);
        if ($category->image) Storage::disk('public')->delete($category->image);
        $category->delete();

        session()->flash('success', 'Subcategory deleted!');
    }

    public function toggleMenu(int $id): void
    {
        $category = Category::findOrFail($id);
        $category->update(['show_on_menu' => ! $category->show_on_menu]);

        session()->flash(
            'success',
            $category->show_on_menu
                ? "'{$category->name}' is now shown on the menu."
                : "'{$category->name}' removed from the menu."
        );
    }

    /** Drag & drop: reorder top-level categories. */
    public function reorderParents(array $orderedIds): void
    {
        $this->applyOrder($orderedIds, null);
    }

    /** Drag & drop: reorder subcategories inside one parent. */
    public function reorderChildren(int $parentId, array $orderedIds): void
    {
        $this->applyOrder($orderedIds, $parentId);
    }

    private function siblings(?int $parentId)
    {
        return Category::query()->when(
            $parentId === null,
            fn ($query) => $query->whereNull('parent_id'),
            fn ($query) => $query->where('parent_id', $parentId)
        );
    }

    private function nextSortOrder(?int $parentId): int
    {
        return ((int) $this->siblings($parentId)->max('sort_order')) + 1;
    }

    private function applyOrder(array $orderedIds, ?int $parentId): void
    {
        $orderedIds = array_values(array_unique(array_filter(array_map('intval', $orderedIds))));

        if ($orderedIds === []) {
            return;
        }

        // Only accept ids that really belong to this level.
        $validIds = $this->siblings($parentId)
            ->whereIn('id', $orderedIds)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        DB::transaction(function () use ($orderedIds, $validIds) {
            $position = 1;

            foreach ($orderedIds as $id) {
                if (! in_array($id, $validIds, true)) {
                    continue;
                }

                Category::whereKey($id)->update(['sort_order' => $position++]);
            }
        });

        session()->flash('success', 'Order updated.');
    }

    public function render()
    {
        $parentCategories = Category::whereNull('parent_id')->orderBy('name')->get();
        $editParentCategories = Category::whereNull('parent_id')->where('id', '!=', $this->edit_id)->orderBy('name')->get();
        $categories = Category::parents()->ordered()->with('children')->get();

        return view('livewire.admin.categories', compact('categories', 'parentCategories', 'editParentCategories'));
    }
}
