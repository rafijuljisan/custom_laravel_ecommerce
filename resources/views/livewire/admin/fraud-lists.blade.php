<div>

    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900">Fraud Blacklist / Whitelist</h1>
        <p class="text-sm text-gray-500 mt-1">Manage phone numbers or addresses that should always be flagged (blacklist) or always be trusted (whitelist).</p>
    </div>

    @if (session('success'))
        <div class="mb-4 bg-green-50 text-green-700 border border-green-100 px-4 py-3 rounded-xl text-sm font-medium">
            {{ session('success') }}
        </div>
    @endif

    {{-- Add entry form --}}
    <div class="bg-white rounded-2xl border border-gray-200 p-4 mb-6">
        <h2 class="text-base font-semibold text-gray-900 mb-5">Add Entry</h2>
        <form wire:submit.prevent="addEntry" class="grid grid-cols-1 sm:grid-cols-4 gap-4 items-end">
            <div>
                <label class="block text-xs font-bold tracking-wide text-gray-700 uppercase mb-2">Type</label>
                <select wire:model="newType" class="w-full rounded-xl border border-gray-200 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500">
                    <option value="phone">Phone</option>
                    <option value="address">Address</option>
                </select>
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-bold tracking-wide text-gray-700 uppercase mb-2">Value</label>
                <input type="text" wire:model="newValue" placeholder="e.g. 017XXXXXXXX"
                       class="w-full rounded-xl border border-gray-200 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500">
                @error('newValue') <p class="text-red-500 text-xs mt-1.5 font-medium">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-xs font-bold tracking-wide text-gray-700 uppercase mb-2">List</label>
                <select wire:model="newListType" class="w-full rounded-xl border border-gray-200 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500">
                    <option value="blacklist">Blacklist</option>
                    <option value="whitelist">Whitelist</option>
                </select>
            </div>
            <div class="sm:col-span-3">
                <label class="block text-xs font-bold tracking-wide text-gray-700 uppercase mb-2">Reason <span class="text-gray-400 font-normal lowercase">(optional)</span></label>
                <input type="text" wire:model="newReason" placeholder="Why is this being added?"
                       class="w-full rounded-xl border border-gray-200 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500">
            </div>
            <div>
                <button type="submit" class="w-full bg-primary-600 hover:bg-primary-700 text-white font-bold py-2.5 rounded-xl transition shadow-sm">
                    Add
                </button>
            </div>
        </form>
    </div>

    {{-- Filters --}}
    <div class="bg-white rounded-2xl border border-gray-200 p-4 mb-4 flex flex-wrap gap-3 items-center">
        <input type="text" wire:model.live.debounce.400ms="search" placeholder="Search value..."
               class="flex-1 min-w-[180px] rounded-xl border border-gray-200 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500">
        <select wire:model.live="listType" class="rounded-xl border border-gray-200 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500">
            <option value="">All Lists</option>
            <option value="blacklist">Blacklist</option>
            <option value="whitelist">Whitelist</option>
        </select>
    </div>

    {{-- Table --}}
    <div class="bg-white rounded-2xl border border-gray-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Type</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Value</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">List</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Reason</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Added By</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Date</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($entries as $entry)
                        <tr wire:key="fraud-entry-{{ $entry->id }}" class="hover:bg-gray-50">
                            <td class="px-4 py-3 whitespace-nowrap capitalize text-gray-700">{{ $entry->type }}</td>
                            <td class="px-4 py-3 whitespace-nowrap text-gray-900 font-medium">{{ $entry->value }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium {{ $entry->list_type === 'blacklist' ? 'bg-red-50 text-red-700' : 'bg-green-50 text-green-700' }}">
                                    {{ ucfirst($entry->list_type) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-gray-600">{{ $entry->reason ?: '-' }}</td>
                            <td class="px-4 py-3 whitespace-nowrap text-gray-600">{{ $entry->creator?->name ?? '-' }}</td>
                            <td class="px-4 py-3 whitespace-nowrap text-gray-500 text-xs">{{ $entry->created_at->format('M d, Y h:i A') }}</td>
                            <td class="px-4 py-3 whitespace-nowrap text-right">
                                <button wire:click="deleteEntry({{ $entry->id }})"
                                        wire:confirm="Remove this entry?"
                                        class="text-red-500 hover:text-red-700 text-xs font-medium">
                                    Remove
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-10 text-center text-gray-400">
                                No entries found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($entries->hasPages())
            <div class="px-4 py-3 border-t border-gray-100">
                {{ $entries->links() }}
            </div>
        @endif
    </div>
</div>
