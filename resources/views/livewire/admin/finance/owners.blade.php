<div class="space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Business Owners</h1>
            <p class="text-sm text-gray-500 mt-1">Who owns the business, and their current split. Changing the split creates a new dated version — history is never rewritten.</p>
        </div>
        <div class="flex items-center gap-3">
            @can('finance_ownership.edit')
                <button type="button" wire:click="startAllocate" class="px-4 py-2.5 bg-white border border-primary-200 text-primary-700 text-sm font-bold rounded-xl hover:bg-primary-50 transition shadow-sm">Set Ownership Split</button>
            @endcan
            @can('finance_owners.create')
                <button type="button" wire:click="startCreate" class="px-4 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition shadow-sm">Add Owner</button>
            @endcan
        </div>
    </div>

    @if (session('success'))
        <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-100 text-sm font-semibold text-emerald-700">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="p-3 rounded-xl bg-red-50 border border-red-100 text-sm font-semibold text-red-700">{{ session('error') }}</div>
    @endif

    {{-- Current split --}}
    <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6">
        <h2 class="text-base font-bold text-gray-900 mb-4">Current Ownership Split</h2>
        @if ($latest)
            <div class="flex flex-wrap gap-4">
                @foreach ($latest->allocations as $a)
                    <div class="px-4 py-3 rounded-2xl bg-gray-50 min-w-[140px]">
                        <p class="text-xs font-semibold text-gray-500">{{ $a->owner?->name }}</p>
                        <p class="text-xl font-black text-gray-900">{{ number_format((float) $a->percentage, 2) }}%</p>
                    </div>
                @endforeach
            </div>
            <p class="text-[11px] text-gray-400 mt-3">Effective from {{ $latest->effective_from->format('M j, Y') }}</p>
        @else
            <p class="text-sm text-amber-600 font-semibold">No ownership split set yet. Distributions cannot run until one exists.</p>
        @endif
    </div>

    {{-- Owner form --}}
    @if ($showForm)
        <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6">
            <h2 class="text-base font-bold text-gray-900 mb-5">{{ $editingId ? 'Edit Owner' : 'New Owner' }}</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Name</label>
                    <input type="text" wire:model="name" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                    @error('name') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Phone</label>
                    <input type="text" wire:model="phone" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Email</label>
                    <input type="email" wire:model="email" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                    @error('email') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div class="md:col-span-2">
                    <label class="block text-xs font-bold text-gray-600 mb-1">Notes</label>
                    <textarea wire:model="notes" rows="2" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500"></textarea>
                </div>
            </div>
            <div class="flex items-center gap-3 mt-6">
                <button type="button" wire:click="save" class="px-5 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition shadow-sm">{{ $editingId ? 'Save Changes' : 'Add Owner' }}</button>
                <button type="button" wire:click="cancel" class="px-5 py-2.5 bg-white border border-gray-200 text-gray-700 text-sm font-bold rounded-xl hover:bg-gray-50 transition">Cancel</button>
            </div>
        </div>
    @endif

    {{-- Owners list --}}
    <div class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden">
        <table class="min-w-full divide-y divide-gray-50">
            <thead class="bg-gray-50/50">
                <tr>
                    <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Owner</th>
                    <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Contact</th>
                    <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Status</th>
                    <th class="px-6 py-3 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                @forelse ($owners as $owner)
                    <tr wire:key="owner-{{ $owner->id }}" class="hover:bg-gray-50/60 transition-colors">
                        <td class="px-6 py-3 text-sm font-bold text-gray-900">{{ $owner->name }}</td>
                        <td class="px-6 py-3 text-sm text-gray-600">{{ $owner->phone }}{{ $owner->email ? ' · ' . $owner->email : '' }}</td>
                        <td class="px-6 py-3">
                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider {{ $owner->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-200 text-gray-600' }}">{{ $owner->is_active ? 'Active' : 'Archived' }}</span>
                        </td>
                        <td class="px-6 py-3 text-right whitespace-nowrap">
                            @can('finance_owners.edit')
                                <button type="button" wire:click="edit({{ $owner->id }})" class="text-xs font-bold text-primary-600 hover:text-primary-800 mr-3">Edit</button>
                            @endcan
                            @can('finance_owners.archive')
                                @if ($owner->is_active)
                                    <button type="button" wire:click="archive({{ $owner->id }})" class="text-xs font-bold text-red-500 hover:text-red-700">Archive</button>
                                @else
                                    <button type="button" wire:click="restore({{ $owner->id }})" class="text-xs font-bold text-emerald-600 hover:text-emerald-800">Restore</button>
                                @endif
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-6 py-12 text-center text-sm text-gray-400">No owners yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- History --}}
    @if ($history->count() > 1)
        <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6">
            <h2 class="text-base font-bold text-gray-900 mb-4">Ownership History</h2>
            <div class="space-y-3">
                @foreach ($history as $version)
                    <div class="p-3 rounded-xl bg-gray-50 text-xs text-gray-600">
                        <span class="font-bold">{{ $version->effective_from->format('M j, Y') }}:</span>
                        {{ $version->allocations->map(fn ($a) => number_format((float) $a->percentage, 1) . '% ' . $a->owner?->name)->implode(', ') }}
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Allocation modal --}}
    @if ($showAllocate)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
            <div class="bg-white rounded-3xl shadow-xl w-full max-w-lg max-h-[90vh] overflow-y-auto p-6">
                <h3 class="text-base font-bold text-gray-900">Set Ownership Split</h3>
                <p class="text-xs text-gray-500 mt-1 mb-4">Must add up to 100%. Creates a new version — distributions before the start date keep using the old split.</p>

                @error('allocationLines') <div class="mb-3 p-2.5 rounded-xl bg-red-50 text-xs font-semibold text-red-700">{{ $message }}</div> @enderror

                <label class="block text-xs font-bold text-gray-600 mb-1">Effective from</label>
                <input type="date" wire:model="allocation_date" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500 mb-4">
                @error('allocation_date') <p class="text-xs text-red-600 mt-1 mb-2">{{ $message }}</p> @enderror

                <div class="space-y-3">
                    @foreach ($allocationLines as $i => $line)
                        <div wire:key="own-line-{{ $i }}" class="grid grid-cols-12 gap-3 items-start">
                            <div class="col-span-7">
                                <select wire:model="allocationLines.{{ $i }}.business_owner_id" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                                    <option value="">Select owner</option>
                                    @foreach ($activeOwners as $owner)
                                        <option value="{{ $owner->id }}">{{ $owner->name }}</option>
                                    @endforeach
                                </select>
                                @error('allocationLines.' . $i . '.business_owner_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div class="col-span-4">
                                <div class="relative">
                                    <input type="number" step="0.01" min="0" max="100" wire:model.live="allocationLines.{{ $i }}.percentage"
                                           class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500 pr-7">
                                    <span class="absolute right-3 top-2.5 text-xs text-gray-400">%</span>
                                </div>
                            </div>
                            <div class="col-span-1 pt-2 text-right">
                                <button type="button" wire:click="removeAllocationLine({{ $i }})" class="text-gray-400 hover:text-red-500 text-lg leading-none">&times;</button>
                            </div>
                        </div>
                    @endforeach
                </div>

                <button type="button" wire:click="addAllocationLine" class="mt-3 text-xs font-bold text-primary-600 hover:text-primary-800">+ Add owner</button>

                <div class="mt-4 p-3 rounded-xl {{ abs($this->allocationTotal - 100) < 0.05 ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }} text-sm font-bold text-center">
                    Total: {{ number_format($this->allocationTotal, 2) }}%
                </div>

                <div class="flex items-center justify-end gap-3 mt-5">
                    <button type="button" wire:click="cancelAllocate" class="px-4 py-2.5 bg-white border border-gray-200 text-gray-700 text-sm font-bold rounded-xl hover:bg-gray-50 transition">Cancel</button>
                    <button type="button" wire:click="saveAllocation" class="px-4 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition">Save Split</button>
                </div>
            </div>
        </div>
    @endif
</div>
