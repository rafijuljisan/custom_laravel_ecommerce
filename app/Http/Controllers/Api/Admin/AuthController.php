<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Facades\Socialite;

class AuthController extends Controller
{
    /**
     * Mobile admin login — issues a Sanctum personal access token.
     *
     * NOTE: The web app's two-factor-challenge flow is intentionally NOT
     * enforced here. This endpoint is for internal staff only. Before
     * distributing the app outside a small trusted team, add a `code`
     * field here and verify it against the same 2FA columns your
     * TwoFactorChallengeController uses.
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'       => 'required|email',
            'password'    => 'required|string',
            'device_name' => 'nullable|string|max:255',
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        if (! $user->is_admin && $user->getAllPermissions()->isEmpty()) {
            throw ValidationException::withMessages([
                'email' => ['This account does not have admin panel access.'],
            ]);
        }

        // One token per device — re-logging in on the same phone replaces
        // the old token instead of piling up unused ones.
        $deviceName = $credentials['device_name'] ?? 'mobile-app';
        $user->tokens()->where('name', $deviceName)->delete();

        $token = $user->createToken($deviceName)->plainTextToken;

        return response()->json([
            'token' => $token,
            'user'  => $this->userPayload($user),
        ]);
    }

    /**
     * Verifies a Google access token and issues a Sanctum token.
     */
    public function googleLogin(Request $request)
    {
        $request->validate([
            'provider_token' => 'required|string',
            'device_name'    => 'nullable|string|max:255',
        ]);

        try {
            // Verify the access token directly with Google
            $googleUser = Socialite::driver('google')->stateless()->userFromToken($request->provider_token);
        } catch (\Exception $e) {
            throw ValidationException::withMessages([
                'email' => ['Invalid or expired Google token.'],
            ]);
        }

        $user = User::where('email', $googleUser->getEmail())->first();

        if (! $user) {
            throw ValidationException::withMessages([
                'email' => ['No account found for this Google email address.'],
            ]);
        }

        if (! $user->is_admin && $user->getAllPermissions()->isEmpty()) {
            throw ValidationException::withMessages([
                'email' => ['This account does not have admin panel access.'],
            ]);
        }

        $deviceName = $request->device_name ?? 'mobile-app';
        $user->tokens()->where('name', $deviceName)->delete();

        $token = $user->createToken($deviceName)->plainTextToken;

        return response()->json([
            'token' => $token,
            'user'  => $this->userPayload($user),
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'Logged out.']);
    }

    public function me(Request $request)
    {
        return response()->json(['user' => $this->userPayload($request->user())]);
    }

    private function userPayload(User $user): array
    {
        return [
            'id'          => $user->id,
            'name'        => $user->name,
            'email'       => $user->email,
            'is_admin'    => (bool) $user->is_admin,
            'permissions' => $user->getAllPermissions()->pluck('name')->values(),
        ];
    }
}
