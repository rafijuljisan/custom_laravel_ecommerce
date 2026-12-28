<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\WithFileUploads;
use App\Models\Setting;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

#[Layout('components.layouts.admin')]
#[Title('Settings')]
class Settings extends Component
{
    use WithFileUploads;

    // ── Store Info ─────────────────────────────────────────────────────────────
    public string $store_name     = '';
    public string $store_slogan   = ''; // NEW
    public string $store_email    = '';
    public string $store_phone    = '';
    public string $store_address  = '';
    public string $google_map_embed = '';
    public string $store_currency = '৳';

    // ── Appearance ─────────────────────────────────────────────────────────────
    public string $store_theme = 'indigo';

    // Social proof watermark
    public bool   $proof_watermark_enabled = true;
    public string $proof_watermark_text    = '';       // blank = store name
    public string $proof_watermark_style   = 'tiled';  // tiled | center | corner
    public string $proof_watermark_opacity = '28';     // 5–80
    public $new_logo;               // NEW: Holds the uploaded logo file
    public string $current_logo = ''; // NEW: Holds the existing logo path
    public $new_favicon;            // NEW: Holds the uploaded favicon file
    public string $current_favicon = ''; // NEW: Holds the existing favicon path

    // Ocean Glass theme assets
    public $new_theme_video;                    // Uploaded MP4 (temporary)
    public string $current_theme_video = '';    // Stored path
    public $new_theme_video_poster;              // Uploaded poster image (temporary)
    public string $current_theme_video_poster = ''; // Stored path

    // ── Ocean Caravan theme ────────────────────────────────────────────────────
    public string $caravan_logo_subtitle    = '';
    public string $caravan_topbar_text      = '';
    public string $caravan_hotline_hours    = '';
    public string $caravan_payment_methods  = 'bKash,Nagad,Rocket,VISA,COD';
    public string $caravan_trade_license    = '';
    public string $caravan_hero_title       = '';
    public string $caravan_hero_text        = '';
    public string $caravan_hero_btn_primary   = '';
    public string $caravan_hero_btn_secondary = '';
    public string $caravan_story_title      = '';
    public string $caravan_story_text       = '';
    public string $caravan_story_points     = ''; // one point per line

    // Shop name next to the logo image (header / footer)
    public bool   $caravan_name_show_desktop = false;
    public bool   $caravan_name_show_mobile  = false;
    public bool   $caravan_name_show_footer  = false;
    public string $caravan_name_size_desktop = '22'; // px
    public string $caravan_name_size_mobile  = '16'; // px

    public $new_caravan_bg_image;
    public $new_caravan_hero_image;
    public $new_caravan_story_image;
    public string $current_caravan_bg_image    = '';
    public string $current_caravan_hero_image  = '';
    public string $current_caravan_story_image = '';

    // ── Glass theme ────────────────────────────────────────────────────────────
    public string $glass_style = 'dark'; // light | dark | aurora | liquid
    public string $glass_logo_subtitle      = '';
    public string $glass_topbar_text        = '';
    public string $glass_hotline_hours      = '';
    public string $glass_payment_methods    = '';
    public string $glass_trade_license      = '';
    public string $glass_hero_title         = '';
    public string $glass_hero_text          = '';
    public string $glass_hero_btn_primary   = '';
    public string $glass_hero_btn_secondary = '';
    public string $glass_story_title        = '';
    public string $glass_story_text         = '';
    public string $glass_story_points       = '';

    public $new_glass_bg_image;
    public $new_glass_story_image;
    public string $current_glass_bg_image    = '';
    public string $current_glass_story_image = '';

    // ── Order Settings ─────────────────────────────────────────────────────────
    public string $shipping_cost       = '0';
    public string $free_shipping_above = '0';
    public string $order_prefix        = 'ORD';

    // ── Repeat Order Protection ────────────────────────────────────────────────
    public bool   $repeat_order_protection_enabled = false;
    public string $repeat_order_scope              = 'any'; // any | product
    public string $repeat_order_window_value       = '24';
    public string $repeat_order_window_unit        = 'hours'; // hours | days
    public string $repeat_order_fraud_window_value = '30';
    public string $repeat_order_fraud_window_unit  = 'days';  // hours | days
    public string $repeat_order_message            = 'আপনি অলরেডি এটা অর্ডার করেছেন, আমাদের প্রতিনিধি আপনার সাথে যোগাযোগ করবে। আপনি যদি এখনই আরো কিছু অর্ডার করতে চান, তাহলে নিচের নাম্বারে কল করুন অথবা মেসেজ করুন।';
    public string $repeat_order_call_number        = '';
    public string $repeat_order_message_number     = '';

    // ── AI Address ─────────────────────────────────────────────────────────────
    public bool   $ai_address_enabled = false;
    public string $gemini_api_key     = '';
    public string $gemini_model       = \App\Services\AddressAiService::DEFAULT_MODEL;

    // ── Telegram ───────────────────────────────────────────────────────────────
    public bool   $telegram_enabled      = false;
    public string $telegram_bot_token    = '';
    public string $telegram_bot_username = '';
    public string $telegram_chat_id      = '';

    // ── SMS Gateway ────────────────────────────────────────────────────────────
    public bool   $sms_gateway_enabled      = false;
    public string $sms_gateway_username     = '';
    public string $sms_gateway_password     = ''; // write-only, never pre-filled
    public bool   $sms_gateway_has_password = false;
    public string $sms_gateway_sim          = '';
    public string $sms_test_phone           = '';
    public string $sms_test_message         = 'This is a test SMS from our store.';
    public string $sms_test_message_id      = '';
    public string $sms_test_status          = '';

    // ── Social ─────────────────────────────────────────────────────────────────
    public string $facebook  = '';
    public string $instagram = '';
    public string $whatsapp  = '';
    public string $twitter   = ''; // NEW
    public string $youtube   = ''; // NEW
    public string $tiktok    = ''; // NEW

    // ── Checkout Mode ──────────────────────────────────────────────────────────
    // ON  = full /cart and /checkout pages + quick checkout
    // OFF = quick checkout drawer only
    public bool $full_checkout_enabled = true;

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

    // ── Carrybee Courier ───────────────────────────────────────────────────────
    public string $carrybee_environment      = 'sandbox'; // sandbox | production
    public string $carrybee_client_id        = '';
    public string $carrybee_client_secret    = '';
    public string $carrybee_client_context   = '';
    public string $carrybee_store_id         = '';
    public string $carrybee_webhook_secret   = '';

    // Multiple pickup stores: [['name' => 'Dhaka Warehouse', 'store_id' => 'abc123'], ...]
    public array $carrybee_stores = [];
    public $carrybee_default_store = 0; // index into $carrybee_stores

    // ── Pathao Courier ─────────────────────────────────────────────────────────
    public string $pathao_environment   = 'sandbox'; // sandbox | production
    public string $pathao_client_id     = '';
    public string $pathao_client_secret = '';
    public string $pathao_username      = '';
    public string $pathao_password      = '';
    public string $pathao_store_id      = ''; // default pickup store
    public array  $pathao_stores        = [];
    public string $pathao_webhook_secret = '';

    // ── Steadfast Courier ──────────────────────────────────────────────────────
    public string $steadfast_api_key      = '';
    public string $steadfast_secret_key   = '';
    public string $steadfast_webhook_token = '';
    public string $steadfast_merchant_id   = '';

    // Steadfast pickup request defaults
    public string $steadfast_pickup_address_id        = '';
    public string $steadfast_pickup_police_station_id = '';
    public string $steadfast_pickup_address           = '';
    public string $steadfast_pickup_contact           = '';

    // ── SEO & Analytics ────────────────────────────────────────────────────────
    public string $ga4_measurement_id          = '';
    public string $ga4_enabled                 = '1';
    public string $facebook_pixel_id           = '';
    public string $facebook_pixel_enabled      = '1';
    public string $facebook_conversions_api_token = '';
    public string $fb_test_event_code          = '';
    public string $seo_default_description     = '';
    public string $seo_home_description        = '';
    public $new_og_image;                        // uploaded OG image (temporary)
    public string $current_og_image      = '';   // public URL saved in seo_default_og_image
    public string $current_og_image_path = '';   // storage path saved in seo_og_image_path
    public string $cf_worker_url = '';

    // ── Announcement Scroller ──────────────────────────────────────────────────
    public bool   $scroller_enabled            = false;
    public string $scroller_text               = '';   // one message per line
    public bool   $scroller_show_top           = true;
    public bool   $scroller_show_checkout      = true;
    public bool   $scroller_show_quick_checkout = true;
    public bool   $scroller_show_landing       = true;

    // TikTok
    public string $tiktok_pixel_id         = '';
    public string $tiktok_pixel_enabled    = '1';
    public string $tiktok_access_token     = '';
    public string $tiktok_test_event_code  = '';

    // ── Helpers ────────────────────────────────────────────────────────────────

    private function stringKeys(): array
    {
        return [
            'store_name', 'store_slogan', 'store_email', 'store_phone', 'store_address',
            'store_currency', 'store_theme','google_map_embed',
            'proof_watermark_text', 'proof_watermark_style', 'proof_watermark_opacity',
            'shipping_cost', 'free_shipping_above', 'order_prefix',
            'facebook', 'instagram', 'whatsapp', 'twitter', 'youtube', 'tiktok',
            'ga4_measurement_id', 'ga4_enabled', 'facebook_pixel_id',
            'facebook_pixel_enabled', 'facebook_conversions_api_token', 'fb_test_event_code',
            'seo_default_description', 'seo_home_description',
            'cf_worker_url',
            'scroller_text',
            'tiktok_pixel_id', 'tiktok_pixel_enabled', 'tiktok_access_token', 'tiktok_test_event_code',
            'carrybee_environment', 'carrybee_client_id', 'carrybee_client_secret',
            'carrybee_client_context', 'carrybee_webhook_secret',
            'steadfast_api_key', 'steadfast_secret_key', 'steadfast_webhook_token', 'steadfast_merchant_id',
            'steadfast_pickup_address_id', 'steadfast_pickup_police_station_id',
            'steadfast_pickup_address', 'steadfast_pickup_contact',
            'caravan_logo_subtitle', 'caravan_topbar_text', 'caravan_hotline_hours',
            'caravan_payment_methods', 'caravan_trade_license',
            'caravan_hero_title', 'caravan_hero_text', 'caravan_hero_btn_primary', 'caravan_hero_btn_secondary',
            'caravan_story_title', 'caravan_story_text', 'caravan_story_points',
            'caravan_name_size_desktop', 'caravan_name_size_mobile',
            'glass_style', 'glass_logo_subtitle', 'glass_topbar_text', 'glass_hotline_hours',
            'glass_payment_methods', 'glass_trade_license',
            'glass_hero_title', 'glass_hero_text', 'glass_hero_btn_primary', 'glass_hero_btn_secondary',
            'glass_story_title', 'glass_story_text', 'glass_story_points',
            'repeat_order_scope', 'repeat_order_window_value', 'repeat_order_window_unit',
            'repeat_order_fraud_window_value', 'repeat_order_fraud_window_unit',
            'repeat_order_message', 'repeat_order_call_number', 'repeat_order_message_number',
            'gemini_api_key', 'gemini_model',
            'pathao_environment', 'pathao_client_id', 'pathao_client_secret',
            'pathao_username', 'pathao_password', 'pathao_store_id', 'pathao_webhook_secret',
            'telegram_bot_token', 'telegram_bot_username', 'telegram_chat_id',
            'sms_gateway_username', 'sms_gateway_sim',
        ];
    }

    private function boolKeys(): array
    {
        return [
            'full_checkout_enabled',
            'checkout_email_visible',   'checkout_email_required',
            'checkout_phone_visible',   'checkout_phone_required',
            'checkout_address_visible', 'checkout_address_required',
            'checkout_city_visible',    'checkout_city_required',
            'checkout_postal_visible',  'checkout_postal_required',
            'checkout_notes_visible',
            'checkout_weight_visible',  'checkout_weight_required',
            'checkout_zone_visible',    'checkout_zone_required',
            'proof_watermark_enabled',
            'scroller_enabled', 'scroller_show_top', 'scroller_show_checkout',
            'scroller_show_quick_checkout', 'scroller_show_landing',
            'caravan_name_show_desktop', 'caravan_name_show_mobile', 'caravan_name_show_footer',
            'repeat_order_protection_enabled',
            'ai_address_enabled',
            'telegram_enabled',
            'sms_gateway_enabled',
        ];
    }

    // ── Lifecycle ──────────────────────────────────────────────────────────────

    public function mount(): void
    {
        // Load string settings
        foreach ($this->stringKeys() as $key) {
            $this->$key = Setting::get($key, $this->$key);
        }

        $this->loadCarrybeeStores();
        $this->sms_gateway_has_password = app(\App\Services\SmsGatewayService::class)->hasPassword();
        $this->pathao_stores = app(\App\Services\PathaoService::class)->stores();

        // Load existing images
        $this->current_logo = Setting::get('store_logo', '');
        $this->current_favicon = Setting::get('store_favicon', '');
        $this->current_theme_video        = Setting::get('theme_video_desktop', '');
        $this->current_theme_video_poster = Setting::get('theme_video_poster', '');
        $this->current_og_image      = (string) Setting::get('seo_default_og_image', '');
        $this->current_og_image_path = (string) Setting::get('seo_og_image_path', '');

        foreach ($this->caravanImageKeys() as $key) {
            $this->{'current_' . $key} = (string) Setting::get($key, '');
        }

        foreach ($this->glassImageKeys() as $key) {
            $this->{'current_' . $key} = (string) Setting::get($key, '');
        }

        // Load bool settings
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
            'store_slogan'   => 'nullable|string|max:255',
            'store_email'    => 'required|email',
            'store_phone'    => 'nullable|string|max:20',
            'store_address'  => 'nullable|string|max:500',
            'google_map_embed' => 'nullable|string',
            'store_currency' => 'required|string|max:5',

            // Appearance
            'store_theme' => 'required|string|in:indigo,blue,orange,green,red,likey,ocean,caravan,glass',

            // Social proof watermark
            'proof_watermark_enabled' => 'boolean',
            'proof_watermark_text'    => 'nullable|string|max:60',
            'proof_watermark_style'   => 'required|in:tiled,center,corner',
            'proof_watermark_opacity' => 'required|integer|min:5|max:80',
            'new_logo'    => 'nullable|image|max:2048', // Max 2MB
            'new_favicon' => 'nullable|image|mimes:ico,png,jpg|max:512', // Max 512KB

            // Ocean Glass theme assets
            'new_theme_video'        => 'nullable|mimetypes:video/mp4,video/quicktime|max:25600', // Max 25MB
            'new_theme_video_poster' => 'nullable|image|max:4096', // Max 4MB

            // Ocean Caravan theme
            'caravan_logo_subtitle'      => 'nullable|string|max:60',
            'caravan_topbar_text'        => 'nullable|string|max:160',
            'caravan_hotline_hours'      => 'nullable|string|max:60',
            'caravan_payment_methods'    => 'nullable|string|max:200',
            'caravan_trade_license'      => 'nullable|string|max:100',
            'caravan_hero_title'         => 'nullable|string|max:150',
            'caravan_hero_text'          => 'nullable|string|max:400',
            'caravan_hero_btn_primary'   => 'nullable|string|max:40',
            'caravan_hero_btn_secondary' => 'nullable|string|max:40',
            'caravan_story_title'        => 'nullable|string|max:150',
            'caravan_story_text'         => 'nullable|string|max:1500',
            'caravan_story_points'       => 'nullable|string|max:800',
            'new_caravan_bg_image'       => 'nullable|image|max:4096',
            'new_caravan_hero_image'     => 'nullable|image|max:4096',
            'new_caravan_story_image'    => 'nullable|image|max:4096',
            'caravan_name_show_desktop'  => 'boolean',
            'caravan_name_show_mobile'   => 'boolean',
            'caravan_name_show_footer'   => 'boolean',
            'caravan_name_size_desktop'  => 'required|integer|min:12|max:48',
            'caravan_name_size_mobile'   => 'required|integer|min:10|max:32',

            // Glass theme
            'glass_style'                => 'required|string|in:light,dark,aurora,liquid,sunset,rosegold,graphite,emerald,holo,luxe,likey',
            'glass_logo_subtitle'        => 'nullable|string|max:60',
            'glass_topbar_text'          => 'nullable|string|max:160',
            'glass_hotline_hours'        => 'nullable|string|max:60',
            'glass_payment_methods'      => 'nullable|string|max:200',
            'glass_trade_license'        => 'nullable|string|max:100',
            'glass_hero_title'           => 'nullable|string|max:150',
            'glass_hero_text'            => 'nullable|string|max:400',
            'glass_hero_btn_primary'     => 'nullable|string|max:40',
            'glass_hero_btn_secondary'   => 'nullable|string|max:40',
            'glass_story_title'          => 'nullable|string|max:150',
            'glass_story_text'           => 'nullable|string|max:1500',
            'glass_story_points'         => 'nullable|string|max:800',
            'new_glass_bg_image'         => 'nullable|image|max:4096',
            'new_glass_story_image'      => 'nullable|image|max:4096',

            // Announcement scroller
            'scroller_enabled'             => 'boolean',
            'scroller_text'                => 'nullable|string|max:1500',
            'scroller_show_top'            => 'boolean',
            'scroller_show_checkout'       => 'boolean',
            'scroller_show_quick_checkout' => 'boolean',
            'scroller_show_landing'        => 'boolean',

            // Orders
            'shipping_cost'       => 'required|numeric|min:0',
            'free_shipping_above' => 'required|numeric|min:0',
            'order_prefix'        => 'required|string|max:10',

            // Social
            'facebook'  => 'nullable|url|max:255',
            'instagram' => 'nullable|url|max:255',
            'whatsapp'  => 'nullable|string|max:20',
            'twitter'   => 'nullable|url|max:255',
            'youtube'   => 'nullable|url|max:255',
            'tiktok'    => 'nullable|url|max:255',

            'ga4_measurement_id'             => 'nullable|string|max:50',
            'ga4_enabled'                    => 'nullable|string',
            'facebook_pixel_id'              => 'nullable|string|max:50',
            'facebook_pixel_enabled'         => 'nullable|string',
            'facebook_conversions_api_token' => 'nullable|string|max:500',
            'fb_test_event_code'             => 'nullable|string|max:50',
            'seo_default_description'        => 'nullable|string|max:300',
            'seo_home_description'           => 'nullable|string|max:300',
            'new_og_image'                   => 'nullable|image|mimes:jpg,jpeg,png|max:4096|dimensions:min_width=600,min_height=315',
            'cf_worker_url'                  => 'nullable|url|max:500',
            'tiktok_pixel_id'                => 'nullable|string|max:50',
            'tiktok_pixel_enabled'           => 'nullable|string',
            'tiktok_access_token'            => 'nullable|string|max:500',
            'tiktok_test_event_code'         => 'nullable|string|max:50',

            'carrybee_environment'    => 'required|in:sandbox,production',
            'carrybee_client_id'      => 'nullable|string|max:255',
            'carrybee_client_secret'  => 'nullable|string|max:255',
            'carrybee_client_context' => 'nullable|string|max:255',
            'carrybee_stores'            => 'array|max:20',
            'carrybee_stores.*.name'     => 'required|string|max:100',
            'carrybee_stores.*.store_id' => 'required|string|max:100|distinct',
            'carrybee_default_store'     => 'integer|min:0',
            'carrybee_webhook_secret' => 'nullable|string|max:255',

            'pathao_environment'   => 'required|in:sandbox,production',
            'pathao_client_id'     => 'nullable|string|max:255',
            'pathao_client_secret' => 'nullable|string|max:255',
            'pathao_username'      => 'nullable|email|max:255',
            'pathao_password'      => 'nullable|string|max:255',
            'pathao_store_id'      => 'nullable|integer|min:1',
            'pathao_webhook_secret' => 'nullable|string|min:16|max:255',

            'steadfast_api_key'       => 'nullable|string|max:255',
            'steadfast_secret_key'    => 'nullable|string|max:255',
            'steadfast_webhook_token' => 'nullable|string|max:255',
            'steadfast_merchant_id'    => 'nullable|string|max:100',
            'steadfast_pickup_address_id'        => 'nullable|integer|min:1',
            'steadfast_pickup_police_station_id' => 'nullable|integer|min:1',
            'steadfast_pickup_address'           => 'nullable|string|max:255',
            'steadfast_pickup_contact'           => ['nullable', 'regex:/^01[3-9][0-9]{8}$/'],
            // Repeat order protection
            'repeat_order_protection_enabled' => 'boolean',
            'repeat_order_scope'              => 'required|in:any,product',
            'repeat_order_window_value'       => 'required|integer|min:1|max:365',
            'repeat_order_window_unit'        => 'required|in:hours,days',
            'repeat_order_fraud_window_value' => 'required|integer|min:1|max:3650',
            'repeat_order_fraud_window_unit'  => 'required|in:hours,days',
            'repeat_order_message'            => 'required|string|max:500',
            'repeat_order_call_number'        => ['nullable', 'regex:/^\+?[0-9]{11,15}$/'],
            'repeat_order_message_number'     => ['nullable', 'regex:/^\+?[0-9]{11,15}$/'],
            'ai_address_enabled' => 'boolean',
            'gemini_api_key'     => 'nullable|required_if:ai_address_enabled,true|string|max:255',
            'gemini_model'       => ['required', 'string', 'max:80', 'regex:/^[a-z0-9.\-]+$/'],

            // Telegram
            'telegram_enabled'      => 'boolean',
            'telegram_bot_token'    => ['nullable', 'required_if:telegram_enabled,true', 'string', 'regex:/^\d+:[A-Za-z0-9_-]{30,}$/'],
            'telegram_bot_username' => 'nullable|string|max:64',
            'telegram_chat_id'      => ['nullable', 'required_if:telegram_enabled,true', 'string', 'regex:/^(-?\d{5,20}|@[A-Za-z0-9_]{5,32})$/'],

            // SMS Gateway
            'sms_gateway_enabled'  => 'boolean',
            'sms_gateway_username' => 'nullable|required_if:sms_gateway_enabled,true|string|max:100',
            'sms_gateway_password' => 'nullable|string|max:255',
            'sms_gateway_sim'      => 'nullable|in:1,2',
            // Booleans excluded for brevity (handled by default boolean casting in save)
        ]);

        $toHours = fn (string $value, string $unit): int => (int) $value * ($unit === 'days' ? 24 : 1);

        if ($toHours($this->repeat_order_fraud_window_value, $this->repeat_order_fraud_window_unit)
            < $toHours($this->repeat_order_window_value, $this->repeat_order_window_unit)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'repeat_order_fraud_window_value' => 'The fraud block time cannot be shorter than the normal block time.',
            ]);
        }

        if ($this->repeat_order_protection_enabled
            && $this->repeat_order_call_number === ''
            && $this->repeat_order_message_number === '') {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'repeat_order_call_number' => 'Add a call number or a message number before enabling protection.',
            ]);
        }

        if ($this->sms_gateway_enabled
            && ! $this->sms_gateway_has_password
            && $this->sms_gateway_password === '') {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'sms_gateway_password' => 'Add the password before enabling SMS.',
            ]);
        }

        // 1. Handle Images First
        if ($this->new_logo) {
            // Delete old logo if it exists
            if ($this->current_logo) Storage::disk('public')->delete($this->current_logo);
            $path = $this->new_logo->store('settings', 'public');
            Setting::set('store_logo', $path);
            $this->current_logo = $path;
            $this->new_logo = null; // Clear input
        }

        if ($this->new_favicon) {
            // Delete old favicon if it exists
            if ($this->current_favicon) Storage::disk('public')->delete($this->current_favicon);
            $path = $this->new_favicon->store('settings', 'public');
            Setting::set('store_favicon', $path);
            $this->current_favicon = $path;
            $this->new_favicon = null; // Clear input
        }

        if ($this->new_theme_video) {
            if ($this->current_theme_video) Storage::disk('public')->delete($this->current_theme_video);
            $path = $this->new_theme_video->store('settings/theme', 'public');
            Setting::set('theme_video_desktop', $path);
            $this->current_theme_video = $path;
            $this->new_theme_video = null;
        }

        if ($this->new_theme_video_poster) {
            if ($this->current_theme_video_poster) Storage::disk('public')->delete($this->current_theme_video_poster);
            $path = $this->new_theme_video_poster->store('settings/theme', 'public');
            Setting::set('theme_video_poster', $path);
            $this->current_theme_video_poster = $path;
            $this->new_theme_video_poster = null;
        }

        if ($this->new_og_image) {
            // Delete the previously uploaded OG image (only files we stored ourselves)
            if ($this->current_og_image_path) {
                Storage::disk('public')->delete($this->current_og_image_path);
            }

            $path = $this->new_og_image->store('settings', 'public');
            $url  = url(Storage::disk('public')->url($path)); // always an absolute URL for crawlers

            Setting::set('seo_og_image_path', $path);
            Setting::set('seo_default_og_image', $url);

            $this->current_og_image_path = $path;
            $this->current_og_image      = $url;
            $this->new_og_image          = null;
        }

        $this->persistCaravanImages();
        $this->persistGlassImages();

        // 2. Save string settings
        foreach ($this->stringKeys() as $key) {
            Setting::set($key, $this->$key);
        }

        // 3. Save bool settings
        foreach ($this->boolKeys() as $key) {
            Setting::set($key, $this->$key ? '1' : '0');
        }

        if ($this->sms_gateway_password !== '') {
            app(\App\Services\SmsGatewayService::class)->storePassword($this->sms_gateway_password);
            $this->sms_gateway_password     = '';
            $this->sms_gateway_has_password = true;
        }

        // 4. Save Carrybee stores. The default store's ID is mirrored into the
        // legacy `carrybee_store_id` key so CarrybeeService::isConfigured() and
        // any code reading it keep working unchanged.
        $stores = collect($this->carrybee_stores)
            ->map(fn ($s) => [
                'name'     => trim((string) ($s['name'] ?? '')),
                'store_id' => trim((string) ($s['store_id'] ?? '')),
            ])
            ->values()
            ->all();

        $default = isset($stores[(int) $this->carrybee_default_store]) ? (int) $this->carrybee_default_store : 0;

        Setting::set('carrybee_stores', json_encode(
            array_map(fn ($s, $i) => $s + ['is_default' => $i === $default], $stores, array_keys($stores)),
            JSON_UNESCAPED_UNICODE
        ));
        Setting::set('carrybee_store_id', $stores[$default]['store_id'] ?? '');

        $this->carrybee_stores        = $stores;
        $this->carrybee_default_store = $default;

        // Watermark options may have changed: drop cached stamped images so they are re-created.
        Storage::disk('local')->deleteDirectory(\App\Services\SocialProofImage::CACHE_DIR);

        session()->flash('success', 'All settings saved successfully!');
    }

    // ── Cache Management ────────────────────────────────────────────────────

    // ── Carrybee pickup stores ─────────────────────────────────────────────────

    private function loadCarrybeeStores(): void
    {
        $decoded = json_decode((string) Setting::get('carrybee_stores', ''), true);
        $stores  = [];

        foreach ((is_array($decoded) ? $decoded : []) as $row) {
            $stores[] = [
                'name'     => (string) ($row['name'] ?? ''),
                'store_id' => (string) ($row['store_id'] ?? ''),
            ];

            if (! empty($row['is_default'])) {
                $this->carrybee_default_store = count($stores) - 1;
            }
        }

        // First time after this feature ships: migrate the old single Store ID into the list.
        if (empty($stores) && ($legacy = Setting::get('carrybee_store_id'))) {
            $stores[] = ['name' => 'Default Store', 'store_id' => (string) $legacy];
            $this->carrybee_default_store = 0;
        }

        $this->carrybee_stores = $stores;
    }

    /** Saves the Pathao credentials, then loads the stores from Pathao. */
    public function fetchPathaoStores(): void
    {
        $validated = $this->validate([
            'pathao_environment'   => 'required|in:sandbox,production',
            'pathao_client_id'     => 'required|string|max:255',
            'pathao_client_secret' => 'required|string|max:255',
            'pathao_username'      => 'required|email|max:255',
            'pathao_password'      => 'required|string|max:255',
        ]);

        foreach ($validated as $key => $value) {
            Setting::set($key, $value);
        }

        try {
            $stores = app(\App\Services\PathaoService::class)->fetchStores();
        } catch (\Throwable $e) {
            Log::warning('Pathao store fetch failed: ' . $e->getMessage());
            session()->flash('error', $e->getMessage());
            return;
        }

        $ids = array_column($stores, 'store_id');

        if (! in_array($this->pathao_store_id, $ids, true)) {
            $default = collect($stores)->firstWhere('is_default', true) ?? ($stores[0] ?? null);
            $this->pathao_store_id = $default['store_id'] ?? '';
        }

        Setting::set('pathao_stores', json_encode($stores, JSON_UNESCAPED_UNICODE));
        Setting::set('pathao_store_id', $this->pathao_store_id);

        $this->pathao_stores = $stores;

        session()->flash(
            $stores ? 'success' : 'error',
            $stores
                ? count($stores) . ' Pathao store(s) loaded.'
                : 'Connected, but Pathao returned no active stores.'
        );
    }

    public function addCarrybeeStore(): void
    {
        $this->carrybee_stores[] = ['name' => '', 'store_id' => ''];
    }

    public function removeCarrybeeStore(int $index): void
    {
        if (! isset($this->carrybee_stores[$index])) {
            return;
        }

        unset($this->carrybee_stores[$index]);
        $this->carrybee_stores = array_values($this->carrybee_stores);

        $default = (int) $this->carrybee_default_store;

        if ($index === $default) {
            $this->carrybee_default_store = 0;
        } elseif ($index < $default) {
            $this->carrybee_default_store = $default - 1;
        }
    }

    // ── Ocean Caravan images ───────────────────────────────────────────────────

    /** Setting keys that hold an uploaded Caravan image (also the property-name stems). */
    private function caravanImageKeys(): array
    {
        return ['caravan_bg_image', 'caravan_hero_image', 'caravan_story_image'];
    }

    private function persistCaravanImages(): void
    {
        foreach ($this->caravanImageKeys() as $key) {
            $new     = 'new_' . $key;
            $current = 'current_' . $key;

            if (! $this->$new) {
                continue;
            }

            if ($this->$current) {
                Storage::disk('public')->delete($this->$current);
            }

            $path = $this->$new->store('settings/caravan', 'public');
            Setting::set($key, $path);

            $this->$current = $path;
            $this->$new     = null;
        }
    }

    public function removeCaravanImage(string $key): void
    {
        // Whitelist: this is a public Livewire action, never trust the client key.
        if (! in_array($key, $this->caravanImageKeys(), true)) {
            return;
        }

        $current = 'current_' . $key;
        $new     = 'new_' . $key;

        if ($this->$current) {
            Storage::disk('public')->delete($this->$current);
        }

        Setting::set($key, '');
        $this->$current = '';
        $this->$new     = null;

        session()->flash('success', 'Image removed. The theme default will be used.');
    }

    // ── Glass images ───────────────────────────────────────────────────────────

    /** Setting keys that hold an uploaded Glass image (also the property-name stems). */
    private function glassImageKeys(): array
    {
        return ['glass_bg_image', 'glass_story_image'];
    }

    private function persistGlassImages(): void
    {
        foreach ($this->glassImageKeys() as $key) {
            $new     = 'new_' . $key;
            $current = 'current_' . $key;

            if (! $this->$new) {
                continue;
            }

            if ($this->$current) {
                Storage::disk('public')->delete($this->$current);
            }

            $path = $this->$new->store('settings/glass', 'public');
            Setting::set($key, $path);

            $this->$current = $path;
            $this->$new     = null;
        }
    }

    public function removeGlassImage(string $key): void
    {
        // Whitelist: this is a public Livewire action, never trust the client key.
        if (! in_array($key, $this->glassImageKeys(), true)) {
            return;
        }

        $current = 'current_' . $key;
        $new     = 'new_' . $key;

        if ($this->$current) {
            Storage::disk('public')->delete($this->$current);
        }

        Setting::set($key, '');
        $this->$current = '';
        $this->$new     = null;

        session()->flash('success', 'Image removed.');
    }

    public function removeOgImage(): void
    {
        if ($this->current_og_image_path) {
            Storage::disk('public')->delete($this->current_og_image_path);
        }

        Setting::set('seo_og_image_path', '');
        Setting::set('seo_default_og_image', '');

        $this->current_og_image_path = '';
        $this->current_og_image      = '';
        $this->new_og_image          = null;

        session()->flash('success', 'Default share image removed. The store logo will be used instead.');
    }

    /**
     * Thana list with ids for the pickup-address dropdown. Returns [] when
     * Steadfast is not configured or unreachable (the view then falls back
     * to a plain ID input).
     *
     * @return array<string, array<int, array{id: int, name: string}>>
     */
    public function getSteadfastStationOptionsProperty(): array
    {
        try {
            return app(\App\Services\SteadfastService::class)->policeStationOptions();
        } catch (\Throwable $e) {
            return [];
        }
    }

    // ── Telegram ───────────────────────────────────────────────────────────────

    public function testTelegramConnection(): void
    {
        try {
            $bot = app(\App\Services\TelegramService::class)->getMe($this->telegram_bot_token ?: null);

            $this->telegram_bot_username = (string) ($bot['username'] ?? '');

            session()->flash('success', 'Connected to @' . $this->telegram_bot_username);
        } catch (\Throwable $e) {
            $this->telegram_bot_username = '';
            session()->flash('error', $e->getMessage());
        }
    }

    public function detectTelegramChatId(): void
    {
        try {
            $chat = app(\App\Services\TelegramService::class)->latestChat($this->telegram_bot_token ?: null);

            if (! $chat) {
                session()->flash('error', 'No chat found. Send /start to the bot, then try again.');
                return;
            }

            $this->telegram_chat_id = $chat['id'];

            session()->flash('success', "Found chat \"{$chat['name']}\". Check that it is yours, then save.");
        } catch (\Throwable $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function sendTelegramTestMessage(): void
    {
        try {
            app(\App\Services\TelegramService::class)->sendMessage(
                '✅ Test message from ' . ($this->store_name ?: config('app.name')),
                $this->telegram_chat_id ?: null,
                $this->telegram_bot_token ?: null
            );

            session()->flash('success', 'Test message sent. Check Telegram.');
        } catch (\Throwable $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function registerTelegramWebhook(): void
    {
        try {
            $url = route('webhooks.telegram');

            if (! str_starts_with($url, 'https://')) {
                throw new \RuntimeException('A public HTTPS URL is required. Check APP_URL.');
            }

            $secret = \Illuminate\Support\Str::random(48);
            Setting::set('telegram_webhook_secret', $secret);

            app(\App\Services\TelegramService::class)->request('setWebhook', [
                'url'             => $url,
                'secret_token'    => $secret,
                'allowed_updates' => json_encode(['message', 'callback_query']),
            ]);

            session()->flash('success', 'Telegram buttons enabled.');
        } catch (\Throwable $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    // ── SMS Gateway ────────────────────────────────────────────────────────────

    public function sendSmsGatewayTest(): void
    {
        $this->validate([
            'sms_gateway_username' => 'required|string|max:100',
            'sms_gateway_password' => 'nullable|string|max:255',
            'sms_gateway_sim'      => 'nullable|in:1,2',
            'sms_test_phone'       => ['required', new \App\Rules\ValidBangladeshiPhone()],
            'sms_test_message'     => 'required|string|max:500',
        ]);

        $key = 'sms-gateway-test:' . auth()->id();

        if (\Illuminate\Support\Facades\RateLimiter::tooManyAttempts($key, 5)) {
            session()->flash('error', 'Too many test messages. Wait a minute and try again.');
            return;
        }

        \Illuminate\Support\Facades\RateLimiter::hit($key, 60);

        $this->sms_test_message_id = '';
        $this->sms_test_status     = '';

        try {
            $result = app(\App\Services\SmsGatewayService::class)->send(
                phone: $this->sms_test_phone,
                text: $this->sms_test_message,
                ttl: 600,
                type: \App\Models\SmsLog::TYPE_TEST,
                overrides: $this->smsGatewayOverrides()
            );

            $this->sms_test_message_id = $result['id'];
            $this->sms_test_status     = $result['state'];

            session()->flash('success', 'Test SMS queued. Use "Check status" in a few seconds.');
        } catch (\Throwable $e) {
            Log::warning('SMS Gateway test failed: ' . $e->getMessage());
            session()->flash('error', $e->getMessage());
        }
    }

    public function checkSmsGatewayTest(): void
    {
        if ($this->sms_test_message_id === '') {
            return;
        }

        try {
            $result = app(\App\Services\SmsGatewayService::class)
                ->status($this->sms_test_message_id, $this->smsGatewayOverrides());

            $this->sms_test_status = $result['state']
                . ($result['error'] ? ' (' . $result['error'] . ')' : '');
        } catch (\Throwable $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    private function smsGatewayOverrides(): array
    {
        return [
            'username' => $this->sms_gateway_username,
            'password' => $this->sms_gateway_password,
            'sim'      => $this->sms_gateway_sim,
        ];
    }

    public function clearCache(): void
    {
        try {
            Artisan::call('cache:clear');
            Artisan::call('config:clear');
            Artisan::call('view:clear');
            Artisan::call('route:clear');

            session()->flash('success', 'Application cache cleared successfully!');
        } catch (\Throwable $e) {
            Log::error('Cache clear failed: ' . $e->getMessage());
            session()->flash('error', 'Failed to clear cache. Please check the logs.');
        }
    }

    public function render()
    {
        return view('livewire.admin.settings');
    }
}
