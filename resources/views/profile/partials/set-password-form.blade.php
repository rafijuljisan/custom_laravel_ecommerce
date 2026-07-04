<section>
    <header>
        <h2 class="text-lg font-medium text-gray-900">
            {{ __('Set Password') }}
        </h2>

        <p class="mt-1 text-sm text-gray-600">
            {{ __('Your account was created via social login and has no password yet. Set one to also enable email/password sign-in.') }}
        </p>
    </header>

    <form method="post" action="{{ route('password.set') }}" class="mt-6 space-y-6">
        @csrf

        <div>
            <x-input-label for="set_password_password" :value="__('New Password')" />
            <x-text-input id="set_password_password" name="password" type="password" class="mt-1 block w-full" autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="set_password_password_confirmation" :value="__('Confirm Password')" />
            <x-text-input id="set_password_password_confirmation" name="password_confirmation" type="password" class="mt-1 block w-full" autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="flex items-center gap-4">
            <x-primary-button>{{ __('Set Password') }}</x-primary-button>

            @if (session('status') === 'password-set')
                <p x-data="{ show: true }" x-show="show" x-transition x-init="setTimeout(() => show = false, 2000)" class="text-sm text-gray-600">
                    {{ __('Saved.') }}
                </p>
            @endif
        </div>
    </form>
</section>
