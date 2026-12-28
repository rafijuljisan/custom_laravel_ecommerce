<div x-show="activeTab === 'telegram'" class="space-y-5" style="display: none;">

    <label class="flex items-center justify-between gap-4 bg-gray-50 border border-gray-100 rounded-2xl px-5 py-4 cursor-pointer">
        <span>
            <span class="block text-sm font-bold text-gray-800">Enable Telegram notifications</span>
            <span class="block text-xs text-gray-500 mt-1">Send shop alerts to your Telegram chat or group.</span>
        </span>
        <input type="checkbox" wire:model="telegram_enabled" class="w-5 h-5 rounded border-gray-300 text-primary-600 focus:ring-primary-500">
    </label>

    <div>
        <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Bot Token</label>
        <input type="password" wire:model="telegram_bot_token" autocomplete="new-password" class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm font-mono bg-gray-50">
        <p class="text-xs text-gray-400 mt-1">From @BotFather.</p>
        @error('telegram_bot_token') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
    </div>

    <div>
        <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Chat ID</label>
        <input type="text" wire:model="telegram_chat_id" placeholder="e.g. 123456789 or -1001234567890" class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm font-mono bg-gray-50">
        <p class="text-xs text-gray-400 mt-1">Send /start to your bot (or add it to your group), then click "Detect Chat ID".</p>
        @error('telegram_chat_id') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
    </div>

    @if ($telegram_bot_username)
        <p class="text-xs font-bold text-emerald-600">Connected bot: {{ '@' . $telegram_bot_username }}</p>
    @endif

    <div class="flex flex-wrap gap-3">
        @foreach ([
            'testTelegramConnection'  => 'Test Connection',
            'detectTelegramChatId'    => 'Detect Chat ID',
            'sendTelegramTestMessage' => 'Send Test Message',
            'registerTelegramWebhook' => 'Enable Buttons',
        ] as $action => $label)
            <button type="button"
                    wire:click="{{ $action }}"
                    wire:loading.attr="disabled"
                    wire:target="{{ $action }}"
                    class="px-4 py-2 bg-white border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-60 shadow-sm transition">
                {{ $label }}
            </button>
        @endforeach
    </div>

    <p class="text-xs text-gray-400">Click "Save All Settings" to keep your changes.</p>
</div>
