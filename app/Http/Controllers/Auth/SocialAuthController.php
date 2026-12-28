<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\LoginAttempt;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class SocialAuthController extends Controller
{
    use \App\Http\Controllers\Auth\Concerns\ChallengesStaffOtp;

    protected array $allowedProviders = ['google', 'facebook'];

    public function redirect(string $provider): RedirectResponse
    {
        $this->ensureProviderIsAllowed($provider);

        return Socialite::driver($provider)->redirect();
    }

    public function callback(Request $request, string $provider): RedirectResponse
    {
        $this->ensureProviderIsAllowed($provider);

        try {
            $socialUser = Socialite::driver($provider)->user();
        } catch (\Throwable $e) {
            return redirect()->route('login')->withErrors([
                'email' => 'Unable to authenticate with ' . ucfirst($provider) . '. Please try again.',
            ]);
        }

        if (! $socialUser->getEmail()) {
            return redirect()->route('login')->withErrors([
                'email' => ucfirst($provider) . ' did not provide an email address. Please use another sign-in method.',
            ]);
        }

        $user = User::where('email', $socialUser->getEmail())->first();

        if ($user) {
            if (! $user->provider) {
                $user->forceFill([
                    'provider' => $provider,
                    'provider_id' => $socialUser->getId(),
                    'email_verified_at' => $user->email_verified_at ?? now(),
                ])->save();
            }
        } else {
            $user = User::create([
                'name' => $socialUser->getName() ?: $socialUser->getNickname() ?: 'User',
                'email' => $socialUser->getEmail(),
                'password' => null,
                'provider' => $provider,
                'provider_id' => $socialUser->getId(),
                'email_verified_at' => now(),
                'is_admin' => false,
            ]);
        }

        if ($user->isLocked()) {
            LoginAttempt::create([
                'user_id' => $user->id,
                'email' => $user->email,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'status' => 'locked',
                'reason' => 'account_locked',
            ]);

            return redirect()->route('login')->withErrors([
                'email' => 'This account is locked due to too many failed login attempts. Try again later.',
            ]);
        }

        if ($user->hasEnabledTwoFactorAuthentication()) {
            $request->session()->put('login.2fa.user_id', $user->id);
            $request->session()->put('login.2fa.remember', true);

            return redirect()->route('two-factor.challenge');
        }

        if ($challenge = $this->staffOtpChallenge($request, $user, true)) {
            return $challenge;
        }

        Auth::login($user, true);
        $request->session()->regenerate();
        $user->resetFailedLogins();

        LoginAttempt::create([
            'user_id' => $user->id,
            'email' => $user->email,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'status' => 'success',
            'reason' => $provider . '_login',
        ]);

        return redirect()->intended(route('dashboard', absolute: false));
    }

    protected function ensureProviderIsAllowed(string $provider): void
    {
        if (! in_array($provider, $this->allowedProviders, true)) {
            throw new NotFoundHttpException();
        }
    }
}
