<div class="space-y-5">

    {{-- ============================================================
         Page Header
    ============================================================ --}}
    <div class="flex items-center justify-between gap-3">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-gray-900">Facebook CAPI Events</h1>
            <p class="text-sm text-gray-500 mt-0.5">Monitor and resend server-side conversion events</p>
        </div>
        @if ($stats['failed'] > 0)
            <button wire:click="resendAllFailed" wire:confirm="Resend all failed events?"
                class="shrink-0 text-xs font-bold text-white bg-red-600 hover:bg-red-700 px-4 py-2.5 rounded-xl transition shadow-sm">
                Resend All Failed ({{ $stats['failed'] }})
            </button>
        @endif
    </div>

    {{-- Flash Message --}}
    @if (session()->has('success'))
        <div class="flex items-center gap-3 px-4 py-3 bg-green-50 border border-green-200 text-green-700 rounded-xl text-sm"
             x-data x-init="setTimeout(() => $el.remove(), 4000)">
            <svg class="w-5 h-5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
            </svg>
            <span class="font-bold">{{ session('success') }}</span>
        </div>
    @endif
    @if (session()->has('error'))
        <div class="flex items-center gap-3 px-4 py-3 bg-red-50 border border-red-200 text-red-700 rounded-xl text-sm"
             x-data x-init="setTimeout(() => $el.remove(), 5000)">
            <svg class="w-5 h-5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
            </svg>
            <span class="font-bold">{{ session('error') }}</span>
        </div>
    @endif

    {{-- ============================================================
         Stats
    ============================================================ --}}
    @php
        $statCards = [
            ['key' => 'total',   'label' => 'Total',       'value' => $stats['total'],   'color' => 'bg-gray-800',    'ring' => 'ring-gray-200',    'active' => $statusFilter === '', 'click' => "\$set('statusFilter', '')"],
            ['key' => 'sent',    'label' => 'Sent',        'value' => $stats['sent'],    'color' => 'bg-green-500',   'ring' => 'ring-green-200',   'active' => $statusFilter === 'sent',    'click' => "\$set('statusFilter', '" . ($statusFilter === 'sent' ? '' : 'sent') . "')"],
            ['key' => 'pending', 'label' => 'Pending',     'value' => $stats['pending'], 'color' => 'bg-amber-500',   'ring' => 'ring-amber-200',   'active' => $statusFilter === 'pending', 'click' => "\$set('statusFilter', '" . ($statusFilter === 'pending' ? '' : 'pending') . "')"],
            ['key' => 'failed',  'label' => 'Failed',      'value' => $stats['failed'],  'color' => 'bg-red-500',     'ring' => 'ring-red-200',     'active' => $statusFilter === 'failed',  'click' => "\$set('statusFilter', '" . ($statusFilter === 'failed' ? '' : 'failed') . "')"],
            ['key' => 'today',   'label' => 'Today',       'value' => $stats['today'],   'color' => 'bg-primary-500', 'ring' => 'ring-primary-200', 'active' => false, 'click' => ""],
        ];
    @endphp

    <div class="flex gap-3 overflow-x-auto pb-1 -mx-4 px-4 sm:mx-0 sm:px-0 sm:grid sm:grid-cols-3 lg:grid-cols-5 snap-x snap-mandatory sm:snap-none hide-scrollbar">
        @foreach ($statCards as $card)
            <button type="button" @if($card['click']) wire:click="{{ $card['click'] }}" @endif
                    class="snap-start shrink-0 w-[42vw] sm:w-auto bg-white rounded-2xl p-4 border shadow-sm flex items-center gap-3 text-left transition
                           {{ $card['active'] ? 'border-transparent ring-2 ' . $card['ring'] : 'border-gray-100 hover:border-gray-300' }}">
                <div class="w-2.5 h-2.5 rounded-full {{ $card['color'] }} shrink-0"></div>
                <div class="min-w-0">
                    <p class="text-[11px] text-gray-500 font-bold uppercase tracking-wide truncate">{{ $card['label'] }}</p>
                    <p class="text-xl font-black text-gray-900">{{ $card['value'] }}</p>
                </div>
            </button>
        @endforeach
    </div>

    {{-- ============================================================
         Filters
    ============================================================ --}}
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-3 sm:p-4 space-y-3">
        <div class="flex flex-col sm:flex-row gap-3">
            <div class="relative flex-1">
                <svg class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search event ID, order #, name, or email"
                    class="w-full pl-9 pr-4 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent bg-gray-50 focus:bg-white transition">
            </div>

            <select wire:model.live="eventFilter" class="px-3 py-2.5 rounded-xl border border-gray-200 text-sm font-semibold text-gray-700 focus:outline-none focus:ring-2 focus:ring-primary-500 bg-gray-50 sm:min-w-[170px]">
                <option value="">All Event Types</option>
                @foreach ($eventNames as $name)
                    <option value="{{ $name }}">{{ $name }}</option>
                @endforeach
            </select>
        </div>

        <div class="flex flex-col sm:flex-row gap-3">
            <div class="flex-1">
                <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1">From</label>
                <input type="date" wire:model.live="dateFrom" class="w-full px-3 py-2 rounded-xl border border-gray-200 text-sm bg-gray-50 focus:outline-none focus:ring-2 focus:ring-primary-500">
            </div>
            <div class="flex-1">
                <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1">To</label>
                <input type="date" wire:model.live="dateTo" class="w-full px-3 py-2 rounded-xl border border-gray-200 text-sm bg-gray-50 focus:outline-none focus:ring-2 focus:ring-primary-500">
            </div>
            @if ($search || $statusFilter || $eventFilter || $dateFrom || $dateTo)
                <div class="flex items-end">
                    <button wire:click="$set('search',''); $set('statusFilter',''); $set('eventFilter',''); $set('dateFrom',''); $set('dateTo','')"
                        class="px-3 py-2 text-xs font-bold text-gray-500 bg-gray-100 hover:bg-gray-200 rounded-xl transition whitespace-nowrap">
                        Clear filters
                    </button>
                </div>
            @endif
        </div>
    </div>

    {{-- ============================================================
         Bulk Action Bar
    ============================================================ --}}
    @if (count($selectedEvents) > 0)
        <div class="bg-primary-50 border border-primary-200 rounded-2xl px-4 py-3 flex flex-wrap items-center gap-2.5">
            <span class="text-sm font-bold text-primary-700 whitespace-nowrap">{{ count($selectedEvents) }} selected</span>

            <button wire:click="resendSelected"
                class="px-4 py-2 bg-primary-600 text-white text-sm font-bold rounded-xl hover:bg-primary-700 transition shadow-sm">
                Resend Selected
            </button>

            <button wire:click="$set('selectedEvents', []); $set('selectAll', false)"
                class="px-3 py-2 bg-white border border-gray-200 text-gray-500 text-sm font-bold rounded-xl hover:bg-gray-50 transition">
                Clear
            </button>
        </div>
    @endif

    {{-- ============================================================
         MOBILE — Card list
    ============================================================ --}}
    <div class="lg:hidden space-y-3">
        @forelse ($events as $event)
            <div class="bg-white rounded-2xl border shadow-sm p-4
                        {{ in_array($event->id, $selectedEvents) ? 'border-primary-300 ring-1 ring-primary-100' : 'border-gray-100' }}">
                <div class="flex items-start gap-3">
                    <input type="checkbox" wire:model.live="selectedEvents" value="{{ $event->id }}"
                        class="w-4 h-4 mt-1 rounded border-gray-300 text-primary-600 focus:ring-primary-500 shrink-0">

                    <div class="min-w-0 flex-1">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="text-sm font-black text-gray-900">{{ $event->event_name }}</p>
                                <p class="text-xs text-gray-400 font-mono truncate">{{ $event->event_id }}</p>
                            </div>
                            <span class="text-[10px] font-bold px-2 py-1 rounded-md uppercase tracking-wide shrink-0
                                @if($event->status === 'sent')    bg-green-100 text-green-800
                                @elseif($event->status === 'pending') bg-amber-100 text-amber-800
                                @elseif($event->status === 'failed')  bg-red-100 text-red-800
                                @endif">
                                {{ $event->status }}
                            </span>
                        </div>

                        @if ($event->order)
                            <p class="text-xs text-gray-500 mt-1.5">#{{ $event->order->order_number ?? $event->order->id }} · {{ $event->order->customer_name }}</p>
                        @endif

                        <div class="flex items-center justify-between mt-3 text-xs text-gray-400 font-medium">
                            <span>{{ $event->attempts }} attempt(s) · {{ $event->created_at->format('d M, h:i A') }}</span>
                        </div>

                        <div class="flex gap-2 mt-3">
                            <button wire:click="viewEvent({{ $event->id }})"
                                class="flex-1 text-primary-600 text-xs font-bold bg-primary-50 active:bg-primary-100 px-3 py-2.5 rounded-xl transition">
                                View Payload
                            </button>
                            @if ($event->status === 'failed' || $event->status === 'pending')
                                <button wire:click="resendEvent({{ $event->id }})"
                                    class="flex-1 text-amber-600 text-xs font-bold bg-amber-50 active:bg-amber-100 px-3 py-2.5 rounded-xl transition">
                                    Resend
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="bg-white rounded-2xl border border-gray-100 p-10 text-center text-gray-500 font-medium text-sm">
                No events match your filters.
            </div>
        @endforelse
    </div>

    {{-- ============================================================
         DESKTOP — Table
    ============================================================ --}}
    <div class="hidden lg:block bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-100">
                <thead>
                    <tr class="bg-gray-50/50">
                        <th class="px-4 py-4 w-10">
                            <input type="checkbox" wire:model.live="selectAll"
                                class="w-4 h-4 rounded border-gray-300 text-primary-600 focus:ring-primary-500 cursor-pointer">
                        </th>
                        <th class="px-5 py-4 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">Event</th>
                        <th class="px-5 py-4 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">Order</th>
                        <th class="px-5 py-4 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">Status</th>
                        <th class="px-5 py-4 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">Attempts</th>
                        <th class="px-5 py-4 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">HTTP</th>
                        <th class="px-5 py-4 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">Date</th>
                        <th class="px-5 py-4 text-right text-xs font-bold text-gray-400 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse ($events as $event)
                        <tr class="hover:bg-gray-50 transition-colors {{ in_array($event->id, $selectedEvents) ? 'bg-primary-50/30' : '' }}">
                            <td class="px-4 py-4">
                                <input type="checkbox" wire:model.live="selectedEvents" value="{{ $event->id }}"
                                    class="w-4 h-4 rounded border-gray-300 text-primary-600 focus:ring-primary-500 cursor-pointer">
                            </td>
                            <td class="px-5 py-4">
                                <span class="text-sm font-black text-gray-900">{{ $event->event_name }}</span>
                                <p class="text-xs text-gray-400 font-mono mt-0.5 truncate max-w-[220px]">{{ $event->event_id }}</p>
                            </td>
                            <td class="px-5 py-4">
                                @if ($event->order)
                                    <p class="text-sm font-bold text-gray-800">#{{ $event->order->order_number ?? $event->order->id }}</p>
                                    <p class="text-xs text-gray-500">{{ $event->order->customer_name }}</p>
                                @else
                                    <span class="text-xs text-gray-300">—</span>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <span class="text-[10px] font-bold px-2 py-1.5 rounded-md uppercase tracking-wide
                                    @if($event->status === 'sent')    bg-green-100 text-green-800
                                    @elseif($event->status === 'pending') bg-amber-100 text-amber-800
                                    @elseif($event->status === 'failed')  bg-red-100 text-red-800
                                    @endif">
                                    {{ $event->status }}
                                </span>
                                @if ($event->error_message)
                                    <p class="text-[11px] text-red-500 mt-1 max-w-[200px] truncate" title="{{ $event->error_message }}">{{ $event->error_message }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-sm font-medium text-gray-600">{{ $event->attempts }}</td>
                            <td class="px-5 py-4 text-sm font-medium text-gray-600">{{ $event->http_status ?? '—' }}</td>
                            <td class="px-5 py-4 text-xs font-medium text-gray-500">
                                {{ $event->created_at->format('d M Y') }}<br>
                                <span class="text-gray-400">{{ $event->created_at->format('h:i A') }}</span>
                            </td>
                            <td class="px-5 py-4 text-right whitespace-nowrap">
                                <button wire:click="viewEvent({{ $event->id }})"
                                    class="text-primary-600 hover:text-white text-xs font-bold bg-primary-50 hover:bg-primary-600 px-3.5 py-2 rounded-xl transition">
                                    View
                                </button>
                                @if ($event->status === 'failed' || $event->status === 'pending')
                                    <button wire:click="resendEvent({{ $event->id }})"
                                        class="ml-1.5 text-amber-600 hover:text-white text-xs font-bold bg-amber-50 hover:bg-amber-600 px-3.5 py-2 rounded-xl transition">
                                        Resend
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-16 text-center text-gray-500 font-medium">No events match your filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($events->hasPages())
        <div class="bg-white rounded-2xl border border-gray-100 px-4 py-3">
            {{ $events->links() }}
        </div>
    @endif

    {{-- ============================================================
         EVENT DETAIL MODAL
    ============================================================ --}}
    @if ($selectedEvent)
        <div class="fixed inset-0 z-50 flex items-end sm:items-center justify-center">
            <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" wire:click="closeEvent()"></div>

            <div class="relative bg-white w-full sm:max-w-2xl sm:rounded-3xl rounded-t-3xl shadow-2xl
                        max-h-[92vh] sm:max-h-[85vh] overflow-hidden flex flex-col">

                <div class="sm:hidden flex justify-center pt-2.5 pb-1 shrink-0">
                    <div class="w-10 h-1.5 rounded-full bg-gray-200"></div>
                </div>

                <div class="px-5 pt-2 sm:pt-5 pb-3 border-b border-gray-100 flex items-center justify-between shrink-0">
                    <div class="min-w-0">
                        <h2 class="text-base sm:text-lg font-black text-gray-900">{{ $selectedEvent->event_name }}</h2>
                        <p class="text-xs text-gray-500 font-mono truncate">{{ $selectedEvent->event_id }}</p>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <span class="text-[10px] font-bold px-2 py-1.5 rounded-md uppercase tracking-wide
                            @if($selectedEvent->status === 'sent')    bg-green-100 text-green-800
                            @elseif($selectedEvent->status === 'pending') bg-amber-100 text-amber-800
                            @elseif($selectedEvent->status === 'failed')  bg-red-100 text-red-800
                            @endif">
                            {{ $selectedEvent->status }}
                        </span>
                        <button wire:click="closeEvent()" class="text-gray-400 hover:text-gray-900 bg-gray-50 p-2 rounded-full transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                </div>

                <div class="overflow-y-auto p-5 flex-1 space-y-5">

                    <div class="grid grid-cols-2 gap-3 text-sm">
                        <div class="bg-gray-50 rounded-xl px-3.5 py-2.5">
                            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Attempts</p>
                            <p class="font-black text-gray-900">{{ $selectedEvent->attempts }}</p>
                        </div>
                        <div class="bg-gray-50 rounded-xl px-3.5 py-2.5">
                            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">HTTP Status</p>
                            <p class="font-black text-gray-900">{{ $selectedEvent->http_status ?? '—' }}</p>
                        </div>
                        <div class="bg-gray-50 rounded-xl px-3.5 py-2.5">
                            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Created</p>
                            <p class="font-bold text-gray-900">{{ $selectedEvent->created_at->format('d M Y, h:i A') }}</p>
                        </div>
                        <div class="bg-gray-50 rounded-xl px-3.5 py-2.5">
                            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Order</p>
                            <p class="font-bold text-gray-900">
                                @if ($selectedEvent->order)
                                    #{{ $selectedEvent->order->order_number ?? $selectedEvent->order->id }}
                                @else
                                    —
                                @endif
                            </p>
                        </div>
                    </div>

                    @if ($selectedEvent->error_message)
                        <div class="bg-red-50 border border-red-200 rounded-xl p-3.5 text-sm text-red-700">
                            <span class="font-bold block mb-1 text-xs uppercase tracking-wide">Error</span>
                            {{ $selectedEvent->error_message }}
                        </div>
                    @endif

                    <div>
                        <h4 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Request Payload</h4>
                        <pre class="bg-gray-900 text-green-400 text-[11px] leading-relaxed rounded-xl p-3.5 overflow-x-auto">{{ json_encode($selectedEvent->request_payload, JSON_PRETTY_PRINT) }}</pre>
                    </div>

                    @if ($selectedEvent->response_payload)
                        <div>
                            <h4 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Response Payload</h4>
                            <pre class="bg-gray-900 text-blue-300 text-[11px] leading-relaxed rounded-xl p-3.5 overflow-x-auto">{{ json_encode($selectedEvent->response_payload, JSON_PRETTY_PRINT) }}</pre>
                        </div>
                    @endif

                    @if ($selectedEvent->status === 'failed' || $selectedEvent->status === 'pending')
                        <button wire:click="resendEvent({{ $selectedEvent->id }})"
                            class="w-full py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition shadow-sm">
                            Resend This Event
                        </button>
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>
