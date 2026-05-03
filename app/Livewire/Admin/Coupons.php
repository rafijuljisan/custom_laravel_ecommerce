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
    public $code = '';
    public $type = 'fixed';
    public $value = '';
    public $min_spend = '';
    public $expires_at = '';
    public $is_active = true;

    public function save()
    {
        $this->validate([
            'code' => 'required|string|max:50|unique:coupons,code',
            'type' => 'required|in:fixed,percent',
            'value' => 'required|numeric|min:0',
            'min_spend' => 'nullable|numeric|min:0',
            'expires_at' => 'nullable|date',
        ]);

        Coupon::create([
            'code' => strtoupper($this->code),
            'type' => $this->type,
            'value' => $this->value,
            'min_spend' => $this->min_spend ?: null,
            'expires_at' => $this->expires_at ?: null,
            'is_active' => $this->is_active,
        ]);

        $this->reset(['code', 'type', 'value', 'min_spend', 'expires_at']);
        $this->type = 'fixed';
        $this->is_active = true;

        session()->flash('success', 'Coupon successfully created!');
    }

    public function delete($id)
    {
        Coupon::findOrFail($id)->delete();
        session()->flash('success', 'Coupon deleted!');
    }

    public function render()
    {
        return view('livewire.admin.coupons', [
            'coupons' => Coupon::latest()->get(),
        ]);
    }
}
