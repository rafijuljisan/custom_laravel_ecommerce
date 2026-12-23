<div class="rounded-2xl border border-sky-100 bg-sky-50/60 p-4 sm:p-5 space-y-4">
    <h3 class="text-sm font-bold text-sky-800">Webhook</h3>

    @include('livewire.admin.settings.courier-field', ['type' => 'text'])

    <div x-data="{ state: 'Copy', url: @js(url($path)) }">
        <p class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Callback URL</p>
        <div class="flex flex-col sm:flex-row gap-2">
            <code class="flex-1 break-all rounded-xl border border-sky-100 bg-white px-4 py-3 text-xs font-mono" x-text="url"></code>
            <button type="button"
                    @click="navigator.clipboard ? navigator.clipboard.writeText(url).then(() => state = 'Copied', () => state = 'Copy failed') : state = 'Copy by hand'"
                    class="rounded-xl bg-sky-600 hover:bg-sky-700 px-4 py-2.5 text-xs font-bold text-white"
                    x-text="state"></button>
        </div>
    </div>
</div>
