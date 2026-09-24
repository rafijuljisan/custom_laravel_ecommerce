<div class="space-y-6">

    <div>
        <h1 class="text-2xl font-bold text-gray-900">Coupons</h1>
        <p class="text-sm text-gray-500 mt-0.5">Manage promotional codes and discounts</p>
    </div>

    {{-- Flash Messages (floating toast, top-right) --}}
    <x-admin.flash-toast />

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Form (Left Column) -->
        <div class="bg-white rounded-2xl shadow-sm p-6 border border-gray-100 col-span-1 h-fit">
            <h2 class="text-lg font-bold text-gray-900 mb-5 flex items-center gap-2">
                @if($editingId)
                    <span class="w-2 h-2 rounded-full bg-amber-500"></span> Edit Coupon
                @else
                    <span class="w-2 h-2 rounded-full bg-primary-600"></span> Create New Coupon
                @endif
            </h2>

            <form wire:submit="save" class="space-y-4">
                <div>
                    <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1.5">Coupon Code</label>
                    <input type="text" wire:model="code" class="w-full rounded-xl border border-gray-200 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 bg-gray-50 focus:bg-white transition uppercase font-mono tracking-widest" placeholder="e.g. EID2026">
                    @error('code') <span class="text-red-500 text-xs mt-1 font-bold">{{ $message }}</span> @enderror
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1.5">Type</label>
                        <select wire:model="type" class="w-full rounded-xl border border-gray-200 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 bg-gray-50 focus:bg-white transition font-medium">
                            <option value="fixed">Fixed (৳)</option>
                            <option value="percent">Percent (%)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1.5">Discount Value</label>
                        <input type="number" step="0.01" wire:model="value" class="w-full rounded-xl border border-gray-200 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 bg-gray-50 focus:bg-white transition">
                        @error('value') <span class="text-red-500 text-xs mt-1 font-bold">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div>
                    <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1.5">Minimum Spend (৳) <span class="text-gray-400 lowercase normal-case">- Optional</span></label>
                    <input type="number" step="0.01" wire:model="min_spend" class="w-full rounded-xl border border-gray-200 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 bg-gray-50 focus:bg-white transition">
                </div>

                <div>
                    <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1.5">Expiry Date <span class="text-gray-400 lowercase normal-case">- Optional</span></label>
                    <input type="date" wire:model="expires_at" class="w-full rounded-xl border border-gray-200 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 bg-gray-50 focus:bg-white transition">
                </div>

                <div class="flex items-center justify-between px-4 py-3 bg-gray-50 border border-gray-200 rounded-xl mt-2">
                    <span class="text-sm font-bold text-gray-700">Status</span>
                    <button type="button" wire:click="$toggle('is_active')" class="relative inline-flex h-5 w-9 rounded-full border-2 border-transparent transition-colors duration-200 focus:outline-none cursor-pointer {{ $is_active ? 'bg-primary-600' : 'bg-gray-300' }}">
                        <span class="inline-block h-4 w-4 transform rounded-full bg-white shadow transition duration-200 {{ $is_active ? 'translate-x-4' : 'translate-x-0' }}"></span>
                    </button>
                </div>

                <div class="flex gap-3 pt-2">
                    @if($editingId)
                        <button type="button" wire:click="cancelEdit" class="flex-1 py-2.5 px-4 border border-gray-200 rounded-xl text-sm font-bold text-gray-600 hover:bg-gray-50 transition shadow-sm">
                            Cancel
                        </button>
                    @endif
                    <button type="submit" class="flex-1 py-2.5 px-4 border border-transparent rounded-xl shadow-sm text-sm font-bold text-white bg-primary-600 hover:bg-primary-700 transition">
                        {{ $editingId ? 'Save Changes' : 'Create Coupon' }}
                    </button>
                </div>
            </form>
        </div>

        <!-- Coupons Table (Right Columns) -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 col-span-1 lg:col-span-2 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-100">
                    <thead class="bg-gray-50/50">
                        <tr>
                            <th class="px-6 py-4 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">Code</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">Discount</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">Conditions</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-4 text-right text-xs font-bold text-gray-400 uppercase tracking-wider">Action</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-50">
                        @forelse ($coupons as $coupon)
                            <tr class="hover:bg-gray-50 transition-colors {{ $editingId === $coupon->id ? 'bg-primary-50/50' : '' }}">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-3 py-1.5 bg-gray-100 text-gray-900 font-bold text-sm rounded-lg border border-gray-200 tracking-widest font-mono shadow-sm">
                                        {{ $coupon->code }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-black text-primary-600">
                                    @if($coupon->type === 'fixed')
                                        ৳{{ number_format($coupon->value, 2) }}
                                    @else
                                        {{ number_format($coupon->value, 0) }}%
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-xs text-gray-500 space-y-1">
                                    <div>Min Spend: <span class="font-bold text-gray-900">{{ $coupon->min_spend ? '৳'.number_format($coupon->min_spend, 2) : 'None' }}</span></div>
                                    <div>Expires: <span class="font-bold text-gray-900">{{ $coupon->expires_at ? \Carbon\Carbon::parse($coupon->expires_at)->format('d M Y') : 'Never' }}</span></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    @if($coupon->is_active && (!$coupon->expires_at || \Carbon\Carbon::parse($coupon->expires_at)->isFuture()))
                                        <span class="px-2.5 py-1 inline-flex text-[10px] font-bold uppercase tracking-wider rounded-full bg-green-50 text-green-700 border border-green-200">Active</span>
                                    @else
                                        <span class="px-2.5 py-1 inline-flex text-[10px] font-bold uppercase tracking-wider rounded-full bg-red-50 text-red-700 border border-red-200">Expired / Inactive</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right space-x-2">
                                    <button wire:click="edit({{ $coupon->id }})" class="text-xs text-primary-600 hover:text-white font-bold bg-primary-50 hover:bg-primary-600 px-3 py-1.5 rounded-lg transition shadow-sm">Edit</button>
                                    <button wire:click="delete({{ $coupon->id }})" wire:confirm="Delete this coupon permanently?" class="text-xs text-red-500 hover:text-red-700 font-bold px-2 py-1.5 transition hover:underline">Delete</button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-12 text-center">
                                    <div class="w-12 h-12 bg-gray-50 border border-gray-100 rounded-xl flex items-center justify-center mx-auto mb-3">
                                        <svg class="w-6 h-6 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"/></svg>
                                    </div>
                                    <p class="text-gray-900 font-bold text-sm">No coupons found.</p>
                                    <p class="text-gray-500 text-xs mt-1">Create your first promo code using the form on the left.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
