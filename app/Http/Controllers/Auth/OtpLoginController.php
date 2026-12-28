<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\LoginAttempt;
use App\Models\User;
use App\Rules\ValidBangladeshiPhone;
use App\Services\SmsOtpService;
use App\Support\BdPhone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use RuntimeException;

class OtpLoginController extends Controller
{
    public function __construct(private SmsOtpService $otp)
    {
    }

    public function create(): View
    {
        abort_unless($this->otp->isEnabled(SmsOtpService::CUSTOMER), 404);

        return view('auth.otp-request');
    }

    public function send(Request $request): RedirectResponse
    {
        abort_unless($this->otp->isEnabled(SmsOtpService::CUSTOMER), 404);

        $request->validate(['phone' => ['required', 'string', 'max:20', new ValidBangladeshiPhone()]]);

        $number = BdPhone::normalize($request->input('phone'));
        $user   = $this->otp->customerFor($number);

        try {
            $user ? $this->otp->send($number, SmsOtpService::CUSTOMER) : $this->otp->reserve($number);
        } catch (\Throwable $e) {
            return back()->withInput()->withErrors(['phone' => $this->friendly($e)]);
        }

        $request->session()->put('login.otp', [
            'type'     => SmsOtpService::CUSTOMER,
            'phone'    => $number,
            'user_id'  => $user?->id,
            'remember' => $request->boolean('remember'),
        ]);

        return redirect()->route('otp.verify');
    }

    public function verifyForm(Request $request): View|RedirectResponse
    {
        $pending = $request->session()->get('login.otp');

        if (! $pending) {
            return redirect()->route('login');
        }

        return view('auth.otp-verify', ['maskedPhone' => substr($pending['phone'], 0, 3) . '******' . substr($pending['phone'], -2)]);
    }

    public function verify(Request $request): RedirectResponse
    {
        $request->validate(['code' => ['required', 'digits:6']]);

        $pending = $request->session()->get('login.otp');

        if (! $pending) {
            return redirect()->route('login');
        }

        $user  = $pending['user_id'] ? User::find($pending['user_id']) : null;
        $valid = $this->otp->verify($pending['phone'], $pending['type'], $request->input('code'));

        if (! $valid || ! $user || $user->isLocked()) {
            $this->logAttempt($request, $user, $pending['phone'], 'failed', 'otp_invalid_code');

            return back()->withErrors(['code' => 'The code is wrong or has expired.']);
        }

        $request->session()->forget('login.otp');

        if ($pending['type'] === SmsOtpService::CUSTOMER && $user->hasEnabledTwoFactorAuthentication()) {
            $request->session()->put('login.2fa.user_id', $user->id);
            $request->session()->put('login.2fa.remember', $pending['remember']);

            return redirect()->route('two-factor.challenge');
        }

        Auth::login($user, $pending['remember']);
        $request->session()->regenerate();
        $user->resetFailedLogins();
        $this->logAttempt($request, $user, $pending['phone'], 'success', 'otp_verified');

        return redirect()->intended(route('dashboard', absolute: false));
    }

    public function resend(Request $request): RedirectResponse
    {
        $pending = $request->session()->get('login.otp');

        if (! $pending) {
            return redirect()->route('login');
        }

        try {
            $pending['user_id']
                ? $this->otp->send($pending['phone'], $pending['type'])
                : $this->otp->reserve($pending['phone']);
        } catch (\Throwable $e) {
            return back()->withErrors(['code' => $this->friendly($e)]);
        }

        return back()->with('status', 'A new code has been sent.');
    }

    private function friendly(\Throwable $e): string
    {
        Log::warning('OTP send failed: ' . $e->getMessage());

        return $e instanceof RuntimeException && str_contains($e->getMessage(), 'code')
            ? $e->getMessage()
            : 'Could not send the code. Please try again.';
    }

    private function logAttempt(Request $request, ?User $user, string $phone, string $status, string $reason): void
    {
        LoginAttempt::create([
            'user_id'    => $user?->id,
            'email'      => $user?->email ?? $phone,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'status'     => $status,
            'reason'     => $reason,
        ]);
    }
}
