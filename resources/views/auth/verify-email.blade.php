<x-layouts.shop>
    <x-auth-theme-styles />
    {{-- Centered Auth Card Wrapper --}}
    <div class="auth-page flex flex-col sm:justify-center items-center py-12 sm:py-20 bg-gray-50">
        <div class="w-full sm:max-w-md px-6 py-8 bg-white shadow-lg overflow-hidden sm:rounded-2xl border border-gray-100">

            {{-- Form Header --}}
            <div class="mb-6 text-center">
                <h2 class="text-2xl font-bold text-gray-900">Verify Your Email</h2>
                <div class="w-12 h-1 bg-primary-600 mx-auto mt-3 rounded-full"></div>
            </div>

            <div class="mb-6 text-sm text-gray-600 leading-relaxed text-center">
                {{ __('Thanks for signing up! Before getting started, could you verify your email address by clicking on the link we just emailed to you? If you didn\'t receive the email, we will gladly send you another.') }}
            </div>

            @if (session('status') == 'verification-link-sent')
                <div class="mb-6 font-medium text-sm text-green-700 bg-green-50 p-3 rounded-lg text-center border border-green-200">
                    {{ __('A new verification link has been sent to the email address you provided during registration.') }}
                </div>
            @endif

            <div class="mt-4 flex flex-col sm:flex-row items-center justify-between gap-4">
                <form method="POST" action="{{ route('verification.send') }}" class="w-full sm:w-auto">
                    @csrf
                    <button type="submit" class="w-full sm:w-auto inline-flex justify-center items-center px-4 py-2.5 bg-primary-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-primary-700 focus:bg-primary-700 active:bg-primary-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2 transition ease-in-out duration-150">
                        {{ __('Resend Verification Email') }}
                    </button>
                </form>

                <form method="POST" action="{{ route('logout') }}" class="w-full sm:w-auto text-center">
                    @csrf
                    <button type="submit" class="underline text-sm text-gray-600 hover:text-primary-600 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500 transition">
                        {{ __('Log Out') }}
                    </button>
                </form>
            </div>

        </div>
    </div>
</x-layouts.shop>
