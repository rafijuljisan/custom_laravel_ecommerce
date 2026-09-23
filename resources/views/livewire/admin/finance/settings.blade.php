<div class="space-y-6 max-w-3xl">

    <div>
        <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Finance Settings</h1>
        <p class="text-sm text-gray-500 mt-1">Rules that control how the finance module behaves. Changes are recorded in the activity log.</p>
    </div>

    @if (session('success'))
        <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-100 text-sm font-semibold text-emerald-700">{{ session('success') }}</div>
    @endif

    <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6 space-y-6">

        <div>
            <label class="block text-xs font-bold text-gray-600 mb-1">Currency Symbol</label>
            <input type="text" wire:model="currency_symbol" @disabled(! $canEdit)
                   class="w-32 rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500 disabled:bg-gray-50">
            <p class="text-[11px] text-gray-400 mt-1">Display only. The currency code stays {{ config('finance.currency.code') }}.</p>
            @error('currency_symbol') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-xs font-bold text-gray-600 mb-1">Expense Approval Threshold ({{ $currency_symbol }})</label>
            <input type="number" step="0.01" min="0" wire:model="expense_approval_threshold" @disabled(! $canEdit)
                   class="w-48 rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500 disabled:bg-gray-50">
            <p class="text-[11px] text-gray-400 mt-1">Expenses at or above this amount need approval by a user with the approve permission. Set 0 to require approval for every expense.</p>
            @error('expense_approval_threshold') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
        </div>

        <label class="flex items-start gap-3 cursor-pointer">
            <input type="checkbox" wire:model="auto_create_periods" @disabled(! $canEdit)
                   class="mt-0.5 rounded border-gray-300 text-primary-600 focus:ring-primary-500">
            <span>
                <span class="block text-sm font-bold text-gray-800">Create monthly periods automatically</span>
                <span class="block text-[11px] text-gray-400 mt-0.5">When an entry is posted in a month with no period, create that calendar month. If off, periods must be created by hand first.</span>
            </span>
        </label>

        <label class="flex items-start gap-3 cursor-pointer">
            <input type="checkbox" wire:model="allow_negative_balance" @disabled(! $canEdit)
                   class="mt-0.5 rounded border-gray-300 text-primary-600 focus:ring-primary-500">
            <span>
                <span class="block text-sm font-bold text-gray-800">Allow accounts to go negative</span>
                <span class="block text-[11px] text-gray-400 mt-0.5">If off, payments that would overdraw an account are blocked.</span>
            </span>
        </label>

        <label class="flex items-start gap-3 cursor-pointer">
            <input type="checkbox" wire:model="allow_self_approval" @disabled(! $canEdit)
                   class="mt-0.5 rounded border-gray-300 text-primary-600 focus:ring-primary-500">
            <span>
                <span class="block text-sm font-bold text-gray-800">Allow self-approval</span>
                <span class="block text-[11px] text-gray-400 mt-0.5">If on, someone holding the approve permission can approve expenses they created themselves (useful when there is only one owner). Keep it off to enforce a second pair of eyes.</span>
            </span>
        </label>

        <div>
            <label class="block text-xs font-bold text-gray-600 mb-1">Track orders from</label>
            <input type="date" wire:model="orders_start_date" @disabled(! $canEdit)
                   class="w-48 rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500 disabled:bg-gray-50">
            <p class="text-[11px] text-gray-400 mt-1">Set this to the day you started using Finance. Delivered orders created before it are left out of "awaiting payout", so old, already-paid orders don't show up as money the couriers owe you.</p>
            @error('orders_start_date') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
        </div>

        @if ($canEdit)
            <div class="pt-2">
                <button type="button" wire:click="save" wire:loading.attr="disabled"
                        class="px-5 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition shadow-sm">
                    Save Settings
                </button>
            </div>
        @else
            <p class="text-xs text-gray-400">You can view these settings but not change them.</p>
        @endif
    </div>
</div>
