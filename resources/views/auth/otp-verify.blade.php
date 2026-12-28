<x-layouts.shop>
    <x-auth-theme-styles />
    <div class="auth-page flex flex-col items-center py-12 sm:py-20 bg-gray-50">
        <div class="w-full sm:max-w-md px-6 py-8 bg-white shadow-lg sm:rounded-2xl border border-gray-100">
            <h2 class="text-2xl font-bold text-gray-900 text-center">Enter your code</h2>
            <p class="text-sm text-gray-600 text-center mt-1">If an account exists for {{ $maskedPhone }}, we sent a 6-digit code.</p>
            <x-auth-session-status class="mt-4" :status="session('status')" />
            <form method="POST" action="{{ route('otp.verify.store') }}" class="mt-6 space-y-4">
                @csrf
                <x-text-input name="code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6" class="block w-full text-center text-xl tracking-widest" required autofocus />
                <x-input-error :messages="$errors->get('code')" />
                <button type="submit" class="w-full py-2.5 bg-primary-600 text-white rounded-md text-sm font-semibold">Verify and log in</button>
            </form>
            <form method="POST" action="{{ route('otp.resend') }}" class="mt-4 text-center">
                @csrf
                <button type="submit" class="text-sm underline text-gray-600">Send a new code</button>
            </form>
        </div>
    </div>
</x-layouts.shop>
