<div class="space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Vendors</h1>
            <p class="text-sm text-gray-500 mt-1">Suppliers and service providers. Attach them to expenses now, and to stock purchases later.</p>
        </div>
        @can('finance_vendors.create')
            <button type="button" wire:click="startCreate"
                    class="px-4 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition shadow-sm">
                Add Vendor
            </button>
        @endcan
    </div>

    @if (session('success'))
        <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-100 text-sm font-semibold text-emerald-700">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="p-3 rounded-xl bg-red-50 border border-red-100 text-sm font-semibold text-red-700">{{ session('error') }}</div>
    @endif

    @if ($showForm)
        <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6">
            <h2 class="text-base font-bold text-gray-900 mb-5">{{ $editingId ? 'Edit Vendor' : 'New Vendor' }}</h2>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Name</label>
                    <input type="text" wire:model="name"
                           class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                    @error('name') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Contact Person</label>
                    <input type="text" wire:model="contact_person"
                           class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                    @error('contact_person') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Phone</label>
                    <input type="text" wire:model="phone"
                           class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                    @error('phone') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Email</label>
                    <input type="email" wire:model="email"
                           class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                    @error('email') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div class="md:col-span-2">
                    <label class="block text-xs font-bold text-gray-600 mb-1">Address</label>
                    <input type="text" wire:model="address"
                           class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                    @error('address') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div class="md:col-span-2">
                    <label class="block text-xs font-bold text-gray-600 mb-1">Notes</label>
                    <textarea wire:model="notes" rows="2"
                              class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500"></textarea>
                    @error('notes') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="flex items-center gap-3 mt-6">
                <button type="button" wire:click="save" wire:loading.attr="disabled"
                        class="px-5 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition shadow-sm">
                    {{ $editingId ? 'Save Changes' : 'Create Vendor' }}
                </button>
                <button type="button" wire:click="cancel"
                        class="px-5 py-2.5 bg-white border border-gray-200 text-gray-700 text-sm font-bold rounded-xl hover:bg-gray-50 transition">Cancel</button>
            </div>
        </div>
    @endif

    <div class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="px-6 py-5 border-b border-gray-100 flex flex-wrap items-center justify-between gap-3">
            <input type="text" wire:model.live.debounce.400ms="search" placeholder="Search name, phone, contact"
                   class="w-full sm:w-72 rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
            <label class="flex items-center gap-2 text-xs font-semibold text-gray-500 cursor-pointer">
                <input type="checkbox" wire:model.live="showArchived" class="rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                Show archived
            </label>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-50">
                <thead class="bg-gray-50/50">
                    <tr>
                        <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Vendor</th>
                        <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Contact</th>
                        <th class="px-6 py-3 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Expenses</th>
                        <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse ($vendors as $vendor)
                        <tr wire:key="vendor-{{ $vendor->id }}" class="hover:bg-gray-50/60 transition-colors">
                            <td class="px-6 py-4">
                                <p class="text-sm font-bold text-gray-900">{{ $vendor->name }}</p>
                                @if ($vendor->address)
                                    <p class="text-[11px] text-gray-400">{{ \Illuminate\Support\Str::limit($vendor->address, 50) }}</p>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">
                                {{ $vendor->contact_person ?: '—' }}
                                @if ($vendor->phone)
                                    <p class="text-[11px] text-gray-400">{{ $vendor->phone }}</p>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-sm text-right text-gray-700">{{ number_format($vendor->expenses_count) }}</td>
                            <td class="px-6 py-4">
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider
                                    {{ $vendor->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-200 text-gray-600' }}">
                                    {{ $vendor->is_active ? 'Active' : 'Archived' }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right whitespace-nowrap">
                                @can('finance_vendors.edit')
                                    <button type="button" wire:click="edit({{ $vendor->id }})"
                                            class="text-xs font-bold text-primary-600 hover:text-primary-800 mr-3">Edit</button>
                                @endcan
                                @can('finance_vendors.archive')
                                    @if ($vendor->is_active)
                                        <button type="button" wire:click="archive({{ $vendor->id }})"
                                                wire:confirm="Archive this vendor?"
                                                class="text-xs font-bold text-red-500 hover:text-red-700">Archive</button>
                                    @else
                                        <button type="button" wire:click="restore({{ $vendor->id }})"
                                                class="text-xs font-bold text-emerald-600 hover:text-emerald-800">Restore</button>
                                    @endif
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-6 py-12 text-center text-sm text-gray-400">No vendors yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($vendors->hasPages())
            <div class="px-6 py-4 border-t border-gray-100">{{ $vendors->links() }}</div>
        @endif
    </div>
</div>
