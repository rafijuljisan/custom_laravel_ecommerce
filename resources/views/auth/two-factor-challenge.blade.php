<x-layouts.shop>
    <x-auth-theme-styles />
    <div class="auth-page flex flex-col sm:justify-center items-center py-12 sm:py-20 bg-gray-50">
        <div class="w-full sm:max-w-md px-6 py-8 bg-white shadow-lg overflow-hidden sm:rounded-2xl border border-gray-100" x-data="{ recovery: false }">
            <div class="mb-6 text-center">
                <h2 class="text-2xl font-bold text-gray-900">Two-Factor Authentication</h2>
                <p class="text-sm text-gray-600 mt-1" x-show="!recovery">Enter the code from your authenticator app.</p>
                <p class="text-sm text-gray-600 mt-1" x-show="recovery" style="display:none;">Enter one of your recovery codes.</p>
            </div>

            <x-auth-session-status class="mb-4" :status="session('status')" />

            <form method="POST" action="{{ route('two-factor.challenge.store') }}">
                @csrf

                <div x-show="!recovery">
                    <x-input-label for="code" value="Authentication Code" class="text-gray-700" />
                    <x-text-input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code"
                                  class="block mt-1 w-full focus:border-primary-500 focus:ring-primary-500" autofocus />
                    <x-input-error :messages="$errors->get('code')" class="mt-2" />
                </div>

                <div x-show="recovery" style="display:none;">
                    <x-input-label for="recovery_code" value="Recovery Code" class="text-gray-700" />
                    <x-text-input id="recovery_code" name="recovery_code" type="text"
                                  class="block mt-1 w-full focus:border-primary-500 focus:ring-primary-500" />
                    <x-input-error :messages="$errors->get('recovery_code')" class="mt-2" />
                </div>

                <div class="flex items-center justify-between mt-6">
                    <button type="button" @click="recovery = !recovery" class="underline text-sm text-gray-600 hover:text-primary-600">
                        <span x-show="!recovery">Use a recovery code</span>
                        <span x-show="recovery" style="display:none;">Use an authentication code</span>
                    </button>

                    <button type="submit" class="inline-flex items-center px-6 py-2.5 bg-primary-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-primary-700 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2 transition">
                        Verify
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-layouts.shop>
