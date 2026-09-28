<div>
    <div class="flex flex-col gap-4 mb-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Activity Log</h1>
                <p class="text-sm text-gray-500 mt-1">Track admin and system actions across the store.</p>
            </div>
        </div>

        {{-- Filters --}}
        <div class="bg-white rounded-2xl border border-gray-200 p-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                <div class="lg:col-span-2">
                    <label class="block text-xs font-medium text-gray-500 mb-1">Search</label>
                    <input
                        type="text"
                        wire:model.live.debounce.400ms="search"
                        placeholder="Search description, log name, properties..."
                        class="w-full rounded-xl border-gray-300 text-sm focus:border-primary-500 focus:ring-primary-500"
                    >
                </div>

                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1">User</label>
                    <select wire:model.live="causerId" class="w-full rounded-xl border-gray-300 text-sm focus:border-primary-500 focus:ring-primary-500">
                        <option value="">All Users</option>
                        @foreach ($causers as $causer)
                            <option value="{{ $causer->id }}">{{ $causer->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1">Module</label>
                    <select wire:model.live="logName" class="w-full rounded-xl border-gray-300 text-sm focus:border-primary-500 focus:ring-primary-500">
                        <option value="">All Modules</option>
                        @foreach ($logNames as $name)
                            <option value="{{ $name }}">{{ ucfirst(str_replace('_', ' ', $name)) }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex gap-2">
                    <div class="flex-1">
                        <label class="block text-xs font-medium text-gray-500 mb-1">From</label>
                        <input type="date" wire:model.live="dateFrom" class="w-full rounded-xl border-gray-300 text-sm focus:border-primary-500 focus:ring-primary-500">
                    </div>
                    <div class="flex-1">
                        <label class="block text-xs font-medium text-gray-500 mb-1">To</label>
                        <input type="date" wire:model.live="dateTo" class="w-full rounded-xl border-gray-300 text-sm focus:border-primary-500 focus:ring-primary-500">
                    </div>
                </div>
            </div>

            <div class="mt-3 flex items-center gap-2">
                <button wire:click="$set('logName', 'finance')"
                        class="px-3 py-1.5 rounded-xl text-xs font-bold transition {{ $logName === 'finance' ? 'bg-primary-600 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">
                    Finance only
                </button>
            </div>

            @if ($search || $causerId || $logName || $dateFrom || $dateTo)
                <div class="mt-3">
                    <button wire:click="resetFilters" class="text-xs font-medium text-primary-600 hover:text-primary-700">
                        Clear filters
                    </button>
                </div>
            @endif
        </div>
    </div>

    {{-- Table --}}
    <div class="bg-white rounded-2xl border border-gray-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Timestamp</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">User</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Action &amp; Item</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Changes (Old vs. New)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($activities as $activity)
                        @php
                            $eventClass = match ($activity->event) {
                                'created' => 'text-green-600',
                                'updated' => 'text-blue-600',
                                'deleted' => 'text-red-600',
                                default   => 'text-gray-600',
                            };

                            $subjectType = \App\Support\ActivityPresenter::subjectType($activity);
                            $subjectName = \App\Support\ActivityPresenter::subjectName($activity);
                            $note        = \App\Support\ActivityPresenter::note($activity);
                            $ip          = \App\Support\ActivityPresenter::ip($activity);
                            $changes     = \App\Support\ActivityPresenter::changes($activity);
                        @endphp

                        <tr class="hover:bg-gray-50/60 align-top">
                            {{-- Timestamp --}}
                            <td class="px-4 py-4 whitespace-nowrap">
                                <p class="font-medium text-gray-700">{{ $activity->created_at->format('d M, Y') }}</p>
                                <p class="text-xs text-gray-400 mt-0.5">{{ $activity->created_at->format('H:i:s') }}</p>
                            </td>

                            {{-- User --}}
                            <td class="px-4 py-4 whitespace-nowrap">
                                @if ($activity->causer)
                                    <p class="font-semibold text-gray-900">{{ $activity->causer->name }}</p>
                                @else
                                    <p class="text-gray-400 italic">System</p>
                                @endif

                                @if ($ip)
                                    <p class="text-xs text-gray-400 mt-0.5">{{ $ip }}</p>
                                @endif
                            </td>

                            {{-- Action & Item --}}
                            <td class="px-4 py-4">
                                <p class="text-xs font-black tracking-wide {{ $eventClass }}">
                                    {{ \App\Support\ActivityPresenter::event($activity) }}
                                </p>

                                @if ($subjectType)
                                    <p class="mt-1 text-sm font-semibold text-primary-600 break-words">
                                        {{ $subjectType }}
                                        <span class="font-medium text-gray-700">{{ $subjectName }}</span>
                                    </p>
                                @endif

                                @if ($note)
                                    <p class="mt-1 text-xs text-gray-500 break-words">{{ $note }}</p>
                                @endif

                                <p class="mt-1 text-[11px] text-gray-400">
                                    {{ ucfirst(str_replace('_', ' ', $activity->log_name ?? 'default')) }}
                                </p>
                            </td>

                            {{-- Changes --}}
                            <td class="px-4 py-4 min-w-[22rem]">
                                @if ($changes['old'] && $changes['new'])
                                    <div class="grid grid-cols-1 xl:grid-cols-2 gap-3">
                                        <x-activity-changes tone="old" title="Old values" :rows="$changes['old']" />
                                        <x-activity-changes tone="new" title="New values" :rows="$changes['new']" />
                                    </div>
                                @elseif ($changes['new'])
                                    <x-activity-changes tone="new" :rows="$changes['new']" />
                                @elseif ($changes['old'])
                                    <x-activity-changes tone="old" :rows="$changes['old']" />
                                @elseif ($changes['details'])
                                    <x-activity-changes :rows="$changes['details']" />
                                @else
                                    <span class="text-gray-400">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-10 text-center text-gray-400">
                                No activity found for the selected filters.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($activities->hasPages())
            <div class="px-4 py-3 border-t border-gray-100">
                {{ $activities->links('livewire.admin.partials.pagination') }}
            </div>
        @endif
    </div>
</div>
