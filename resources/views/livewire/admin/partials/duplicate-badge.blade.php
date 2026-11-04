@if (($count ?? 0) > 0)
    <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-amber-50 text-amber-800 border border-amber-200"
          title="{{ $count }} other order(s) from the same phone or address within {{ \App\Services\DuplicateOrderFinder::WINDOW_DAYS }} days">
        ⚠ {{ $count }} dup
    </span>
@endif
