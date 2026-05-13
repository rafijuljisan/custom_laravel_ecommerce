<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use App\Models\Category;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\WithFileUploads;
use Illuminate\Support\Str;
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
    public $image;

    // Subcategory fields
    public string $sub_name = '';
    public string $sub_slug = '';
    public bool $sub_is_active = true;
    public $sub_parent_id = '';
    public $sub_image;

    // Edit state fields
    public $edit_id = null;
    public string $edit_name = '';
    public string $edit_slug = '';
    public $edit_parent_id = '';
    public bool $edit_is_active = true;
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
            'name'      => $this->name,
            'slug'      => $this->slug,
            'image'     => $imagePath,
            'is_active' => $this->is_active,
            'parent_id' => null,
        ]);

        $this->reset(['name', 'slug', 'image']);
        $this->is_active = true;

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

        Category::create([
            'name'      => $this->sub_name,
            'slug'      => $this->sub_slug,
            'image'     => $imagePath,
            'is_active' => $this->sub_is_active,
            'parent_id' => $this->sub_parent_id,
        ]);

        $this->reset(['sub_name', 'sub_slug', 'sub_parent_id', 'sub_image']);
        $this->sub_is_active = true;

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

        $category->update([
            'name'      => $this->edit_name,
            'slug'      => $this->edit_slug,
            'parent_id' => $this->edit_parent_id === '' ? null : $this->edit_parent_id,
            'is_active' => $this->edit_is_active,
        ]);

        $this->closeModal();
        session()->flash('success', 'Category updated successfully!');
    }

    public function closeModal(): void
    {
        $this->showEditModal = false;
        $this->reset(['edit_id', 'edit_name', 'edit_slug', 'edit_parent_id', 'edit_is_active', 'edit_image', 'current_image']);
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

    public function render()
    {
        $parentCategories = Category::whereNull('parent_id')->orderBy('name')->get();
        $editParentCategories = Category::whereNull('parent_id')->where('id', '!=', $this->edit_id)->orderBy('name')->get();
        $categories = Category::whereNull('parent_id')->with('children')->latest()->get();

        return view('livewire.admin.categories', compact('categories', 'parentCategories', 'editParentCategories'));
    }
}
