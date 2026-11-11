<x-layouts.shop>
    <x-auth-theme-styles />
    {{-- Centered Auth Card Wrapper --}}
    <div class="auth-page flex flex-col sm:justify-center items-center py-12 sm:py-20 bg-gray-50">
        <div class="w-full sm:max-w-md px-6 py-8 bg-white shadow-lg overflow-hidden sm:rounded-2xl border border-gray-100">

            {{-- Form Header --}}
            <div class="mb-6 text-center">
                <h2 class="text-2xl font-bold text-gray-900">Forgot Password</h2>
                <div class="w-12 h-1 bg-primary-600 mx-auto mt-3 rounded-full"></div>
            </div>

            <div class="mb-6 text-sm text-gray-600 leading-relaxed text-center">
                {{ __('No problem. Just let us know your email address and we will email you a password reset link that will allow you to choose a new one.') }}
            </div>

            <!-- Session Status -->
            <x-auth-session-status class="mb-6 text-center" :status="session('status')" />

            <form method="POST" action="{{ route('password.email') }}">
                @csrf

                <!-- Email Address -->
                <div>
                    <x-input-label for="email" :value="__('Email')" class="text-gray-700" />
                    <x-text-input id="email"
                                  class="block mt-1 w-full focus:border-primary-500 focus:ring-primary-500"
                                  type="email"
                                  name="email"
                                  :value="old('email')"
                                  required autofocus />
                    <x-input-error :messages="$errors->get('email')" class="mt-2" />
                </div>

                <!-- Actions -->
                <div class="flex flex-col-reverse sm:flex-row items-center justify-between gap-4 mt-6">
                    <a class="underline text-sm text-gray-600 hover:text-primary-600 transition" href="{{ route('login') }}">
                        {{ __('Back to login') }}
                    </a>

                    <button type="submit" class="w-full sm:w-auto inline-flex justify-center items-center px-6 py-2.5 bg-primary-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-primary-700 focus:bg-primary-700 active:bg-primary-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2 transition ease-in-out duration-150">
                        {{ __('Email Reset Link') }}
                    </button>
                </div>
            </form>

        </div>
    </div>
</x-layouts.shop>
