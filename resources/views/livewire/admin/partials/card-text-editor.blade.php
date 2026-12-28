<details wire:ignore.self class="border border-gray-200 rounded-xl p-4"
    x-data="(() => {
        let timer = null, run = 0, field = null;

        return {
            open: false,
            loading: false,
            url: '',
            error: '',

            remember(el) {
                if (el.tagName === 'TEXTAREA') field = el;
            },

            insert(token) {
                const el = field ?? this.$refs.editor.querySelector('[data-field=message]');

                if (! field) el.setSelectionRange(el.value.length, el.value.length);

                const length = el.value.length - (el.selectionEnd - el.selectionStart) + token.length;

                if (length > el.maxLength) {
                    this.error = 'This box is limited to ' + el.maxLength + ' characters.';
                    return;
                }

                this.error = '';
                el.setRangeText(token, el.selectionStart, el.selectionEnd, 'end');
                el.dispatchEvent(new Event('input', { bubbles: true }));
                el.focus();
            },

            schedule() {
                clearTimeout(timer);
                timer = setTimeout(() => this.refresh(), 700);
            },

            async refresh() {
                const current = ++run;
                this.loading = true;

                try {
                    const result = await this.$wire.previewCard();

                    if (current !== run) return;

                    this.error = result.error ?? '';

                    if (result.pdf) {
                        const bytes = Uint8Array.from(atob(result.pdf), c => c.charCodeAt(0));

                        if (this.url) URL.revokeObjectURL(this.url);
                        this.url = URL.createObjectURL(new Blob([bytes], { type: 'application/pdf' }));
                    }
                } catch (e) {
                    if (current === run) this.error = 'The preview could not be loaded.';
                } finally {
                    if (current === run) this.loading = false;
                }
            },

            destroy() {
                clearTimeout(timer);
                if (this.url) URL.revokeObjectURL(this.url);
            },
        };
    })()"
    x-on:toggle="open = $el.open"
    x-effect="
        if (open) {
            JSON.stringify([
                $wire.cardTexts, $wire.code, $wire.code_mode, $wire.scope, $wire.type, $wire.value,
                $wire.min_spend, $wire.starts_at, $wire.expires_at, $wire.productIds,
                $wire.cardSize, $wire.cardWidth, $wire.cardHeight, $wire.cardMode, $wire.cardTheme,
                $wire.cardStyle, $wire.cardBackground, $wire.cardBanglaDigits, $wire.cardTextSize,
            ]);
            schedule();
        }
    ">
    <summary class="text-sm font-bold text-gray-700 cursor-pointer">Card text &amp; preview</summary>

    <div class="space-y-4 mt-3">
        <div x-ref="editor" x-on:focusin="remember($event.target)" class="space-y-3">
            <button type="button" wire:click="resetCardTexts" class="text-xs font-bold text-primary-600">Reset to default text</button>

            @foreach (['headline' => 'Headline', 'message' => 'Message', 'footer' => 'Footer', 'badge_label' => 'Badge label', 'code_label' => 'Code label'] as $key => $title)
                <div wire:key="card-text-{{ $key }}">
                    <label class="{{ $label }}">{{ $title }}</label>
                    <textarea wire:model="cardTexts.{{ $key }}" data-field="{{ $key }}" maxlength="300"
                        rows="{{ $key === 'message' ? 4 : 1 }}" class="{{ $input }}"></textarea>
                    @error('cardTexts.' . $key) <span class="text-red-500 text-xs font-bold">{{ $message }}</span> @enderror
                </div>
            @endforeach
        </div>

        <div class="bg-gray-50 border border-gray-200 rounded-xl p-3 space-y-2">
            <p class="text-sm font-bold text-gray-700">Insert dynamic fields</p>
            <p class="text-[11px] text-gray-400">Click inside a text box, then click a field to insert it there.</p>

            @foreach (\App\Support\WishCard::PLACEHOLDERS as $group => $fields)
                <div>
                    <p class="{{ $label }}">{{ $group }}</p>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach ($fields as $token => $title)
                            <button type="button" title="{{ $token }}" x-on:mousedown.prevent x-on:click="insert('{{ $token }}')"
                                class="text-xs px-2.5 py-1.5 rounded-lg border border-gray-200 bg-white hover:bg-primary-50">
                                + {{ $title }}
                            </button>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>

        <div class="space-y-2">
            <p class="text-sm font-bold text-gray-700">Live preview</p>

            <div class="flex flex-wrap items-center gap-2">
                @include('livewire.admin.partials.card-print-options')
            </div>

            <div wire:ignore class="space-y-2">
                <p x-show="! $wire.expires_at && ($wire.cardTexts.message ?? '').includes('{period}')" x-cloak
                    class="text-[11px] font-bold text-amber-600">
                    There is no end date, so the standard open-ended message replaces your Message text.
                </p>
                <p x-show="loading" x-cloak class="text-xs text-gray-500">Updating preview…</p>
                <p x-show="error" x-text="error" x-cloak class="text-xs font-bold text-red-500"></p>

                <template x-if="url">
                    <div class="space-y-1">
                        <iframe x-bind:src="url + '#toolbar=0&navpanes=0&view=Fit'" title="Card preview"
                            class="w-full h-72 rounded-xl border border-gray-200 bg-white"></iframe>
                        <a x-bind:href="url" target="_blank" class="text-xs font-bold text-primary-600">Open preview in new tab</a>
                    </div>
                </template>
            </div>
        </div>
    </div>
</details>
