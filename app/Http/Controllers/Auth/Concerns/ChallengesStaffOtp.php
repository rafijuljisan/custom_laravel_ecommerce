<?php

namespace App\Http\Controllers\Auth\Concerns;

use App\Models\User;
use App\Services\SmsOtpService;
use App\Support\BdPhone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

trait ChallengesStaffOtp
{
    /** Returns a redirect when login must stop for an SMS code (or fail), otherwise null. */
    protected function staffOtpChallenge(Request $request, User $user, bool $remember): ?RedirectResponse
    {
        $otp = app(SmsOtpService::class);

        if (! $otp->isEnabled(SmsOtpService::ADMIN) || ! $otp->isStaff($user)) {
            return null;
        }

        if (Auth::guard('web')->check()) {
            Auth::guard('web')->logout();
        }

        $number = BdPhone::normalize($user->phone);

        if (! $number) {
            return redirect()->route('login')->withErrors([
                'email' => 'Your account has no valid mobile number. Ask the super admin to add one.',
            ]);
        }

        try {
            $otp->send($number, SmsOtpService::ADMIN);
        } catch (\Throwable $e) {
            Log::warning('Admin OTP send failed: ' . $e->getMessage());

            // A code sent moments ago is still valid, so only stop when there is none.
            if (! $otp->hasCode($number, SmsOtpService::ADMIN)) {
                return redirect()->route('login')->withErrors([
                    'email' => 'Could not send the login code. Please try again.',
                ]);
            }
        }

        $request->session()->put('login.otp', [
            'type'     => SmsOtpService::ADMIN,
            'phone'    => $number,
            'user_id'  => $user->id,
            'remember' => $remember,
        ]);

        return redirect()->route('otp.verify');
    }
}
