<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use App\Models\Category;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Illuminate\Support\Str;

#[Layout('components.layouts.admin')]
#[Title('Manage Categories')]
class Categories extends Component
{
    // Parent category fields
    public string $name = '';
    public string $slug = '';
    public bool $is_active = true;

    // Subcategory fields
    public string $sub_name = '';
    public string $sub_slug = '';
    public bool $sub_is_active = true;
    public $sub_parent_id = '';

    // Auto-generate slug from name (parent)
    public function updatedName(string $value): void
    {
        $this->slug = Str::slug($value);
    }

    // Auto-generate slug from subcategory name
    public function updatedSubName(string $value): void
    {
        $this->sub_slug = Str::slug($value);
    }

    // Save top-level category
    public function save(): void
    {
        $this->validate([
            'name' => 'required|string|max:255',
            'slug' => 'required|string|max:255|unique:categories,slug',
        ]);

        Category::create([
            'name'      => $this->name,
            'slug'      => $this->slug,
            'is_active' => $this->is_active,
            'parent_id' => null,
        ]);

        $this->reset(['name', 'slug']);
        $this->is_active = true;

        session()->flash('success', 'Category created successfully!');
    }

    // Save subcategory (child)
    public function saveSubcategory(): void
    {
        $this->validate([
            'sub_parent_id' => 'required|exists:categories,id',
            'sub_name'      => 'required|string|max:255',
            'sub_slug'      => 'required|string|max:255|unique:categories,slug',
        ], [
            'sub_parent_id.required' => 'Please select a parent category.',
            'sub_parent_id.exists'   => 'The selected parent category does not exist.',
            'sub_name.required'      => 'The name field is required.',
            'sub_slug.unique'        => 'This slug is already taken.',
        ]);

        Category::create([
            'name'      => $this->sub_name,
            'slug'      => $this->sub_slug,
            'is_active' => $this->sub_is_active,
            'parent_id' => $this->sub_parent_id,
        ]);

        $this->reset(['sub_name', 'sub_slug', 'sub_parent_id']);
        $this->sub_is_active = true;

        session()->flash('success', 'Subcategory created successfully!');
    }

    // Delete a parent category (cascades to children via DB or model)
    public function delete(int $id): void
    {
        $category = Category::with('children')->findOrFail($id);
        $category->children()->delete(); // delete children first
        $category->delete();

        session()->flash('success', 'Category and its subcategories deleted!');
    }

    // Delete a single subcategory
    public function deleteSubcategory(int $id): void
    {
        Category::findOrFail($id)->delete();
        session()->flash('success', 'Subcategory deleted!');
    }

    public function render()
    {
        // Only top-level (parent) categories for the dropdown
        $parentCategories = Category::whereNull('parent_id')
            ->orderBy('name')
            ->get();

        // All top-level categories with their children eager-loaded
        $categories = Category::whereNull('parent_id')
            ->with('children')
            ->latest()
            ->get();

        return view('livewire.admin.categories', compact('categories', 'parentCategories'));
    }
}
