<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\SmsLog;
use App\Support\BdPhone;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class SmsGatewayService
{
    private const BASE_URL = 'https://api.sms-gate.app/3rdparty/v1';

    public const PRIORITY_NORMAL = 0;

    /** 100 and above skips the app's delays and limits. Use for OTP. */
    public const PRIORITY_URGENT = 100;

    public function isEnabled(): bool
    {
        return (bool) (int) Setting::get('sms_gateway_enabled', '0');
    }

    public function username(): string
    {
        return trim((string) Setting::get('sms_gateway_username', ''));
    }

    public function password(): string
    {
        $stored = (string) Setting::get('sms_gateway_password', '');

        if ($stored === '') {
            return '';
        }

        try {
            return Crypt::decryptString($stored);
        } catch (\Throwable $e) {
            Log::warning('SMS Gateway: the saved password could not be decrypted. Enter it again in Settings.');

            return '';
        }
    }

    public function hasPassword(): bool
    {
        return $this->password() !== '';
    }

    public function storePassword(string $password): void
    {
        Setting::set('sms_gateway_password', Crypt::encryptString($password));
    }

    /** Safe to call from business code: never throws, returns false on failure. */
    public function notify(string $phone, string $text, int $priority = self::PRIORITY_NORMAL): bool
    {
        if (! $this->isEnabled()) {
            return false;
        }

        try {
            $this->send($phone, $text, $priority);

            return true;
        } catch (\Throwable $e) {
            Log::warning('SMS Gateway notification failed: ' . $e->getMessage());

            return false;
        }
    }

    /**
     * Queues one SMS on the cloud server. "Queued" does not mean delivered.
     *
     * @param  array{username?: string, password?: string, sim?: string}  $overrides
     * @return array{id: string, state: string}
     */
    public function send(
        string $phone,
        string $text,
        int $priority = self::PRIORITY_NORMAL,
        int $ttl = 3600,
        array $overrides = [],
        string $type = SmsLog::TYPE_MANUAL,
        ?int $orderId = null
    ): array {
        $log = SmsLog::create([
            'phone'    => mb_substr(BdPhone::normalize($phone) ?? trim($phone), 0, 20),
            'message'  => $type === SmsLog::TYPE_OTP ? '[Login code hidden]' : $text,
            'type'     => $type,
            'status'   => 'queued',
            'order_id' => $orderId,
            'user_id'  => auth()->id(),
        ]);

        try {
            $result = $this->transmit($phone, $text, $priority, $ttl, $overrides);
        } catch (\Throwable $e) {
            $log->update(['status' => 'failed', 'error' => mb_substr($e->getMessage(), 0, 255)]);

            throw $e;
        }

        $log->update(['gateway_id' => $result['id']]);
        $log->advanceTo($result['state']);

        return $result;
    }

    public function registerWebhooks(string $url): void
    {
        foreach (['sent', 'delivered', 'failed'] as $event) {
            $this->call(
                fn (PendingRequest $http) => $http->post(self::BASE_URL . '/webhooks', [
                    'id'    => "store-sms-{$event}",
                    'url'   => $url,
                    'event' => "sms:{$event}",
                ]),
                []
            );
        }
    }

    private function transmit(
        string $phone,
        string $text,
        int $priority = self::PRIORITY_NORMAL,
        int $ttl = 3600,
        array $overrides = []
    ): array {
        $number = BdPhone::normalize($phone);

        if ($number === null) {
            throw new RuntimeException('Enter a valid Bangladeshi mobile number.');
        }

        if (trim($text) === '') {
            throw new RuntimeException('The message is empty.');
        }

        $payload = [
            'textMessage'  => ['text' => $text],
            'phoneNumbers' => ['+88' . $number],
            'priority'     => $priority,
            'ttl'          => $ttl,
        ];

        $sim = (string) ($overrides['sim'] ?? Setting::get('sms_gateway_sim', ''));

        if ($sim !== '') {
            $payload['simNumber'] = (int) $sim;
        }

        $response = $this->call(
            fn (PendingRequest $http) => $http->post(self::BASE_URL . '/messages', $payload),
            $overrides
        );

        $id = (string) $response->json('id', '');

        if ($id === '') {
            throw new RuntimeException('SMS Gateway accepted the request but returned no message ID.');
        }

        return ['id' => $id, 'state' => (string) $response->json('state', 'Pending')];
    }

    /**
     * @param  array{username?: string, password?: string}  $overrides
     * @return array{state: string, error: ?string}
     */
    public function status(string $messageId, array $overrides = []): array
    {
        $response = $this->call(
            fn (PendingRequest $http) => $http->get(self::BASE_URL . '/messages/' . rawurlencode($messageId)),
            $overrides
        );

        return [
            'state' => (string) $response->json('state', 'Unknown'),
            'error' => $response->json('recipients.0.error'),
        ];
    }

    private function call(callable $request, array $overrides): Response
    {
        $username = trim((string) ($overrides['username'] ?? '')) ?: $this->username();
        $password = (string) ($overrides['password'] ?? '') ?: $this->password();

        if ($username === '' || $password === '') {
            throw new RuntimeException('Add the SMS Gateway username and password first.');
        }

        try {
            $response = $request(
                Http::withBasicAuth($username, $password)->acceptJson()->asJson()->timeout(15)
            );
        } catch (ConnectionException $e) {
            throw new RuntimeException('Could not reach SMS Gateway. Please check the server connection.');
        }

        if ($response->status() === 401) {
            throw new RuntimeException('SMS Gateway rejected the username or password.');
        }

        if (! $response->successful()) {
            throw new RuntimeException(
                'SMS Gateway: ' . ($response->json('message') ?? 'request failed (HTTP ' . $response->status() . ')')
            );
        }

        return $response;
    }
}
