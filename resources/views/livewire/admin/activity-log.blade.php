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
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Date</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">User</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Module</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Event</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Description</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Subject</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($activities as $activity)
                        <tr class="hover:bg-gray-50" x-data="{ open: false }">
                            <td class="px-4 py-3 whitespace-nowrap text-gray-600">
                                {{ $activity->created_at->format('M d, Y h:i A') }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                @if ($activity->causer)
                                    <span class="font-medium text-gray-900">{{ $activity->causer->name }}</span>
                                @else
                                    <span class="text-gray-400 italic">System</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-primary-50 text-primary-700">
                                    {{ ucfirst(str_replace('_', ' ', $activity->log_name ?? 'default')) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-gray-600 capitalize">
                                {{ $activity->event ?? '-' }}
                            </td>
                            <td class="px-4 py-3 text-gray-800">
                                {{ $activity->description }}
                            </td>
                            <td class="px-4 py-3">
                                @if ($activity->properties->isNotEmpty())
                                    <button @click="open = !open" class="text-xs font-medium text-primary-600 hover:text-primary-700">
                                        <span x-show="!open">View details</span>
                                        <span x-show="open" style="display:none;">Hide details</span>
                                    </button>
                                    <div x-show="open" style="display:none;" class="mt-2 bg-gray-50 rounded-lg p-3 text-xs text-gray-600 max-w-md overflow-x-auto">
                                        <pre class="whitespace-pre-wrap">{{ json_encode($activity->properties, JSON_PRETTY_PRINT) }}</pre>
                                    </div>
                                @else
                                    <span class="text-gray-400">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center text-gray-400">
                                No activity found for the selected filters.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($activities->hasPages())
            <div class="px-4 py-3 border-t border-gray-100">
                {{ $activities->links() }}
            </div>
        @endif
    </div>
</div>
