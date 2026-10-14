<span wire:poll.20s>
    @if ($count > 0)
        <span class="inline-flex min-w-[1.25rem] items-center justify-center rounded-full bg-primary-600 px-1.5 py-0.5 text-[11px] font-bold leading-none text-white">
            {{ $count > 99 ? '99+' : $count }}
        </span>
    @endif
</span>
