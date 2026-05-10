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
    // ── Store Info ─────────────────────────────────────────────────────────────
    public string $store_name     = '';
    public string $store_email    = '';
    public string $store_phone    = '';
    public string $store_address  = '';
    public string $store_currency = '৳';

    // ── Appearance ─────────────────────────────────────────────────────────────
    public string $store_theme = 'indigo';

    // ── Order Settings ─────────────────────────────────────────────────────────
    public string $shipping_cost       = '0';
    public string $free_shipping_above = '0';
    public string $order_prefix        = 'ORD';

    // ── Social ─────────────────────────────────────────────────────────────────
    public string $facebook  = '';
    public string $instagram = '';
    public string $whatsapp  = '';

    // ── Checkout Field Controls ────────────────────────────────────────────────
    public bool $checkout_email_visible    = true;
    public bool $checkout_email_required   = true;
    public bool $checkout_phone_visible    = true;
    public bool $checkout_phone_required   = true;
    public bool $checkout_address_visible  = true;
    public bool $checkout_address_required = true;
    public bool $checkout_city_visible     = true;
    public bool $checkout_city_required    = true;
    public bool $checkout_postal_visible   = true;
    public bool $checkout_postal_required  = false;
    public bool $checkout_notes_visible    = true;
    public bool $checkout_weight_visible   = true;
    public bool $checkout_weight_required  = false;
    public bool $checkout_zone_visible     = true;
    public bool $checkout_zone_required    = true;

    // ── Helpers ────────────────────────────────────────────────────────────────

    private function stringKeys(): array
    {
        return [
            'store_name', 'store_email', 'store_phone', 'store_address',
            'store_currency', 'store_theme',
            'shipping_cost', 'free_shipping_above', 'order_prefix',
            'facebook', 'instagram', 'whatsapp',
        ];
    }

    private function boolKeys(): array
    {
        return [
            'checkout_email_visible',   'checkout_email_required',
            'checkout_phone_visible',   'checkout_phone_required',
            'checkout_address_visible', 'checkout_address_required',
            'checkout_city_visible',    'checkout_city_required',
            'checkout_postal_visible',  'checkout_postal_required',
            'checkout_notes_visible',
            'checkout_weight_visible',  'checkout_weight_required',
            'checkout_zone_visible',    'checkout_zone_required',
        ];
    }

    // ── Lifecycle ──────────────────────────────────────────────────────────────

    public function mount(): void
    {
        // Load string settings
        foreach ($this->stringKeys() as $key) {
            $this->$key = Setting::get($key, $this->$key);
        }

        // Load bool settings — kept separate so the string loop never overwrites them
        foreach ($this->boolKeys() as $key) {
            $default     = $this->$key ? '1' : '0';
            $this->$key  = (bool)(int) Setting::get($key, $default);
        }
    }

    // ── Actions ────────────────────────────────────────────────────────────────

    public function saveAllSettings(): void
    {
        $this->validate([
            // Store Info
            'store_name'     => 'required|string|max:255',
            'store_email'    => 'required|email',
            'store_phone'    => 'nullable|string|max:20',
            'store_address'  => 'nullable|string|max:500',
            'store_currency' => 'required|string|max:5',

            // Appearance
            'store_theme' => 'required|string|in:indigo,blue,orange,green,red',

            // Orders
            'shipping_cost'       => 'required|numeric|min:0',
            'free_shipping_above' => 'required|numeric|min:0',
            'order_prefix'        => 'required|string|max:10',

            // Social
            'facebook'  => 'nullable|url|max:255',
            'instagram' => 'nullable|url|max:255',
            'whatsapp'  => 'nullable|string|max:20',

            // Checkout field controls
            'checkout_email_visible'    => 'boolean',
            'checkout_email_required'   => 'boolean',
            'checkout_phone_visible'    => 'boolean',
            'checkout_phone_required'   => 'boolean',
            'checkout_address_visible'  => 'boolean',
            'checkout_address_required' => 'boolean',
            'checkout_city_visible'     => 'boolean',
            'checkout_city_required'    => 'boolean',
            'checkout_postal_visible'   => 'boolean',
            'checkout_postal_required'  => 'boolean',
            'checkout_notes_visible'    => 'boolean',
            'checkout_weight_visible'   => 'boolean',
            'checkout_weight_required'  => 'boolean',
            'checkout_zone_visible'     => 'boolean',
            'checkout_zone_required'    => 'boolean',
        ]);

        // Save string settings
        foreach ($this->stringKeys() as $key) {
            Setting::set($key, $this->$key);
        }

        // Save bool settings as "1" / "0" strings (matches how Setting::get reads them)
        foreach ($this->boolKeys() as $key) {
            Setting::set($key, $this->$key ? '1' : '0');
        }

        session()->flash('success', 'All settings saved successfully!');
    }

    // ── Render ─────────────────────────────────────────────────────────────────

    public function render()
    {
        return view('livewire.admin.settings');
    }
}
