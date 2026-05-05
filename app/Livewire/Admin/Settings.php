<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use App\Models\Setting;

#[Layout('components.layouts.admin')]
#[Title('Settings')]
class Settings extends Component
{
    // Store Info
    public string $store_name     = '';
    public string $store_email    = '';
    public string $store_phone    = '';
    public string $store_address  = '';
    public string $store_currency = '৳';

    // Appearance (NEW)
    public string $store_theme    = 'indigo'; // Default theme

    // Order Settings
    public string $shipping_cost        = '0';
    public string $free_shipping_above  = '0';
    public string $order_prefix        = 'ORD';

    // Social
    public string $facebook  = '';
    public string $instagram = '';
    public string $whatsapp  = '';

    public function mount(): void
    {
        $keys = [
            'store_name', 'store_email', 'store_phone', 'store_address',
            'store_currency', 'store_theme', 'shipping_cost', 'free_shipping_above', // Added store_theme
            'order_prefix', 'facebook', 'instagram', 'whatsapp',
        ];

        foreach ($keys as $key) {
            $this->$key = Setting::get($key, $this->$key);
        }
    }

    public function saveAllSettings(): void
    {
        $this->validate([
            // Store Info Validation
            'store_name'    => 'required|string|max:255',
            'store_email'   => 'required|email',
            'store_phone'   => 'nullable|string|max:20',
            'store_address' => 'nullable|string|max:500',
            'store_currency'=> 'required|string|max:5',

            // Appearance Validation (NEW)
            'store_theme'   => 'required|string|in:indigo,blue,orange,green,red', // Validate against allowed themes

            // Order Settings Validation
            'shipping_cost'       => 'required|numeric|min:0',
            'free_shipping_above' => 'required|numeric|min:0',
            'order_prefix'        => 'required|string|max:10',

            // Social Validation
            'facebook'  => 'nullable|url|max:255',
            'instagram' => 'nullable|url|max:255',
            'whatsapp'  => 'nullable|string|max:20',
        ]);

        $keys = [
            'store_name', 'store_email', 'store_phone', 'store_address',
            'store_currency', 'store_theme', 'shipping_cost', 'free_shipping_above', // Added store_theme
            'order_prefix', 'facebook', 'instagram', 'whatsapp',
        ];

        foreach ($keys as $key) {
            Setting::set($key, $this->$key);
        }

        session()->flash('success', 'All settings saved successfully!');
    }

    public function render()
    {
        return view('livewire.admin.settings');
    }
}
