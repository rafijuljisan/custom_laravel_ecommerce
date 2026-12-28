<x-layouts.shop>
    <x-auth-theme-styles />
    <div class="auth-page flex flex-col items-center py-12 sm:py-20 bg-gray-50">
        <div class="w-full sm:max-w-md px-6 py-8 bg-white shadow-lg sm:rounded-2xl border border-gray-100">
            <h2 class="text-2xl font-bold text-gray-900 text-center">Log in with phone</h2>
            <form method="POST" action="{{ route('otp.send') }}" class="mt-6 space-y-4">
                @csrf
                <div>
                    <x-input-label for="phone" value="Mobile number" />
                    <x-text-input id="phone" name="phone" type="tel" class="block mt-1 w-full" :value="old('phone')" placeholder="01XXXXXXXXX" required autofocus />
                    <x-input-error :messages="$errors->get('phone')" class="mt-2" />
                </div>
                <label class="inline-flex items-center gap-2 text-sm text-gray-600">
                    <input type="checkbox" name="remember" value="1" class="rounded border-gray-300"> Remember me
                </label>
                <button type="submit" class="w-full py-2.5 bg-primary-600 text-white rounded-md text-sm font-semibold">Send code</button>
            </form>
            <a href="{{ route('login') }}" class="block mt-4 text-center text-sm underline text-gray-600">Log in with email</a>
        </div>
    </div>
</x-layouts.shop>
