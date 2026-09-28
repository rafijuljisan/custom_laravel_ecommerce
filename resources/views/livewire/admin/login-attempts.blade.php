<div>
    <div class="flex flex-col gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Login Attempts</h1>
            <p class="text-sm text-gray-500 mt-1">Monitor successful and failed login attempts across the store.</p>
        </div>

        <div class="bg-white rounded-2xl border border-gray-200 p-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <div class="lg:col-span-1">
                    <label class="block text-xs font-medium text-gray-500 mb-1">Search</label>
                    <input type="text" wire:model.live.debounce.400ms="search" placeholder="Email or IP..."
                           class="w-full rounded-xl border-gray-300 text-sm focus:border-primary-500 focus:ring-primary-500">
                </div>

                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1">Status</label>
                    <select wire:model.live="status" class="w-full rounded-xl border-gray-300 text-sm focus:border-primary-500 focus:ring-primary-500">
                        <option value="">All</option>
                        <option value="success">Success</option>
                        <option value="failed">Failed</option>
                        <option value="locked">Locked</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1">From</label>
                    <input type="date" wire:model.live="dateFrom" class="w-full rounded-xl border-gray-300 text-sm focus:border-primary-500 focus:ring-primary-500">
                </div>

                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1">To</label>
                    <input type="date" wire:model.live="dateTo" class="w-full rounded-xl border-gray-300 text-sm focus:border-primary-500 focus:ring-primary-500">
                </div>
            </div>

            @if ($search || $status || $dateFrom || $dateTo)
                <div class="mt-3">
                    <button wire:click="resetFilters" class="text-xs font-medium text-primary-600 hover:text-primary-700">
                        Clear filters
                    </button>
                </div>
            @endif
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-gray-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Date</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Email</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">User</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">IP Address</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Status</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Reason</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Device</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($attempts as $attempt)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 whitespace-nowrap text-gray-600">
                                {{ $attempt->created_at->format('M d, Y h:i A') }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-gray-800">{{ $attempt->email }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                {{ $attempt->user?->name ?? '-' }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-gray-600 font-mono text-xs">{{ $attempt->ip_address }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                @php
                                    $badgeColor = match ($attempt->status) {
                                        'success' => 'bg-green-50 text-green-700',
                                        'failed' => 'bg-red-50 text-red-700',
                                        'locked' => 'bg-orange-50 text-orange-700',
                                        default => 'bg-gray-50 text-gray-700',
                                    };
                                @endphp
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium {{ $badgeColor }}">
                                    {{ ucfirst($attempt->status) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-gray-600">{{ $attempt->reason ? str_replace('_', ' ', $attempt->reason) : '-' }}</td>
                            <td class="px-4 py-3 text-gray-500 text-xs max-w-xs truncate" title="{{ $attempt->user_agent }}">
                                {{ $attempt->user_agent ?? '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-10 text-center text-gray-400">
                                No login attempts found for the selected filters.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($attempts->hasPages())
            <div class="px-4 py-3 border-t border-gray-100">
                {{ $attempts->links('livewire.admin.partials.pagination') }}
            </div>
        @endif
    </div>
</div>
