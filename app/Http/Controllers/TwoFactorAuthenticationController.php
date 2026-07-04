<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TwoFactorAuthenticationController extends Controller
{
    public function enable(Request $request): RedirectResponse
    {
        $user = $request->user();
        $google2fa = app('pragmarx.google2fa');

        $user->forceFill([
            'two_factor_secret' => $google2fa->generateSecretKey(),
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        return redirect()->route('profile.edit')->with('status', 'two-factor-pending');
    }

    public function confirm(Request $request): RedirectResponse
    {
        $request->validate(['code' => ['required', 'string']]);

        $user = $request->user();
        $google2fa = app('pragmarx.google2fa');

        if (! $user->two_factor_secret || ! $google2fa->verifyKey($user->two_factor_secret, $request->input('code'))) {
            throw ValidationException::withMessages([
                'code' => 'The provided two-factor code is invalid.',
            ]);
        }

        $user->forceFill([
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => Collection::times(
                8,
                fn () => Str::random(10) . '-' . Str::random(10)
            )->all(),
        ])->save();

        return redirect()->route('profile.edit')->with('status', 'two-factor-confirmed');
    }

    public function disable(Request $request): RedirectResponse
    {
        $request->user()->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        return redirect()->route('profile.edit')->with('status', 'two-factor-disabled');
    }

    public function recoveryCodes(Request $request): JsonResponse
    {
        return response()->json($request->user()->two_factor_recovery_codes ?? []);
    }
}
