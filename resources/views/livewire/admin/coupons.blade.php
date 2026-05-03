<div class="space-y-6">

    <div>
        <h1 class="text-2xl font-bold text-gray-900">Coupons</h1>
        <p class="text-sm text-gray-500 mt-0.5">Manage promotional codes and discounts</p>
    </div>

    @if (session()->has('success'))
        <div class="flex items-center gap-3 px-4 py-3 bg-green-50 border border-green-200 text-green-700 rounded-xl text-sm">
            <svg class="w-5 h-5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
            </svg>
            {{ session('success') }}
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Create Form (Left Column) -->
        <div class="bg-white rounded-2xl shadow-sm p-6 border border-gray-100 col-span-1 h-fit">
            <h2 class="text-lg font-semibold text-gray-900 mb-5">Create New Coupon</h2>

            <form wire:submit="save" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Coupon Code</label>
                    <input type="text" wire:model="code" class="w-full rounded-xl border-gray-200 border px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 uppercase" placeholder="e.g. EID2026">
                    @error('code') <span class="text-red-500 text-xs mt-1">{{ $message }}</span> @enderror
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Type</label>
                        <select wire:model="type" class="w-full rounded-xl border-gray-200 border px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 bg-white">
                            <option value="fixed">Fixed Amount (৳)</option>
                            <option value="percent">Percentage (%)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Discount Value</label>
                        <input type="number" step="0.01" wire:model="value" class="w-full rounded-xl border-gray-200 border px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        @error('value') <span class="text-red-500 text-xs mt-1">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Minimum Spend (৳) <span class="text-gray-400 font-normal">- Optional</span></label>
                    <input type="number" step="0.01" wire:model="min_spend" class="w-full rounded-xl border-gray-200 border px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Expiry Date <span class="text-gray-400 font-normal">- Optional</span></label>
                    <input type="date" wire:model="expires_at" class="w-full rounded-xl border-gray-200 border px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>

                <div class="flex items-center pt-2">
                    <input type="checkbox" wire:model="is_active" class="h-4 w-4 text-indigo-600 border-gray-300 rounded focus:ring-indigo-500">
                    <label class="ml-2 block text-sm text-gray-900 font-medium">Coupon is Active</label>
                </div>

                <button type="submit" class="w-full mt-4 flex justify-center py-2.5 px-4 border border-transparent rounded-xl shadow-sm text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 transition">
                    Create Coupon
                </button>
            </form>
        </div>

        <!-- Coupons Table (Right Columns) -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 col-span-1 lg:col-span-2 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-100">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Code</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Discount</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Conditions</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-5 py-3.5 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Action</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-50">
                        @forelse ($coupons as $coupon)
                            <tr class="hover:bg-gray-50 transition-colors">
                                <td class="px-5 py-4 whitespace-nowrap">
                                    <span class="px-2.5 py-1 bg-gray-100 text-gray-800 font-bold text-sm rounded-lg border border-gray-200 tracking-wider">
                                        {{ $coupon->code }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-sm font-bold text-indigo-600">
                                    @if($coupon->type === 'fixed')
                                        ৳{{ number_format($coupon->value, 2) }}
                                    @else
                                        {{ number_format($coupon->value, 0) }}%
                                    @endif
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-xs text-gray-500 space-y-1">
                                    <div>Min Spend: <span class="font-medium text-gray-900">{{ $coupon->min_spend ? '৳'.number_format($coupon->min_spend, 2) : 'None' }}</span></div>
                                    <div>Expires: <span class="font-medium text-gray-900">{{ $coupon->expires_at ? \Carbon\Carbon::parse($coupon->expires_at)->format('d M Y') : 'Never' }}</span></div>
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap">
                                    @if($coupon->is_active && (!$coupon->expires_at || \Carbon\Carbon::parse($coupon->expires_at)->isFuture()))
                                        <span class="px-2.5 py-1 inline-flex text-xs font-semibold rounded-full bg-green-50 text-green-700 border border-green-200">Active</span>
                                    @else
                                        <span class="px-2.5 py-1 inline-flex text-xs font-semibold rounded-full bg-red-50 text-red-700 border border-red-200">Expired / Inactive</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-right text-sm font-medium">
                                    <button wire:click="delete({{ $coupon->id }})" wire:confirm="Are you sure you want to delete this coupon?" class="text-red-500 hover:text-red-700 font-semibold bg-red-50 hover:bg-red-100 px-3 py-1.5 rounded-lg transition">Delete</button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-12 text-center">
                                    <svg class="w-12 h-12 text-gray-300 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"/>
                                    </svg>
                                    <p class="text-gray-400 text-sm">No coupons found. Create your first promo code!</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
