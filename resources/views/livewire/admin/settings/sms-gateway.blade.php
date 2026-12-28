<div x-show="activeTab === 'sms'" class="space-y-5" style="display: none;">

    <label class="flex items-center justify-between gap-4 bg-gray-50 border border-gray-100 rounded-2xl px-5 py-4 cursor-pointer">
        <span>
            <span class="block text-sm font-bold text-gray-800">Enable SMS notifications</span>
            <span class="block text-xs text-gray-500 mt-1">Send shop SMS through your Android phone.</span>
        </span>
        <input type="checkbox" wire:model="sms_gateway_enabled" class="w-5 h-5 rounded border-gray-300 text-primary-600 focus:ring-primary-500">
    </label>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <div>
            <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Username</label>
            <input type="text" wire:model="sms_gateway_username" autocomplete="off" class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm font-mono bg-gray-50">
            <p class="text-xs text-gray-400 mt-1">Shown in the app under Cloud Server.</p>
            @error('sms_gateway_username') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Password</label>
            <input type="password" wire:model="sms_gateway_password" autocomplete="new-password"
                   placeholder="{{ $sms_gateway_has_password ? 'Saved. Leave blank to keep it.' : '' }}"
                   class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm font-mono bg-gray-50">
            @error('sms_gateway_password') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">SIM</label>
            <select wire:model="sms_gateway_sim" class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm bg-gray-50">
                <option value="">Phone default</option>
                <option value="1">SIM 1</option>
                <option value="2">SIM 2</option>
            </select>
            @error('sms_gateway_sim') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
        </div>
    </div>

    <div class="border-t border-gray-100 pt-5 space-y-4">
        <h3 class="text-sm font-bold text-gray-800">Send a test SMS</h3>

        <div>
            <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Mobile number</label>
            <input type="text" wire:model="sms_test_phone" wire:keydown.enter.prevent="sendSmsGatewayTest" placeholder="01XXXXXXXXX" class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm bg-gray-50">
            @error('sms_test_phone') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Message</label>
            <textarea wire:model="sms_test_message" rows="3" maxlength="500" class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm bg-gray-50"></textarea>
            <p class="text-xs text-gray-400 mt-1">Bangla text fits about 70 characters per SMS, English about 160.</p>
            @error('sms_test_message') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <button type="button" wire:click="sendSmsGatewayTest" wire:loading.attr="disabled" wire:target="sendSmsGatewayTest"
                    class="px-4 py-2 bg-white border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-60 shadow-sm transition">
                Send test SMS
            </button>

            @if ($sms_test_message_id)
                <button type="button" wire:click="checkSmsGatewayTest" wire:loading.attr="disabled" wire:target="checkSmsGatewayTest"
                        class="px-4 py-2 bg-white border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-60 shadow-sm transition">
                    Check status
                </button>
                <span class="text-xs font-bold text-gray-600">Status: {{ $sms_test_status }}</span>
            @endif
        </div>
    </div>

    <p class="text-xs text-gray-400">Click "Save All Settings" to keep your changes.</p>
</div>
