@if (! empty($age))
    <div class="mt-1 text-[10px] font-bold {{ $age['stuck'] ? 'text-red-600' : 'text-gray-400' }}"
         title="Time since the order entered its current status">
        {{ $age['stuck'] ? '⏱ Stuck · ' : '' }}{{ $age['label'] }} in this status
    </div>
@endif
