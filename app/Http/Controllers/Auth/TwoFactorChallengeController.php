<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\LoginAttempt;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TwoFactorChallengeController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has('login.2fa.user_id')) {
            return redirect()->route('login');
        }

        return view('auth.two-factor-challenge');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'code' => ['nullable', 'string'],
            'recovery_code' => ['nullable', 'string'],
        ]);

        $userId = $request->session()->get('login.2fa.user_id');

        if (! $userId) {
            return redirect()->route('login');
        }

        $user = User::findOrFail($userId);

        if ($request->filled('recovery_code')) {
            $this->verifyRecoveryCode($request, $user);
        } else {
            $this->verifyAuthenticationCode($request, $user);
        }

        Auth::login($user, (bool) $request->session()->get('login.2fa.remember', false));
        $request->session()->forget(['login.2fa.user_id', 'login.2fa.remember']);
        $request->session()->regenerate();

        LoginAttempt::create([
            'user_id' => $user->id,
            'email' => $user->email,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'status' => 'success',
            'reason' => 'two_factor_verified',
        ]);

        return redirect()->intended(route('dashboard', absolute: false));
    }

    protected function verifyAuthenticationCode(Request $request, User $user): void
    {
        $google2fa = app('pragmarx.google2fa');

        $valid = $request->filled('code')
            && $user->two_factor_secret
            && $google2fa->verifyKey($user->two_factor_secret, $request->input('code'));

        if (! $valid) {
            LoginAttempt::create([
                'user_id' => $user->id,
                'email' => $user->email,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'status' => 'failed',
                'reason' => 'two_factor_invalid_code',
            ]);

            throw ValidationException::withMessages([
                'code' => 'The provided two-factor code is invalid.',
            ]);
        }
    }

    protected function verifyRecoveryCode(Request $request, User $user): void
    {
        $recoveryCodes = $user->two_factor_recovery_codes ?? [];

        $matched = collect($recoveryCodes)->first(
            fn ($code) => hash_equals($code, (string) $request->input('recovery_code'))
        );

        if (! $matched) {
            LoginAttempt::create([
                'user_id' => $user->id,
                'email' => $user->email,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'status' => 'failed',
                'reason' => 'two_factor_invalid_recovery_code',
            ]);

            throw ValidationException::withMessages([
                'recovery_code' => 'The provided recovery code is invalid.',
            ]);
        }

        $user->update([
            'two_factor_recovery_codes' => array_values(array_diff($recoveryCodes, [$matched])),
        ]);
    }
}
