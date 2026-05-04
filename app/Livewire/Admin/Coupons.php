<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use App\Models\Coupon;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

#[Layout('components.layouts.admin')]
#[Title('Manage Coupons')]
class Coupons extends Component
{
    // Form fields
    public $code = '';
    public $type = 'fixed';
    public $value = '';
    public $min_spend = '';
    public $expires_at = '';
    public $is_active = true;

    // Edit state
    public $editingId = null;

    public function save()
    {
        $this->validate([
            'code' => 'required|string|max:50|unique:coupons,code,' . ($this->editingId ?? 'NULL'),
            'type' => 'required|in:fixed,percent',
            'value' => 'required|numeric|min:0',
            'min_spend' => 'nullable|numeric|min:0',
            'expires_at' => 'nullable|date',
        ]);

        $data = [
            'code'       => strtoupper($this->code),
            'type'       => $this->type,
            'value'      => $this->value,
            'min_spend'  => $this->min_spend ?: null,
            'expires_at' => $this->expires_at ?: null,
            'is_active'  => $this->is_active,
        ];

        if ($this->editingId) {
            Coupon::findOrFail($this->editingId)->update($data);
            session()->flash('success', 'Coupon successfully updated!');
        } else {
            Coupon::create($data);
            session()->flash('success', 'Coupon successfully created!');
        }

        $this->resetForm();
    }

    public function edit(int $id)
    {
        $coupon = Coupon::findOrFail($id);

        $this->editingId  = $coupon->id;
        $this->code       = $coupon->code;
        $this->type       = $coupon->type;
        $this->value      = $coupon->value;
        $this->min_spend  = $coupon->min_spend;
        // Format date string for the HTML date input if it exists
        $this->expires_at = $coupon->expires_at ? \Carbon\Carbon::parse($coupon->expires_at)->format('Y-m-d') : '';
        $this->is_active  = $coupon->is_active;
    }

    public function cancelEdit()
    {
        $this->resetForm();
    }

    public function delete($id)
    {
        Coupon::findOrFail($id)->delete();
        session()->flash('success', 'Coupon deleted!');
    }

    private function resetForm()
    {
        $this->reset(['editingId', 'code', 'type', 'value', 'min_spend', 'expires_at']);
        $this->type = 'fixed';
        $this->is_active = true;
    }

    public function render()
    {
        return view('livewire.admin.coupons', [
            'coupons' => Coupon::latest()->get(),
        ]);
    }
}
