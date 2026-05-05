<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\WithFileUploads;
use App\Models\Banner;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

#[Layout('components.layouts.admin')]
#[Title('Manage Banners')]
class Banners extends Component
{
    use WithFileUploads;

    public $title = '';
    public $link_url = '';
    public $sort_order = 0;
    public $is_active = true;
    public $image;
    public $banner_type = 'slider';

    // Edit State
    public $editingId = null;

    public function save()
    {
        $rules = [
            'title'      => 'nullable|string|max:255',
            'link_url'   => 'nullable|url|max:255',
            'sort_order' => 'required|integer',
            'banner_type' => 'required|in:slider,side',
        ];

        // Image is required only if creating a new banner
        if (! $this->editingId) {
            $rules['image'] = 'required|image|max:3072';
        } else {
            $rules['image'] = 'nullable|image|max:3072';
        }

        $this->validate($rules);

        $data = [
            'title'      => $this->title,
            'link_url'   => $this->link_url,
            'sort_order' => $this->sort_order,
            'is_active'  => $this->is_active,
            'banner_type' => $this->banner_type,
        ];

        if ($this->editingId) {
            $banner = Banner::findOrFail($this->editingId);
            $banner->update($data);
            $message = 'Banner successfully updated!';
        } else {
            $banner = Banner::create($data);
            $message = 'Banner successfully uploaded!';
        }

        // Process image upload
        if ($this->image) {
            $banner->clearMediaCollection('banners'); // Remove old image if any
            $banner->addMedia($this->image->getRealPath())
                   ->usingName($this->image->getClientOriginalName())
                   ->toMediaCollection('banners');
        }

        $this->resetForm();
        session()->flash('success', $message);
    }

    public function edit(int $id)
    {
        $banner = Banner::findOrFail($id);

        $this->editingId  = $banner->id;
        $this->title      = $banner->title;
        $this->link_url   = $banner->link_url;
        $this->sort_order = $banner->sort_order;
        $this->is_active  = $banner->is_active;
        $this->image      = null; // Reset file input
        $this->banner_type = $banner->banner_type;
    }

    public function cancelEdit()
    {
        $this->resetForm();
    }

    public function delete($id)
    {
        Banner::findOrFail($id)->delete();
        session()->flash('success', 'Banner deleted!');
    }

    public function toggleStatus($id)
    {
        $banner = Banner::findOrFail($id);
        $banner->update(['is_active' => !$banner->is_active]);
    }

    private function resetForm()
    {
        $this->reset(['editingId', 'title', 'link_url', 'sort_order', 'image', 'banner_type']);
        $this->is_active = true;
        $this->banner_type = 'slider';
    }

    public function render()
    {
        return view('livewire.admin.banners', [
            'banners'      => Banner::orderBy('sort_order')->latest()->get(),
            'sliderCount'  => Banner::where('banner_type', 'slider')->where('is_active', true)->count(),
            'sideCount'    => Banner::where('banner_type', 'side')->where('is_active', true)->count(),
        ]);
    }
}
