<section>
    <header>
        <h2 class="text-lg font-medium text-gray-900">
            {{ __('Two-Factor Authentication') }}
        </h2>

        <p class="mt-1 text-sm text-gray-600">
            {{ __('Add additional security to your account using an authenticator app.') }}
        </p>
    </header>

    <div class="mt-6">
        @if (session('status') === 'two-factor-pending')
            @php
                $google2fa = app('pragmarx.google2fa');
                $qrCodeUrl = $google2fa->getQRCodeUrl(
                    config('app.name'),
                    $user->email,
                    $user->two_factor_secret
                );
                $writer = new \BaconQrCode\Writer(
                    new \BaconQrCode\Renderer\ImageRenderer(
                        new \BaconQrCode\Renderer\RendererStyle\RendererStyle(200),
                        new \BaconQrCode\Renderer\Image\SvgImageBackEnd
                    )
                );
                $qrSvg = $writer->writeString($qrCodeUrl);
            @endphp

            <div class="p-4 bg-gray-50 rounded-lg border border-gray-200">
                <p class="text-sm text-gray-700 mb-3">
                    {{ __('Scan this QR code with your authenticator app, then enter the 6-digit code to confirm.') }}
                </p>

                <div class="w-48 h-48 bg-white p-2 rounded-lg border border-gray-200 mb-4">
                    {!! $qrSvg !!}
                </div>

                <form method="POST" action="{{ route('two-factor.confirm') }}" class="flex items-end gap-3">
                    @csrf

                    <div class="flex-1">
                        <x-input-label for="two_factor_code" :value="__('Authentication Code')" />
                        <x-text-input
                            id="two_factor_code"
                            name="code"
                            type="text"
                            inputmode="numeric"
                            autocomplete="one-time-code"
                            class="mt-1 block w-full"
                            autofocus
                        />
                        <x-input-error class="mt-2" :messages="$errors->get('code')" />
                    </div>

                    <x-primary-button>{{ __('Confirm') }}</x-primary-button>
                </form>
            </div>
        @elseif ($user->hasEnabledTwoFactorAuthentication())
            <div class="p-4 bg-green-50 border border-green-200 rounded-lg">
                <p class="text-sm text-green-800 font-medium">
                    {{ __('Two-factor authentication is enabled.') }}
                </p>

                @if (session('status') === 'two-factor-confirmed')
                    <div class="mt-4">
                        <p class="text-sm text-gray-700 font-medium mb-2">
                            {{ __('Save these recovery codes in a safe place. Each one can only be used once.') }}
                        </p>
                        <div class="grid grid-cols-2 gap-2 bg-white p-3 rounded-lg border border-gray-200 font-mono text-xs">
                            @foreach ($user->two_factor_recovery_codes ?? [] as $code)
                                <span>{{ $code }}</span>
                            @endforeach
                        </div>
                    </div>
                @endif

                <form method="POST" action="{{ route('two-factor.disable') }}" class="mt-4" onsubmit="return confirm('{{ __('Disable two-factor authentication?') }}');">
                    @csrf
                    @method('DELETE')
                    <x-danger-button>{{ __('Disable 2FA') }}</x-danger-button>
                </form>
            </div>
        @else
            <form method="POST" action="{{ route('two-factor.enable') }}">
                @csrf
                <x-primary-button>{{ __('Enable Two-Factor Authentication') }}</x-primary-button>
            </form>
        @endif
    </div>
</section>
