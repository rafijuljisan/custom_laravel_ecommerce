<div>
    @if ($count > 0)
        <span class="absolute -top-0.5 -right-0.5 w-4 h-4 bg-red-500 text-white text-[10px] font-bold rounded-full flex items-center justify-center">
            {{ $count > 9 ? '9+' : $count }}
        </span>
    @endif
</div>
