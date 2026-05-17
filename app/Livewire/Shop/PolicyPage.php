<?php

namespace App\Livewire\Shop;

use Livewire\Component;
use Livewire\Attributes\Layout;
use App\Models\Setting;

#[Layout('components.layouts.shop')]
class PolicyPage extends Component
{
    public string $slug;
    public string $title;

    // Dynamic Variables
    public string $store_name;
    public string $store_slogan;
    public string $store_email;
    public string $store_phone;
    public string $store_address;
    public string $google_map_embed;

    // Social Links
    public string $facebook;
    public string $whatsapp;
    public string $instagram;

    public function mount($slug)
    {
        $this->slug = $slug;

        // 1. Add the new pages to the map
        $pages = [
            'privacy-policy'   => 'Privacy Policy',
            'return-policy'    => 'Return & Refund Policy',
            'shipping-policy'  => 'Shipping Policy',
            'terms-conditions' => 'Terms & Conditions',
            'about-us'         => 'About Us',
            'contact-us'       => 'Contact Us',
        ];

        if (!array_key_exists($slug, $pages)) {
            abort(404);
        }

        $this->title = $pages[$slug];

        // 2. Fetch all dynamic settings
        $this->store_name    = Setting::get('store_name', 'Our Store');
        $this->store_slogan  = Setting::get('store_slogan', '');
        $this->store_email   = Setting::get('store_email', 'support@example.com');
        $this->store_phone   = Setting::get('store_phone', '');
        $this->store_address = Setting::get('store_address', '');
        $this->google_map_embed = Setting::get('google_map_embed', '');
        $this->facebook      = Setting::get('facebook', '');
        $this->whatsapp      = Setting::get('whatsapp', '');
        $this->instagram     = Setting::get('instagram', '');
    }

    public function render()
    {
        return view('livewire.shop.policies.' . $this->slug)
            ->layout('components.layouts.shop', [
                'seo' => \App\Services\SeoService::forPage(
                    title: $this->title,
                ),
            ]);
    }
}
