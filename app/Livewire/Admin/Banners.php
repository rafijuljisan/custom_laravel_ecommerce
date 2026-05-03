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

    public function save()
    {
        $this->validate([
            'title' => 'nullable|string|max:255',
            'link_url' => 'nullable|url|max:255',
            'sort_order' => 'required|integer',
            'image' => 'required|image|max:3072', // 3MB Max for high-res banners
        ]);

        $banner = Banner::create([
            'title' => $this->title,
            'link_url' => $this->link_url,
            'sort_order' => $this->sort_order,
            'is_active' => $this->is_active,
        ]);

        if ($this->image) {
            $banner->addMedia($this->image->getRealPath())
                   ->usingName($this->image->getClientOriginalName())
                   ->toMediaCollection('banners');
        }

        $this->reset(['title', 'link_url', 'sort_order', 'image']);
        $this->is_active = true;

        session()->flash('success', 'Banner successfully uploaded!');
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

    public function render()
    {
        return view('livewire.admin.banners', [
            'banners' => Banner::orderBy('sort_order')->latest()->get(),
        ]);
    }
}
