<div class="relative" x-data="{ open: false }" @click.outside="open = false">

    {{-- Bell Button --}}
    <button type="button" @click="open = !open"
            class="relative p-2 rounded-xl text-gray-500 hover:bg-gray-100 transition focus:outline-none">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
        </svg>
        @if ($unreadCount > 0)
            <span class="absolute -top-0.5 -right-0.5 w-4 h-4 bg-red-500 text-white text-[10px] font-bold rounded-full flex items-center justify-center shadow-sm">
                {{ $unreadCount > 9 ? '9+' : $unreadCount }}
            </span>
        @endif
    </button>

    {{-- Dropdown (Handled by Alpine) --}}
    <div x-show="open"
         x-transition.opacity.duration.200ms
         style="display: none;"
         class="absolute right-0 top-full mt-2 w-80 sm:w-96 bg-white rounded-2xl shadow-xl border border-gray-100 z-50 overflow-hidden">

        {{-- Header --}}
        <div class="px-5 py-3.5 border-b border-gray-100 flex items-center justify-between bg-gray-50/50">
            <div>
                <h3 class="text-sm font-bold text-gray-900">Notifications</h3>
                @if ($unreadCount > 0)
                    <p class="text-xs text-gray-500 mt-0.5">{{ $unreadCount }} unread</p>
                @endif
            </div>
            <div class="flex items-center gap-3">
                @if ($unreadCount > 0)
                    <button type="button" wire:click.stop="markAllRead" class="text-xs text-indigo-600 hover:text-indigo-800 font-semibold transition">
                        Mark all read
                    </button>
                @endif
                @if ($notifications->isNotEmpty())
                    <button type="button" wire:click.stop="deleteAll" @click="open = false" class="text-xs text-red-500 hover:text-red-700 font-semibold transition">
                        Clear all
                    </button>
                @endif
            </div>
        </div>

        {{-- List --}}
        <div class="max-h-[22rem] overflow-y-auto divide-y divide-gray-50">
            @forelse ($notifications as $notification)
                @php $data = $notification->data; @endphp

                <!-- Notice the wire:key added here! -->
                <div wire:key="notify-{{ $notification->id }}"
                     wire:click.stop="markRead('{{ $notification->id }}')"
                     class="px-5 py-4 hover:bg-gray-50 transition {{ (!empty($notification->data['order_id']) || !empty($notification->data['conversation_id'])) ? 'cursor-pointer' : 'cursor-default' }} {{ $notification->read_at ? 'opacity-60' : 'bg-white' }}">

                    <div class="flex items-start gap-3">
                        {{-- Icon --}}
                        <div class="w-8 h-8 rounded-full flex-shrink-0 flex items-center justify-center {{ $notification->read_at ? 'bg-gray-100' : 'bg-indigo-50 text-indigo-600' }}">
                            @if (($data['type'] ?? '') === 'new_order')
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                            @elseif (($data['type'] ?? '') === 'return_request')
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"/></svg>
                            @elseif (($data['type'] ?? '') === 'courier_note')
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V7a2 2 0 00-2-2H6a2 2 0 00-2 2v6m16 0l-1.5 5H5.5L4 13m16 0H4m4 5a2 2 0 11-4 0 2 2 0 014 0zm12 0a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                            @elseif (($data['type'] ?? '') === 'chat_mention')
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.207"/></svg>
                            @elseif (($data['type'] ?? '') === 'order_note')
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h8M8 14h5m-7 6l-2 2V6a2 2 0 012-2h12a2 2 0 012 2v10a2 2 0 01-2 2H6z"/></svg>
                            @else
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            @endif
                        </div>

                        <div class="flex-1 min-w-0">
                            <p class="text-sm text-gray-900 font-medium leading-snug">
                                {{ $data['message'] ?? 'Notification' }}
                            </p>
                            @if (!empty($data['excerpt']))
                                <p class="text-xs text-gray-500 mt-1 line-clamp-2 break-words">{{ $data['excerpt'] }}</p>
                            @endif
                            @if (!empty($data['total']))
                                <p class="text-xs text-indigo-600 font-bold mt-1">
                                    ৳{{ number_format($data['total'], 2) }}
                                </p>
                            @endif
                            <p class="text-[11px] text-gray-400 mt-1.5 font-medium">
                                {{ $notification->created_at->diffForHumans() }}
                            </p>
                        </div>

                        @if (!$notification->read_at)
                            <div class="w-2 h-2 bg-indigo-500 rounded-full flex-shrink-0 mt-2"></div>
                        @endif
                    </div>
                </div>
            @empty
                <div class="px-5 py-12 text-center">
                    <div class="w-12 h-12 bg-gray-50 rounded-full flex items-center justify-center mx-auto mb-3">
                        <svg class="w-6 h-6 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                    </div>
                    <p class="text-sm font-medium text-gray-900">All caught up!</p>
                    <p class="text-xs text-gray-500 mt-1">You have no new notifications.</p>
                </div>
            @endforelse
        </div>
    </div>
</div>
