<?php

namespace App\Livewire\Admin;

use App\Models\Setting;
use App\Services\SmsGatewayService;
use App\Services\SmsTemplates;
use App\Support\BdPhone;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class SmsRules extends Component
{
    public bool   $autoShipped = false;
    public bool   $otpCustomer = false;
    public bool   $otpAdmin    = false;
    public array  $templates   = [];
    public string $signingKey  = '';
    public bool   $hasSigningKey = false;
    public string $notice      = '';
    public bool   $noticeError = false;

    public function mount(SmsTemplates $service): void
    {
        abort_unless(auth()->user()->can('settings.view'), 403);

        $this->autoShipped   = (bool) (int) Setting::get('sms_auto_shipped', '0');
        $this->otpCustomer   = (bool) (int) Setting::get('sms_otp_customer_enabled', '0');
        $this->otpAdmin      = (bool) (int) Setting::get('sms_otp_admin_enabled', '0');
        $this->hasSigningKey = (string) Setting::get('sms_gateway_signing_key', '') !== '';

        foreach (array_keys(SmsTemplates::DEFAULTS) as $key) {
            $this->templates[$key] = $service->get($key);
        }
    }

    public function save(): void
    {
        abort_unless(auth()->user()->can('settings.view'), 403);

        $this->notice = '';
        $this->validate([
            'templates.*' => 'nullable|string|max:500',
            'signingKey'  => 'nullable|string|max:255',
        ]);

        if (! str_contains((string) ($this->templates['otp'] ?? ''), '{code}')) {
            throw ValidationException::withMessages(['templates.otp' => 'The OTP message must contain {code}.']);
        }

        if (auth()->user()->is_admin) {
            if (($this->otpAdmin || $this->otpCustomer) && ! app(SmsGatewayService::class)->hasPassword()) {
                throw ValidationException::withMessages(['otpAdmin' => 'Save the gateway username and password first.']);
            }

            if ($this->otpAdmin && ! BdPhone::normalize(auth()->user()->phone)) {
                throw ValidationException::withMessages(['otpAdmin' => 'Add your own mobile number to your profile first.']);
            }

            Setting::set('sms_otp_customer_enabled', $this->otpCustomer ? '1' : '0');
            Setting::set('sms_otp_admin_enabled', $this->otpAdmin ? '1' : '0');
        }

        Setting::set('sms_auto_shipped', $this->autoShipped ? '1' : '0');

        foreach (array_keys(SmsTemplates::DEFAULTS) as $key) {
            Setting::set("sms_tpl_{$key}", trim((string) ($this->templates[$key] ?? '')));
        }

        if ($this->signingKey !== '') {
            Setting::set('sms_gateway_signing_key', Crypt::encryptString($this->signingKey));
            $this->signingKey    = '';
            $this->hasSigningKey = true;
        }

        $this->say('SMS rules saved.');
    }

    public function enableDeliveryUpdates(): void
    {
        abort_unless(auth()->user()->can('settings.view'), 403);

        try {
            $url = route('webhooks.sms-gateway');

            if (! str_starts_with($url, 'https://')) {
                throw new \RuntimeException('A public HTTPS URL is required. Check APP_URL.');
            }

            if (! $this->hasSigningKey) {
                throw new \RuntimeException('Save the signing key first.');
            }

            app(SmsGatewayService::class)->registerWebhooks($url);
            $this->say('Delivery updates enabled.');
        } catch (\Throwable $e) {
            Log::warning('SMS webhook registration failed: ' . $e->getMessage());
            $this->say($e->getMessage(), true);
        }
    }

    private function say(string $text, bool $error = false): void
    {
        $this->notice      = $text;
        $this->noticeError = $error;
    }

    public function render()
    {
        return view('livewire.admin.sms-rules');
    }
}
