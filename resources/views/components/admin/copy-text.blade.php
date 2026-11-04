@props(['text'])

@if (filled($text))
    <button type="button"
        x-data="{
            copied: false,
            copy() {
                const value = this.$el.dataset.copy;
                const done = () => {
                    this.copied = true;
                    setTimeout(() => this.copied = false, 1500);
                };

                if (navigator.clipboard && window.isSecureContext) {
                    navigator.clipboard.writeText(value).then(done).catch(() => this.fallback(value, done));
                } else {
                    this.fallback(value, done);
                }
            },
            fallback(value, done) {
                const el = document.createElement('textarea');
                el.value = value;
                el.setAttribute('readonly', '');
                el.style.position = 'fixed';
                el.style.opacity = '0';
                document.body.appendChild(el);
                el.select();
                el.setSelectionRange(0, value.length);
                try {
                    if (document.execCommand('copy')) done();
                } catch (e) {}
                document.body.removeChild(el);
            }
        }"
        data-copy="{{ $text }}"
        x-on:click.stop="copy()"
        title="Tap to copy"
        aria-label="Copy {{ $text }}"
        {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 text-left hover:text-primary-600 active:text-primary-700 transition']) }}>
        <span>{{ $text }}</span>
        <svg x-show="! copied" class="w-3.5 h-3.5 text-gray-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
        <svg x-show="copied" x-cloak class="w-3.5 h-3.5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
        <span x-show="copied" x-cloak class="text-[10px] font-bold text-emerald-600">Copied</span>
    </button>
@endif
