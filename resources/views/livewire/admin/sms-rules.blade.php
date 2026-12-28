<div class="space-y-4 border-t border-gray-100 pt-5 mt-5">
    <h3 class="text-sm font-bold text-gray-800">SMS rules</h3>

    <label class="flex items-center justify-between gap-4 bg-gray-50 border border-gray-100 rounded-2xl px-5 py-4">
        <span class="text-sm font-bold text-gray-800">Send SMS automatically when an order is shipped</span>
        <input type="checkbox" wire:model="autoShipped" class="w-5 h-5 rounded border-gray-300 text-primary-600">
    </label>

    @foreach (['otpCustomer' => 'OTP login for customers (phone and code)', 'otpAdmin' => 'OTP after password for admin and staff'] as $model => $label)
        <label class="flex items-center justify-between gap-4 bg-gray-50 border border-gray-100 rounded-2xl px-5 py-4">
            <span class="text-sm font-bold text-gray-800">{{ $label }}</span>
            <input type="checkbox" wire:model="{{ $model }}" @disabled(! auth()->user()->is_admin) class="w-5 h-5 rounded border-gray-300 text-primary-600">
        </label>
    @endforeach
    @error('otpAdmin') <p class="text-red-500 text-xs font-bold">{{ $message }}</p> @enderror

    <details class="border border-gray-200 rounded-2xl px-5 py-4">
        <summary class="text-sm font-bold text-gray-800 cursor-pointer">Message templates</summary>
        <p class="text-xs text-gray-400 mt-2">Use {name}, {order}, {total}, {status}, {tracking}, {store}. The login code message uses {code}.</p>

        @foreach ($templates as $key => $text)
            <div class="mt-3" wire:key="tpl-{{ $key }}">
                <label class="block text-xs font-bold text-gray-500 mb-1">{{ $key === 'otp' ? 'Login code' : \App\Models\Order::STATUS_META[$key]['label'] }}</label>
                <textarea wire:model="templates.{{ $key }}" rows="2" maxlength="500" class="w-full rounded-xl border border-gray-200 px-4 py-2 text-sm bg-gray-50"></textarea>
                @error('templates.' . $key) <p class="text-red-500 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
            </div>
        @endforeach
    </details>

    <div>
        <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Webhook signing key</label>
        <input type="password" wire:model="signingKey" wire:keydown.enter.prevent="save" autocomplete="new-password"
               placeholder="{{ $hasSigningKey ? 'Saved. Leave blank to keep it.' : 'From the app: Settings, Webhooks, Signing Key' }}"
               class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm font-mono bg-gray-50">
    </div>

    <div class="flex flex-wrap gap-3">
        <button type="button" wire:click="save" wire:loading.attr="disabled" class="px-4 py-2 bg-primary-600 text-white rounded-lg text-sm font-bold">Save SMS rules</button>
        <button type="button" wire:click="enableDeliveryUpdates" wire:loading.attr="disabled" class="px-4 py-2 bg-white border border-gray-300 rounded-lg text-sm font-medium text-gray-700">Enable delivery updates</button>
    </div>

    @if ($notice)
        <p class="text-xs font-bold {{ $noticeError ? 'text-red-600' : 'text-emerald-600' }}">{{ $notice }}</p>
    @endif
</div>
