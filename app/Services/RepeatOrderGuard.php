<?php

namespace App\Services;

use App\Models\FraudList;
use App\Models\Order;
use App\Models\Setting;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class RepeatOrderGuard
{
    private const COOKIE         = '_did';
    private const COOKIE_MINUTES = 576000; // 400 days

    /** Last 10 digits of a phone number, so every format of it matches. */
    public static function phoneKey(?string $phone): ?string
    {
        $phone  = strtr((string) $phone, ['০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9']);
        $digits = preg_replace('/\D/', '', $phone);

        return strlen($digits) >= 10 ? substr($digits, -10) : null;
    }

    /** Returns this browser's ID and renews its cookie. */
    public function deviceId(): string
    {
        $id = Cookie::queued(self::COOKIE)?->getValue() ?? request()->cookie(self::COOKIE);

        if (! is_string($id) || ! Str::isUuid($id)) {
            $id = (string) Str::uuid();
        }

        Cookie::queue(self::COOKIE, $id, self::COOKIE_MINUTES);

        return $id;
    }

    public function enabled(): bool
    {
        return (bool) (int) Setting::get('repeat_order_protection_enabled', '0');
    }

    /**
     * Fails open: an error here is logged and never stops a genuine order.
     *
     * @param  array<int, int>  $productIds
     */
    public function isBlocked(?string $phone, ?string $deviceId, array $productIds): bool
    {
        try {
            $key = self::phoneKey($phone);

            if (! $this->enabled() || (! $key && ! $deviceId)) {
                return false;
            }

            if ($key && $this->isListed([$key], 'whitelist')) {
                return false;
            }

            $fraud = $this->isFraud($key, $deviceId);
            $hours = $fraud
                ? $this->windowHours('repeat_order_fraud_window', '30', 'days')
                : $this->windowHours('repeat_order_window', '24', 'hours');

            return Order::query()
                ->where('created_at', '>=', now()->subHours($hours))
                ->where(function ($query) use ($key, $deviceId) {
                    if ($key) {
                        $query->orWhere('phone_key', $key);
                    }

                    if ($deviceId) {
                        $query->orWhere('device_id', $deviceId);
                    }
                })
                ->when(! $fraud, fn ($query) => $query->whereNotIn('status', DuplicateOrderFinder::IGNORED))
                ->when(
                    ! $fraud && Setting::get('repeat_order_scope', 'any') === 'product',
                    fn ($query) => $query->whereHas('items', fn ($items) => $items->whereIn('product_id', $productIds))
                )
                ->exists();
        } catch (\Throwable $e) {
            Log::warning('Repeat order check failed: ' . $e->getMessage());

            return false;
        }
    }

    /**
     * For landing pages. Returns a response when the order must not be created, otherwise null.
     *
     * @param  array<string, mixed>  $data  Validated form data
     * @param  array<int, int>       $productIds
     */
    public function blockedResponse(\Illuminate\Http\Request $request, array $data, array $productIds, string $landingSlug): ?\Illuminate\Http\JsonResponse
    {
        if (! $this->enabled()) {
            return null;
        }

        $phone    = $data['phone'] ?? null;
        $deviceId = $this->deviceId();
        $lock     = \Illuminate\Support\Facades\Cache::lock('repeat-order:' . (self::phoneKey($phone) ?? $deviceId), 15);

        if (! $lock->get()) {
            return response()->json(['message' => 'আপনার অর্ডার প্রসেস হচ্ছে, একটু অপেক্ষা করুন।'], 429);
        }

        // Released once the request has finished, after the order is saved.
        app()->terminating(fn () => $lock->release());

        if (! $this->isBlocked($phone, $deviceId, $productIds)) {
            return null;
        }

        app(IncompleteOrderService::class)->save(
            source: 'landing',
            data: [
                'name'        => (string) ($data['name'] ?? ''),
                'phone'       => (string) $phone,
                'email'       => $data['email'] ?? null,
                'address'     => $data['address'] ?? null,
                'city'        => $data['city'] ?? null,
                'postal_code' => $data['thana'] ?? null,
            ],
            failedReason: 'Repeat order blocked: customer needs a call back.',
            landingSlug: $landingSlug,
        );

        return response()->json([
            'message'      => 'অর্ডারটি জমা হয়নি।',
            'repeat_order' => $this->popupData(),
        ], 423);
    }

    /** @return array{message: string, call_url: ?string, whatsapp_url: ?string, call_number: string, whatsapp_number: string} */
    public function popupData(): array
    {
        $call     = (string) Setting::get('repeat_order_call_number', '');
        $whatsapp = (string) Setting::get('repeat_order_message_number', '');
        $digits   = preg_replace('/\D/', '', $whatsapp);

        if (str_starts_with($digits, '0')) {
            $digits = '88' . $digits;
        }

        return [
            'message'         => (string) Setting::get('repeat_order_message', 'আপনি অলরেডি এটা অর্ডার করেছেন, আমাদের প্রতিনিধি আপনার সাথে যোগাযোগ করবে। আপনি যদি এখনই আরো কিছু অর্ডার করতে চান, তাহলে নিচের নাম্বারে কল করুন অথবা মেসেজ করুন।'),
            'call_url'        => $call !== '' ? 'tel:' . $call : null,
            'whatsapp_url'    => $digits !== '' ? 'https://wa.me/' . $digits : null,
            'call_number'     => $call,
            'whatsapp_number' => $whatsapp,
        ];
    }

    private function isFraud(?string $key, ?string $deviceId): bool
    {
        $keys = $deviceId
            ? Order::where('device_id', $deviceId)->whereNotNull('phone_key')->distinct()->pluck('phone_key')->all()
            : [];

        if ($key) {
            $keys[] = $key;
        }

        return $keys !== [] && $this->isListed($keys, 'blacklist');
    }

    private function isListed(array $keys, string $listType): bool
    {
        $values = collect($keys)
            ->flatMap(fn ($key) => ['0' . $key, '880' . $key, '+880' . $key])
            ->all();

        return FraudList::ofType('phone')
            ->where('list_type', $listType)
            ->whereIn('value', $values)
            ->exists();
    }

    private function windowHours(string $prefix, string $defaultValue, string $defaultUnit): int
    {
        $value = max(1, (int) Setting::get($prefix . '_value', $defaultValue));

        return Setting::get($prefix . '_unit', $defaultUnit) === 'days' ? $value * 24 : $value;
    }
}
