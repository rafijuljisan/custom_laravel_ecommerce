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
            'store_currency', 'shipping_cost', 'free_shipping_above',
            'order_prefix', 'facebook', 'instagram', 'whatsapp',
        ];

        foreach ($keys as $key) {
            $this->$key = Setting::get($key, $this->$key);
        }
    }

    public function saveStoreInfo(): void
    {
        $this->validate([
            'store_name'    => 'required|string|max:255',
            'store_email'   => 'required|email',
            'store_phone'   => 'nullable|string|max:20',
            'store_address' => 'nullable|string|max:500',
            'store_currency'=> 'required|string|max:5',
        ]);

        Setting::set('store_name',     $this->store_name);
        Setting::set('store_email',    $this->store_email);
        Setting::set('store_phone',    $this->store_phone);
        Setting::set('store_address',  $this->store_address);
        Setting::set('store_currency', $this->store_currency);

        session()->flash('success_store', 'Store info saved!');
    }

    public function saveOrderSettings(): void
    {
        $this->validate([
            'shipping_cost'       => 'required|numeric|min:0',
            'free_shipping_above' => 'required|numeric|min:0',
            'order_prefix'        => 'required|string|max:10',
        ]);

        Setting::set('shipping_cost',       $this->shipping_cost);
        Setting::set('free_shipping_above', $this->free_shipping_above);
        Setting::set('order_prefix',        $this->order_prefix);

        session()->flash('success_order', 'Order settings saved!');
    }

    public function saveSocial(): void
    {
        $this->validate([
            'facebook'  => 'nullable|url|max:255',
            'instagram' => 'nullable|url|max:255',
            'whatsapp'  => 'nullable|string|max:20',
        ]);

        Setting::set('facebook',  $this->facebook);
        Setting::set('instagram', $this->instagram);
        Setting::set('whatsapp',  $this->whatsapp);

        session()->flash('success_social', 'Social links saved!');
    }

    public function render()
    {
        return view('livewire.admin.settings');
    }
}
