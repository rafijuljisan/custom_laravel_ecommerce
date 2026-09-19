<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Resolves a guest checkout's name/email/phone into a User record —
 * matching an existing customer by phone OR email, auto-creating a new
 * customer record when nothing matches, and surfacing a "conflict" when
 * phone and email point to two different existing accounts so the caller
 * can ask the customer which one to use.
 */
class CustomerResolverService
{
    /**
     * @param  string|null  $choice  'phone' | 'email' | 'new' | null — only
     *                               meaningful when resolving a conflict.
     * @return array{status: 'resolved'|'conflict', user: ?User, conflict: ?array}
     */
    public function resolve(string $name, ?string $email, ?string $phone, ?string $choice = null): array
    {
        $email = ($email !== null && trim($email) !== '') ? trim($email) : null;
        $phone = ($phone !== null && trim($phone) !== '') ? $this->normalizePhone($phone) : null;

        return DB::transaction(function () use ($name, $email, $phone, $choice) {
            $phoneUser = $phone ? User::where('phone', $phone)->lockForUpdate()->first() : null;
            $emailUser = $email ? User::where('email', $email)->lockForUpdate()->first() : null;

            // Both matched the same account — just fill in any missing field.
            if ($phoneUser && $emailUser && $phoneUser->id === $emailUser->id) {
                return $this->fillAndReturn($phoneUser, $email, $phone);
            }

            // Both matched, but two DIFFERENT accounts — genuine conflict.
            if ($phoneUser && $emailUser && $phoneUser->id !== $emailUser->id) {
                if ($choice === 'phone') {
                    return $this->fillAndReturn($phoneUser, $email, $phone);
                }
                if ($choice === 'email') {
                    return $this->fillAndReturn($emailUser, $email, $phone);
                }
                if ($choice === 'new') {
                    return $this->createAndReturn($name, $email, $phone);
                }

                return [
                    'status'   => 'conflict',
                    'user'     => null,
                    'conflict' => [
                        'masked_email' => $this->maskEmail($emailUser->email),
                    ],
                ];
            }

            if ($phoneUser) {
                return $this->fillAndReturn($phoneUser, $email, $phone);
            }

            if ($emailUser) {
                return $this->fillAndReturn($emailUser, $email, $phone);
            }

            return $this->createAndReturn($name, $email, $phone);
        });
    }

    private function fillAndReturn(User $user, ?string $email, ?string $phone): array
    {
        $dirty = [];
        if (! $user->phone && $phone) {
            $dirty['phone'] = $phone;
        }
        if (! $user->email && $email) {
            $dirty['email'] = $email;
        }
        if ($dirty) {
            $user->update($dirty);
        }

        return ['status' => 'resolved', 'user' => $user, 'conflict' => null];
    }

    private function createAndReturn(string $name, ?string $email, ?string $phone): array
    {
        $user = User::create([
            'name'     => $name,
            // users.email is assumed NOT NULL + unique for login purposes.
            // Guests who didn't supply an email get a non-deliverable
            // placeholder so account creation never fails; it gets replaced
            // automatically the next time this phone number is matched with
            // a real email address (see fillAndReturn()).
            'email'    => $email ?? $this->placeholderEmail($phone),
            'phone'    => $phone,
            'password' => Hash::make(Str::random(32)),
            'is_admin' => false,
        ]);

        return ['status' => 'resolved', 'user' => $user, 'conflict' => null];
    }

    private function placeholderEmail(?string $phone): string
    {
        return 'guest_' . ($phone ?: Str::random(8)) . '_' . Str::random(6) . '@guest.local';
    }

    private function maskEmail(string $email): string
    {
        [$local, $domain] = array_pad(explode('@', $email, 2), 2, '');
        $visible = mb_substr($local, 0, 1);

        return $visible . str_repeat('*', max(strlen($local) - 1, 3)) . '@' . $domain;
    }

    private function normalizePhone(string $phone): string
    {
        $phone = preg_replace('/[\s\-\(\)]/', '', $phone);

        if (str_starts_with($phone, '+880')) {
            $phone = '0' . substr($phone, 4);
        }

        if (str_starts_with($phone, '880') && strlen($phone) === 13) {
            $phone = '0' . substr($phone, 3);
        }

        return $phone;
    }
}
