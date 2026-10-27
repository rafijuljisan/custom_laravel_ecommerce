<div wire:poll.15s.visible class="space-y-4">

    {{-- Heading --}}
    <div>
        <h2 class="text-xs font-bold text-gray-400 uppercase tracking-wider">Website Visitors</h2>
        <p class="text-[11px] text-gray-400 mt-0.5">
            @if ($trackingSince)
                Tracking since {{ $trackingSince }} ·
            @endif
            Dhaka time · bots and admin visits excluded · unique visitors are counted per browser
        </p>
    </div>

    {{-- Summary cards --}}
    @php
        $cards = [
            [
                'label' => 'Today',
                'stats' => $statsToday,
                'note'  => 'Yesterday: ' . number_format($statsYesterday['visitors']) . ' visitors · ' . number_format($statsYesterday['page_views']) . ' views',
                'bg'    => 'from-sky-50 via-blue-50 to-indigo-100',
            ],
            [
                'label' => 'This Week',
                'stats' => $statsWeek,
                'note'  => 'Since Saturday',
                'bg'    => 'from-fuchsia-50 via-purple-50 to-pink-100',
            ],
            [
                'label' => 'This Month',
                'stats' => $statsMonth,
                'note'  => now('Asia/Dhaka')->format('F Y'),
                'bg'    => 'from-amber-50 via-orange-50 to-yellow-100',
            ],
            [
                'label' => 'Total',
                'stats' => $statsTotal,
                'note'  => 'All time',
                'bg'    => 'from-rose-50 via-pink-50 to-fuchsia-100',
            ],
        ];
    @endphp

    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-4">

        {{-- Live now --}}
        <div class="rounded-2xl p-5 shadow-sm bg-gradient-to-br from-emerald-50 via-green-50 to-lime-100 border border-white/60">
            <div class="flex items-center gap-2 mb-3">
                <span class="relative flex h-2.5 w-2.5">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald-500"></span>
                </span>
                <p class="text-xs text-gray-600 font-semibold">Live Now</p>
            </div>
            <p class="text-2xl font-black text-gray-900">{{ number_format($live['visitors']) }}</p>
            <p class="text-[11px] text-gray-500 mt-0.5">active in the last 2 minutes</p>

            <div class="mt-3 pt-3 border-t border-white/70 space-y-1">
                @forelse ($live['pages'] as $page)
                    <div class="flex items-center justify-between gap-2 text-[11px] text-gray-600">
                        <span class="truncate">{{ $page['path'] === '/' ? 'Home' : \Illuminate\Support\Str::limit(rawurldecode($page['path']), 28) }}</span>
                        <b class="text-gray-800">{{ $page['visitors'] }}</b>
                    </div>
                @empty
                    <span class="text-[11px] text-gray-400">No one browsing right now</span>
                @endforelse
            </div>
        </div>

        @foreach ($cards as $card)
            <div class="rounded-2xl p-5 shadow-sm bg-gradient-to-br {{ $card['bg'] }} border border-white/60">
                <p class="text-xs text-gray-600 font-semibold mb-3">{{ $card['label'] }}</p>
                <p class="text-2xl font-black text-gray-900">{{ number_format($card['stats']['visitors']) }}</p>
                <p class="text-[11px] text-gray-500 mt-0.5">unique visitors</p>

                <div class="mt-3 pt-3 border-t border-white/70 space-y-1 text-[11px] text-gray-600">
                    <div class="flex items-center justify-between">
                        <span>Page views</span>
                        <b class="text-gray-800">{{ number_format($card['stats']['page_views']) }}</b>
                    </div>
                    <div class="flex items-center justify-between">
                        <span>Sessions</span>
                        <b class="text-gray-800">{{ number_format($card['stats']['sessions']) }}</b>
                    </div>
                    <p class="text-gray-400 pt-1">{{ $card['note'] }}</p>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Range switcher --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-2">
        <p class="text-sm font-bold text-gray-900">
            {{ $rangeLabel }}
            <span class="font-medium text-gray-400">
                · {{ number_format($rangeTotals['visitors']) }} visitors · {{ number_format($rangeTotals['page_views']) }} page views
            </span>
        </p>

        <div class="flex items-center gap-1 bg-gray-100 rounded-lg p-1 self-start">
            @foreach (['today' => 'Today', '7d' => '7 days', '30d' => '30 days'] as $key => $label)
                <button type="button" wire:click="setRange('{{ $key }}')"
                        class="px-3 py-1.5 text-xs font-bold rounded-md transition {{ $range === $key ? 'bg-white text-primary-700 shadow-sm' : 'text-gray-500 hover:text-gray-700' }}">
                    {{ $label }}
                </button>
            @endforeach
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">

        {{-- Top pages --}}
        <div class="lg:col-span-3 xl:col-span-2 bg-white rounded-2xl border border-gray-100 shadow-sm p-5">
            <h3 class="text-sm font-bold text-gray-900 mb-4">Top Pages</h3>

            @if (count($panels['pages']) === 0)
                <p class="text-xs text-gray-400 py-6 text-center">No page views recorded in this period yet.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full">
                        <thead>
                            <tr class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">
                                <th class="pb-2 text-left">Page</th>
                                <th class="pb-2 text-right">Views</th>
                                <th class="pb-2 text-right">Visitors</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50">
                            @foreach ($panels['pages'] as $page)
                                @php $decoded = $page['path'] === '/' ? 'Home' : rawurldecode($page['path']); @endphp
                                <tr>
                                    <td class="py-2.5 pr-4 max-w-0 w-full">
                                        <p class="text-sm font-semibold text-gray-800 truncate">
                                            {{ $page['title'] ?: $decoded }}
                                        </p>
                                        <p class="text-[11px] text-gray-400 font-mono truncate">{{ $page['path'] }}</p>
                                    </td>
                                    <td class="py-2.5 pl-4 text-right text-sm font-bold text-gray-900">{{ number_format($page['views']) }}</td>
                                    <td class="py-2.5 pl-4 text-right text-sm font-semibold text-gray-600">{{ number_format($page['visitors']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        {{-- Ranked lists --}}
        @php
            $lists = [
                ['title' => 'Traffic Sources', 'items' => $panels['sources']],
                ['title' => 'Devices',         'items' => $panels['devices']],
                ['title' => 'Browsers',        'items' => $panels['browsers']],
                ['title' => 'Countries',       'items' => $panels['countries']],
                ['title' => 'Cities',          'items' => $panels['cities']],
            ];
        @endphp

        @foreach ($lists as $list)
            @php $max = max(1, collect($list['items'])->max('visitors') ?? 1); @endphp

            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-sm font-bold text-gray-900">{{ $list['title'] }}</h3>
                    <span class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Visitors</span>
                </div>

                @forelse ($list['items'] as $item)
                    <div class="mb-3 last:mb-0">
                        <div class="flex items-center justify-between gap-3 text-xs mb-1.5">
                            <span class="font-semibold text-gray-700 truncate">
                                @if (! empty($item['prefix']))<span class="mr-1">{{ $item['prefix'] }}</span>@endif{{ $item['label'] }}
                                @if (! empty($item['meta']))
                                    <span class="ml-1 text-[10px] font-bold text-gray-400 uppercase">{{ $item['meta'] }}</span>
                                @endif
                            </span>
                            <b class="text-gray-900">{{ number_format($item['visitors']) }}</b>
                        </div>
                        <div class="w-full bg-gray-100 rounded-full h-1.5">
                            <div class="bg-primary-600 h-1.5 rounded-full" style="width: {{ round(($item['visitors'] / $max) * 100) }}%"></div>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-gray-400 py-6 text-center">
                        @if ($list['title'] === 'Cities')
                            No city data. Needs Cloudflare visitor location headers.
                        @else
                            No data in this period yet.
                        @endif
                    </p>
                @endforelse
            </div>
        @endforeach
    </div>
</div>
