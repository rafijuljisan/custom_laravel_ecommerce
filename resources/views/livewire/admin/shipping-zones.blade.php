<div class="space-y-6">

    {{-- Header --}}
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-extrabold text-gray-900">Shipping Zones</h1>
            <p class="text-sm text-gray-500 mt-1">Manage delivery charges by location and weight.</p>
        </div>
        <button wire:click="openCreate"
                class="inline-flex items-center gap-2 px-5 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition shadow-sm">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
            </svg>
            Add Zone
        </button>
    </div>

    {{-- Flash --}}
    @if (session('success'))
        <div class="flex items-center gap-3 px-4 py-3 bg-green-50 border border-green-100 text-green-700 rounded-xl text-sm font-bold">
            <svg class="w-5 h-5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
            </svg>
            {{ session('success') }}
        </div>
    @endif

    {{-- Zones Table --}}
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
        <table class="w-full text-sm text-left">
            <thead class="bg-gray-50 text-gray-500 text-xs uppercase tracking-wider border-b border-gray-200">
                <tr>
                    <th class="px-6 py-4 font-semibold">Zone</th>
                    <th class="px-6 py-4 font-semibold">Base Charge</th>
                    <th class="px-6 py-4 font-semibold">Per KG</th>
                    <th class="px-6 py-4 font-semibold">Free Above</th>
                    <th class="px-6 py-4 font-semibold">Default Courier</th>
                    <th class="px-6 py-4 font-semibold">Status</th>
                    <th class="px-6 py-4 font-semibold text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($zones as $zone)
                    <tr class="hover:bg-gray-50/50 transition">
                        <td class="px-6 py-4">
                            <p class="font-bold text-gray-900">{{ $zone->name }}</p>
                            <p class="text-xs text-gray-400 font-mono mt-0.5">{{ $zone->slug }}</p>
                        </td>
                        <td class="px-6 py-4 font-bold text-gray-900">৳{{ number_format($zone->base_charge, 2) }}</td>
                        <td class="px-6 py-4 text-gray-700">৳{{ number_format($zone->per_kg_charge, 2) }}</td>
                        <td class="px-6 py-4 text-gray-700">
                            @if ($zone->free_above)
                                <span class="text-green-600 font-bold">৳{{ number_format($zone->free_above, 2) }}</span>
                            @else
                                <span class="text-gray-400">—</span>
                            @endif
                        </td>
                        <td class="px-6 py-4">
                            @if ($zone->default_courier)
                                <span class="px-2 py-1 text-[10px] font-bold uppercase rounded-full tracking-wide bg-indigo-100 text-indigo-700">
                                    {{ $zone->default_courier_label }}
                                </span>
                            @else
                                <span class="text-gray-400 text-xs">Not set</span>
                            @endif
                        </td>
                        <td class="px-6 py-4">
                            <button wire:click="toggleActive({{ $zone->id }})"
                                    class="px-2.5 py-1 text-[10px] font-bold uppercase rounded-full tracking-wide transition
                                        {{ $zone->is_active ? 'bg-green-100 text-green-700 hover:bg-green-200' : 'bg-gray-100 text-gray-500 hover:bg-gray-200' }}">
                                {{ $zone->is_active ? 'Active' : 'Inactive' }}
                            </button>
                        </td>
                        <td class="px-6 py-4 text-right">
                            <div class="flex items-center justify-end gap-3">
                                <button wire:click="openEdit({{ $zone->id }})"
                                        class="text-primary-600 hover:text-primary-700 font-semibold transition">Edit</button>
                                <button wire:click="delete({{ $zone->id }})"
                                        wire:confirm="Delete this shipping zone? Orders using it will keep their data."
                                        class="text-red-500 hover:text-red-700 font-semibold transition">Delete</button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-6 py-12 text-center text-gray-400 text-sm">
                            No shipping zones yet. Click "Add Zone" to create one.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Slide-over Form --}}
    @if ($showForm)
        <div class="fixed inset-0 bg-black/40 z-40 flex items-start justify-end" wire:click.self="closeForm">
            <div class="relative bg-white w-full max-w-md h-full shadow-2xl overflow-y-auto z-50 p-8 space-y-6">

                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-extrabold text-gray-900">
                        {{ $editingId ? 'Edit Zone' : 'New Shipping Zone' }}
                    </h2>
                    <button wire:click="closeForm" class="text-gray-400 hover:text-gray-600 transition">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <div class="space-y-5">

                    {{-- Name --}}
                    <div>
                        <label class="block text-xs font-bold text-gray-600 uppercase tracking-wider mb-1.5">Zone Name <span class="text-red-500">*</span></label>
                        <input type="text" wire:model.live="name" placeholder="e.g. Dhaka City"
                               class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 bg-gray-50 focus:bg-white transition">
                        @error('name') <p class="text-red-500 text-xs mt-1 font-medium">{{ $message }}</p> @enderror
                    </div>

                    {{-- Slug --}}
                    <div>
                        <label class="block text-xs font-bold text-gray-600 uppercase tracking-wider mb-1.5">Slug <span class="text-red-500">*</span></label>
                        <input type="text" wire:model="slug" placeholder="dhaka_city"
                               class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-primary-500 bg-gray-50 focus:bg-white transition">
                        @error('slug') <p class="text-red-500 text-xs mt-1 font-medium">{{ $message }}</p> @enderror
                    </div>

                    {{-- Base Charge + Per KG --}}
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-gray-600 uppercase tracking-wider mb-1.5">Base Charge (৳) <span class="text-red-500">*</span></label>
                            <input type="number" wire:model="base_charge" min="0" step="0.01"
                                   class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 bg-gray-50 focus:bg-white transition">
                            @error('base_charge') <p class="text-red-500 text-xs mt-1 font-medium">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-600 uppercase tracking-wider mb-1.5">Per KG (৳) <span class="text-red-500">*</span></label>
                            <input type="number" wire:model="per_kg_charge" min="0" step="0.01"
                                   class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 bg-gray-50 focus:bg-white transition">
                            @error('per_kg_charge') <p class="text-red-500 text-xs mt-1 font-medium">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    {{-- Free Above --}}
                    <div>
                        <label class="block text-xs font-bold text-gray-600 uppercase tracking-wider mb-1.5">
                            Free Shipping Above (৳)
                            <span class="text-gray-400 normal-case font-normal ml-1">— leave blank to never offer free shipping</span>
                        </label>
                        <input type="number" wire:model="free_above" min="0" step="0.01" placeholder="e.g. 1000"
                               class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 bg-gray-50 focus:bg-white transition">
                        @error('free_above') <p class="text-red-500 text-xs mt-1 font-medium">{{ $message }}</p> @enderror
                    </div>

                    {{-- Sort Order --}}
                    <div>
                        <label class="block text-xs font-bold text-gray-600 uppercase tracking-wider mb-1.5">Sort Order</label>
                        <input type="number" wire:model="sort_order" min="0"
                               class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 bg-gray-50 focus:bg-white transition">
                    </div>

                    {{-- Default Courier (suggested courier for unbooked orders in this zone) --}}
                    <div>
                        <label class="block text-xs font-bold text-gray-600 uppercase tracking-wider mb-1.5">
                            Default Courier
                            <span class="text-gray-400 normal-case font-normal ml-1">— shown as a suggestion on unbooked orders</span>
                        </label>
                        <select wire:model="default_courier"
                                class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 bg-gray-50 focus:bg-white transition">
                            <option value="">No suggestion</option>
                            @foreach (\App\Models\ShippingZone::COURIERS as $courier)
                                <option value="{{ $courier }}">{{ ucfirst($courier) }}</option>
                            @endforeach
                        </select>
                        @error('default_courier') <p class="text-red-500 text-xs mt-1 font-medium">{{ $message }}</p> @enderror
                    </div>

                    {{-- Active toggle --}}
                    <div class="flex items-center gap-3">
                        <input type="checkbox" wire:model="is_active" id="zone_active"
                               class="w-4 h-4 text-primary-600 rounded focus:ring-primary-500 cursor-pointer">
                        <label for="zone_active" class="text-sm font-semibold text-gray-700 cursor-pointer">Active (visible at checkout)</label>
                    </div>

                </div>

                {{-- Actions --}}
                <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100">
                    <button wire:click="closeForm"
                            class="px-5 py-2.5 text-sm font-bold text-gray-600 hover:text-gray-900 bg-gray-100 hover:bg-gray-200 rounded-xl transition">
                        Cancel
                    </button>
                    <button wire:click="save"
                            class="px-6 py-2.5 text-sm font-bold text-white bg-primary-600 hover:bg-primary-700 rounded-xl transition shadow-sm">
                        {{ $editingId ? 'Update Zone' : 'Create Zone' }}
                    </button>
                </div>

            </div>
        </div>
    @endif

</div>
