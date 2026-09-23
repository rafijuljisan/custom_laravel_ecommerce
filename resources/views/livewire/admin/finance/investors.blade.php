<div class="space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Investors</h1>
            <p class="text-sm text-gray-500 mt-1">People who invest in specific products, separate from business owners.</p>
        </div>
        @can('finance_investors.create')
            <button type="button" wire:click="startCreate" class="px-4 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition shadow-sm">Add Investor</button>
        @endcan
    </div>

    @if (session('success'))
        <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-100 text-sm font-semibold text-emerald-700">{{ session('success') }}</div>
    @endif

    @if ($showForm)
        <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6">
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
                <button type="button" wire:click="save" class="px-5 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition shadow-sm">{{ $editingId ? 'Save Changes' : 'Add Investor' }}</button>
                <button type="button" wire:click="cancel" class="px-5 py-2.5 bg-white border border-gray-200 text-gray-700 text-sm font-bold rounded-xl hover:bg-gray-50 transition">Cancel</button>
            </div>
        </div>
    @endif

    <div class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden">
        <table class="min-w-full divide-y divide-gray-50">
            <thead class="bg-gray-50/50">
                <tr>
                    <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Investor</th>
                    <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Contact</th>
                    <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Status</th>
                    <th class="px-6 py-3 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                @forelse ($investors as $investor)
                    <tr wire:key="inv-{{ $investor->id }}">
                        <td class="px-6 py-3 text-sm font-bold text-gray-900">{{ $investor->name }}</td>
                        <td class="px-6 py-3 text-sm text-gray-600">{{ $investor->phone }}{{ $investor->email ? ' · ' . $investor->email : '' }}</td>
                        <td class="px-6 py-3"><span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider {{ $investor->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-200 text-gray-600' }}">{{ $investor->is_active ? 'Active' : 'Archived' }}</span></td>
                        <td class="px-6 py-3 text-right whitespace-nowrap">
                            @can('finance_investors.edit')
                                <button type="button" wire:click="edit({{ $investor->id }})" class="text-xs font-bold text-primary-600 hover:text-primary-800 mr-3">Edit</button>
                            @endcan
                            @can('finance_investors.archive')
                                @if ($investor->is_active)
                                    <button type="button" wire:click="archive({{ $investor->id }})" class="text-xs font-bold text-red-500 hover:text-red-700">Archive</button>
                                @else
                                    <button type="button" wire:click="restore({{ $investor->id }})" class="text-xs font-bold text-emerald-600 hover:text-emerald-800">Restore</button>
                                @endif
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-6 py-12 text-center text-sm text-gray-400">No investors yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
