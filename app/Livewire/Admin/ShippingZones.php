<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use App\Models\ShippingZone;
use Illuminate\Support\Str;

#[Layout('components.layouts.admin')]
#[Title('Shipping Zones')]
class ShippingZones extends Component
{
    public bool   $showForm     = false;
    public ?int   $editingId    = null;

    public string $name         = '';
    public string $slug         = '';
    public float  $base_charge  = 0;
    public float  $per_kg_charge = 0;
    public string $free_above   = '';   // string so the field can be blank
    public bool   $is_active    = true;
    public int    $sort_order   = 0;
    public string $default_courier = ''; // '' = no suggestion

    // ---------------------------------------------------------------
    // Form open / close
    // ---------------------------------------------------------------

    public function openCreate(): void
    {
        $this->resetForm();
        $this->showForm  = true;
        $this->editingId = null;
    }

    public function openEdit(int $id): void
    {
        $zone = ShippingZone::findOrFail($id);

        $this->editingId      = $id;
        $this->name           = $zone->name;
        $this->slug           = $zone->slug;
        $this->base_charge    = $zone->base_charge;
        $this->per_kg_charge  = $zone->per_kg_charge;
        $this->free_above     = $zone->free_above ?? '';
        $this->is_active      = $zone->is_active;
        $this->sort_order     = $zone->sort_order;
        $this->default_courier = $zone->default_courier ?? '';
        $this->showForm       = true;
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->resetForm();
    }

    // ---------------------------------------------------------------
    // Auto-generate slug from name
    // ---------------------------------------------------------------

    public function updatedName(string $value): void
    {
        if (! $this->editingId) {
            $this->slug = Str::slug($value, '_');
        }
    }

    // ---------------------------------------------------------------
    // Save (create or update)
    // ---------------------------------------------------------------

    public function save(): void
    {
        $this->validate([
            'name'          => 'required|string|max:100',
            'slug'          => 'required|string|max:100|alpha_dash|unique:shipping_zones,slug,' . ($this->editingId ?? 'NULL'),
            'base_charge'   => 'required|numeric|min:0',
            'per_kg_charge' => 'required|numeric|min:0',
            'free_above'    => 'nullable|numeric|min:0',
            'sort_order'    => 'required|integer|min:0',
            'default_courier' => 'nullable|in:' . implode(',', ShippingZone::COURIERS),
        ]);

        $data = [
            'name'          => $this->name,
            'slug'          => $this->slug,
            'base_charge'   => $this->base_charge,
            'per_kg_charge' => $this->per_kg_charge,
            'free_above'    => $this->free_above !== '' ? (float) $this->free_above : null,
            'is_active'     => $this->is_active,
            'sort_order'    => $this->sort_order,
            'default_courier' => $this->default_courier !== '' ? $this->default_courier : null,
        ];

        if ($this->editingId) {
            ShippingZone::findOrFail($this->editingId)->update($data);
            session()->flash('success', 'Shipping zone updated.');
        } else {
            ShippingZone::create($data);
            session()->flash('success', 'Shipping zone created.');
        }

        $this->closeForm();
    }

    // ---------------------------------------------------------------
    // Toggle active
    // ---------------------------------------------------------------

    public function toggleActive(int $id): void
    {
        $zone = ShippingZone::findOrFail($id);
        $zone->update(['is_active' => ! $zone->is_active]);
        session()->flash('success', 'Zone status updated.');
    }

    // ---------------------------------------------------------------
    // Delete
    // ---------------------------------------------------------------

    public function delete(int $id): void
    {
        ShippingZone::findOrFail($id)->delete();
        session()->flash('success', 'Shipping zone deleted.');
    }

    // ---------------------------------------------------------------
    // Helpers
    // ---------------------------------------------------------------

    private function resetForm(): void
    {
        $this->reset(['name', 'slug', 'base_charge', 'per_kg_charge', 'free_above', 'is_active', 'sort_order', 'default_courier', 'editingId']);
        $this->is_active  = true;
        $this->sort_order = 0;
    }

    // ---------------------------------------------------------------
    // Render
    // ---------------------------------------------------------------

    public function render()
    {
        return view('livewire.admin.shipping-zones', [
            'zones' => ShippingZone::orderBy('sort_order')->get(),
        ]);
    }
}
