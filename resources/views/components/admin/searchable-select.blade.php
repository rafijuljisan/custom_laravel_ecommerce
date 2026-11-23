@props([
    'model',
    'options'     => [],
    'placeholder' => 'Select or search…',
    'disabled'    => false,
])

@php
    $options = collect($options)->filter(fn ($o) => $o !== null && $o !== '')->values()->all();
@endphp

<div
    x-data="{
        open: false,
        query: '',
        filtering: false,
        value: @entangle($model).live,

        init() {
            this.query = this.value ?? '';
            this.$watch('value', (v) => {
                this.query = v ?? '';
                this.filtering = false;
            });
        },

        labels() {
            if (! this.$refs.list) return [];
            return [...this.$refs.list.querySelectorAll('li[data-label]')].map((li) => li.dataset.label);
        },

        matches(label) {
            if (! this.filtering || ! this.query) return true;
            return label.toLowerCase().includes(this.query.toLowerCase());
        },

        noMatch() {
            if (! this.filtering || ! this.query) return false;
            return ! this.labels().some((label) => this.matches(label));
        },

        toggle() {
            if (@js((bool) $disabled)) return;
            this.open = ! this.open;
            if (this.open) {
                this.filtering = false;
                this.$nextTick(() => this.$refs.input.focus());
            }
        },

        select(label) {
            this.value = label;
            this.query = label;
            this.filtering = false;
            this.open = false;
        },

        clear() {
            this.value = '';
            this.query = '';
            this.filtering = false;
        },

        close() {
            this.open = false;
            this.filtering = false;
            this.query = this.value ?? '';
        },
    }"
    x-on:click.outside="close()"
    x-on:keydown.escape="close()"
    class="relative"
>
    <div class="relative">
        <input
            type="text"
            x-ref="input"
            x-model="query"
            x-on:focus="if (! @js((bool) $disabled)) { open = true; filtering = false; $el.select(); }"
            x-on:input="open = true; filtering = true"
            placeholder="{{ $placeholder }}"
            autocomplete="off"
            @disabled($disabled)
            class="w-full text-xs rounded-sm border border-gray-300 pl-2 pr-14 py-1.5 focus:outline-none focus:border-primary-500 focus:ring-1 focus:ring-primary-500 bg-white disabled:bg-gray-100 disabled:text-gray-400"
        >

        <div class="absolute inset-y-0 right-0 flex items-center gap-0.5 pr-1.5">
            <button type="button" x-show="value && ! @js((bool) $disabled)" x-cloak x-on:click="clear()"
                class="p-0.5 rounded text-gray-400 hover:text-gray-700" title="Clear">
                <span class="material-symbols-outlined text-[16px]">close</span>
            </button>
            <button type="button" x-on:click="toggle()" @disabled($disabled) tabindex="-1"
                class="p-0.5 rounded text-gray-400 hover:text-gray-700 disabled:opacity-50">
                <span class="material-symbols-outlined text-[18px] transition-transform" :class="open ? 'rotate-180' : ''">expand_more</span>
            </button>
        </div>
    </div>

    <div x-show="open" x-cloak x-transition.opacity.duration.100ms
         class="absolute z-30 mt-1 w-full bg-white border border-gray-200 rounded-sm shadow-lg overflow-hidden">
        <ul x-ref="list" class="max-h-56 overflow-y-auto py-1 text-xs">
            @foreach ($options as $option)
                <li wire:key="{{ $model }}-opt-{{ $loop->index }}-{{ $option }}"
                    data-label="{{ $option }}"
                    x-show="matches($el.dataset.label)"
                    x-on:click="select($el.dataset.label)"
                    class="px-2.5 py-1.5 cursor-pointer hover:bg-primary-50 hover:text-primary-700"
                    :class="value === $el.dataset.label ? 'bg-primary-50 text-primary-700 font-bold' : 'text-gray-700'">
                    {{ $option }}
                </li>
            @endforeach

            @if (empty($options))
                <li class="px-3 py-2 text-gray-400">No options available</li>
            @endif

            <li x-show="noMatch()" x-cloak class="px-3 py-2 text-gray-400">No matches found</li>
        </ul>
    </div>
</div>
