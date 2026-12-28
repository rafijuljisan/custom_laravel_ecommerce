@props(['report', 'retry' => null])

@php
    [$color, $textClass] = match ($report['level']) {
        'good'   => ['#15803d', 'text-emerald-700'],
        'medium' => ['#d97706', 'text-amber-700'],
        'risky'  => ['#dc2626', 'text-red-700'],
        'new'    => ['#0369a1', 'text-sky-700'],
        default  => ['#9ca3af', 'text-gray-500'],
    };

    $message = \App\Support\CourierReport::message($report['level']);

    $rate     = $report['rate'];
    $gradient = $rate === null
        ? 'conic-gradient(#e5e7eb 0 100%)'
        : "conic-gradient(#ef4444 0 " . (100 - $rate) . "%, #15803d " . (100 - $rate) . "% 100%)";

    $hasCounts = $report['basis'] === 'counts';

    $cards = [
        'মোট অর্ডার'   => $hasCounts ? $report['total'] : '—',
        'মোট ডেলিভারি' => $hasCounts ? $report['success'] : '—',
        'মোট বাতিল'    => $hasCounts ? $report['cancel'] : '—',
    ];
@endphp

<div {{ $attributes->merge(['class' => 'grid grid-cols-1 md:grid-cols-3 gap-3']) }}>
    <div class="border border-gray-200 rounded-xl p-4 flex flex-col items-center justify-center text-center gap-3">
        <p class="text-sm font-bold text-gray-900">Delivery Success Ratio</p>
        <div class="w-32 h-32 rounded-full flex items-center justify-center" style="background: {{ $gradient }};">
            <div class="w-24 h-24 rounded-full bg-white flex items-center justify-center">
                <span class="text-2xl font-bold" style="color: {{ $color }};">{{ $rate !== null ? $rate . '%' : '—' }}</span>
            </div>
        </div>
        <p class="text-sm font-semibold leading-snug {{ $textClass }}">{{ $message }}</p>
    </div>

    <div class="md:col-span-2 space-y-2 min-w-0">
        <div class="grid grid-cols-3 gap-2">
            @foreach ($cards as $label => $value)
                <div class="border border-gray-200 rounded-xl py-3 text-center">
                    <p class="text-xl font-bold text-gray-900">{{ $value }}</p>
                    <p class="text-xs text-gray-500 mt-0.5">{{ $label }}</p>
                </div>
            @endforeach
        </div>

        <div class="overflow-x-auto border border-gray-200 rounded-xl">
            <table class="min-w-full text-xs text-center">
                <thead class="bg-gray-100 text-gray-800">
                    <tr>
                        <th class="px-3 py-2.5 font-bold text-left">কুরিয়ার</th>
                        <th class="px-2 py-2.5 font-bold">অর্ডার</th>
                        <th class="px-2 py-2.5 font-bold">ডেলিভারি</th>
                        <th class="px-2 py-2.5 font-bold">বাতিল</th>
                        <th class="px-2 py-2.5 font-bold">ডেলিভারি হার</th>
                    </tr>
                </thead>
                @foreach ($report['rows'] as $key => $row)
                    <tbody class="border-t border-gray-200">
                        <tr>
                            <td class="px-3 py-2.5 text-left">
                                @if ($row['logo'])
                                    <img src="{{ asset($row['logo']) }}" alt="{{ $row['label'] }}" class="h-6 max-w-[96px] object-contain">
                                @else
                                    <span class="font-bold text-gray-700">{{ $row['label'] }}</span>
                                @endif
                            </td>

                            @if (in_array($row['state'], ['counts', 'ratio'], true))
                                <td class="px-2 py-2.5 text-gray-700">{{ $row['total'] ?? '—' }}</td>
                                <td class="px-2 py-2.5 text-emerald-700 font-semibold">{{ $row['success'] ?? '—' }}</td>
                                <td class="px-2 py-2.5 text-red-600 font-semibold">{{ $row['cancel'] ?? '—' }}</td>
                                <td class="px-2 py-2.5 font-bold text-gray-900">{{ round($row['rate']) }}%</td>
                            @else
                                <td colspan="4" class="px-2 py-2.5 {{ $row['state'] === 'error' ? 'text-amber-700' : 'text-gray-400' }}">
                                    {{ match ($row['state']) {
                                        'new'    => 'New customer, no history',
                                        'rating' => $row['rating'],
                                        'error'  => 'Check failed',
                                        default  => 'No data',
                                    } }}
                                </td>
                            @endif
                        </tr>

                        @if (! empty($row['details']) || ($retry && $row['failed']))
                            <tr>
                                <td colspan="5" class="px-3 pb-2.5 text-left">
                                    <div class="flex flex-wrap items-center gap-1">
                                        @foreach ($row['details'] as $detail)
                                            <span class="px-1.5 py-0.5 rounded bg-gray-100 text-[10px] text-gray-600 break-all">{{ $detail }}</span>
                                        @endforeach

                                        @if ($retry && $row['failed'])
                                            <button type="button" wire:key="retry-{{ $key }}"
                                                wire:click="{{ $retry }}('{{ $key }}')"
                                                wire:loading.attr="disabled" wire:target="{{ $retry }}('{{ $key }}')"
                                                class="ml-auto px-2.5 py-1 rounded-lg border border-amber-300 bg-amber-50 hover:bg-amber-100 disabled:opacity-60 text-[11px] font-bold text-amber-800">
                                                <span wire:loading.remove wire:target="{{ $retry }}('{{ $key }}')">↻ Re-check {{ $row['label'] }}</span>
                                                <span wire:loading wire:target="{{ $retry }}('{{ $key }}')">Checking…</span>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endif
                    </tbody>
                @endforeach
            </table>
        </div>

        @if ($report['basis'] === 'ratio')
            <p class="text-[11px] text-gray-500">No parcel counts available. The rate shown is Steadfast's own ratio.</p>
        @endif
    </div>
</div>
