@props(['problems' => []])

@if (count($problems))
    <div role="alert" {{ $attributes->class('p-4 rounded-2xl bg-red-50 border-2 border-red-400 space-y-3') }}>
        <p class="text-sm font-black text-red-700 uppercase">Action required ({{ count($problems) }})</p>
        @foreach ($problems as $problem)
            <div class="text-xs">
                <p class="font-bold text-red-700 break-words">{{ $problem }}</p>
                <p class="text-gray-800 break-words"><span class="font-bold text-red-700">How to fix:</span> {{ \App\Support\SettlementGuide::fix($problem) }}</p>
            </div>
        @endforeach
    </div>
@endif
