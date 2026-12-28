<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\SmsLog;
use App\Models\User;
use App\Support\BdPhone;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use RuntimeException;

class SmsOtpService
{
    public const CUSTOMER = 'customer';
    public const ADMIN    = 'admin';

    private const TTL          = 300;
    private const MAX_ATTEMPTS = 5;

    public function __construct(private SmsGatewayService $gateway, private SmsTemplates $templates)
    {
    }

    public function isEnabled(string $type): bool
    {
        return (bool) (int) Setting::get("sms_otp_{$type}_enabled", '0');
    }

    public function isStaff(User $user): bool
    {
        return $user->is_admin || $user->roles()->exists() || $user->getAllPermissions()->isNotEmpty();
    }

    /** Phone login is allowed only when exactly one unlocked, non-staff account has the number. */
    public function customerFor(string $number): ?User
    {
        $matches = User::where('phone', 'like', '%' . substr($number, -3))
            ->get()
            ->filter(fn (User $user) => BdPhone::normalize($user->phone) === $number)
            ->values();

        if ($matches->count() !== 1) {
            return null;
        }

        $user = $matches->first();

        return ($this->isStaff($user) || $user->isLocked()) ? null : $user;
    }

    /** Applies the send limits. Also used for unknown numbers, so they behave the same. */
    public function reserve(string $number): void
    {
        if (RateLimiter::tooManyAttempts("sms-otp-wait:{$number}", 1)) {
            throw new RuntimeException('Wait a minute before asking for another code.');
        }

        if (RateLimiter::tooManyAttempts("sms-otp-hour:{$number}", 5)) {
            throw new RuntimeException('Too many codes were requested. Try again later.');
        }

        RateLimiter::hit("sms-otp-wait:{$number}", 60);
        RateLimiter::hit("sms-otp-hour:{$number}", 3600);
    }

    public function send(string $number, string $type): void
    {
        $this->reserve($number);

        $code = (string) random_int(100000, 999999);

        $this->gateway->send(
            phone: $number,
            text: $this->templates->otp($code),
            priority: SmsGatewayService::PRIORITY_URGENT,
            ttl: self::TTL,
            type: SmsLog::TYPE_OTP
        );

        Cache::put($this->key($number, $type), [
            'hash'     => Hash::make($code),
            'attempts' => 0,
            'expires'  => now()->addSeconds(self::TTL)->timestamp,
        ], self::TTL);
    }

    public function hasCode(string $number, string $type): bool
    {
        return Cache::has($this->key($number, $type));
    }

    public function verify(string $number, string $type, string $code): bool
    {
        $key = $this->key($number, $type);

        return Cache::lock("{$key}:lock", 5)->block(3, function () use ($key, $code) {
            $data = Cache::get($key);

            if (! $data || $data['expires'] <= now()->timestamp) {
                return false;
            }

            if (Hash::check($code, $data['hash'])) {
                Cache::forget($key);

                return true;
            }

            $data['attempts']++;

            $data['attempts'] >= self::MAX_ATTEMPTS
                ? Cache::forget($key)
                : Cache::put($key, $data, $data['expires'] - now()->timestamp);

            return false;
        });
    }

    private function key(string $number, string $type): string
    {
        return "sms_otp:{$type}:{$number}";
    }
}
