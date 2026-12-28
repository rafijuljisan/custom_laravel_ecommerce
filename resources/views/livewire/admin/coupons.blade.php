<div class="space-y-6" x-data x-on:open-new-tab.window="window.open($event.detail.url, '_blank')">
    @php
        $input = 'w-full rounded-xl border border-gray-200 px-4 py-2.5 text-sm bg-gray-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 transition';
        $label = 'block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1.5';
        $badges = [
            'active'    => 'bg-green-50 text-green-700 border-green-200',
            'scheduled' => 'bg-blue-50 text-blue-700 border-blue-200',
            'expired'   => 'bg-red-50 text-red-700 border-red-200',
            'inactive'  => 'bg-gray-100 text-gray-500 border-gray-200',
        ];
    @endphp

    <div>
        <h1 class="text-2xl font-bold text-gray-900">Coupons &amp; Wish Cards</h1>
        <p class="text-sm text-gray-500 mt-0.5">Manage promotional codes and print thank-you cards</p>
    </div>

    <x-admin.flash-toast />

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <div class="bg-white rounded-2xl shadow-sm p-6 border border-gray-100 h-fit">
            <h2 class="text-lg font-bold text-gray-900 mb-5">{{ $editingId ? 'Edit Coupon' : 'Create New Coupon' }}</h2>

            <form wire:submit="save" class="space-y-4">
                <div>
                    <label class="{{ $label }}">Campaign Name (optional)</label>
                    <input type="text" wire:model="name" class="{{ $input }}" placeholder="e.g. Eid thank-you">
                    @error('name') <span class="text-red-500 text-xs font-bold">{{ $message }}</span> @enderror
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="{{ $label }}">Code Type</label>
                        <select wire:model.live="code_mode" class="{{ $input }}">
                            <option value="shared">One shared code</option>
                            <option value="unique">Single-use per card</option>
                        </select>
                        @error('code_mode') <span class="text-red-500 text-xs font-bold">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="{{ $label }}">{{ $code_mode === 'unique' ? 'Code Prefix' : 'Coupon Code' }}</label>
                        <input type="text" wire:model="code" class="{{ $input }} uppercase font-mono" placeholder="EID2026">
                        @error('code') <span class="text-red-500 text-xs font-bold">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="{{ $label }}">Discount Type</label>
                        <select wire:model.live="type" class="{{ $input }}">
                            <option value="fixed">Fixed (৳)</option>
                            <option value="percent">Percent (%)</option>
                        </select>
                    </div>
                    <div>
                        <label class="{{ $label }}">Discount Value</label>
                        <input type="number" step="0.01" wire:model="value" class="{{ $input }}">
                        @error('value') <span class="text-red-500 text-xs font-bold">{{ $message }}</span> @enderror
                    </div>
                    <div class="col-span-2">
                        <label class="{{ $label }}">Validity Period</label>
                        <select wire:model.live="periodPreset" class="{{ $input }}">
                            @foreach (\App\Support\WishCard::PERIODS as $key => $title)
                                <option value="{{ $key }}">{{ $key === 'custom' ? $title : $title . ' from today' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="{{ $label }}">Start Date</label>
                        <input type="date" wire:model="starts_at" x-on:input="$wire.periodPreset = 'custom'" class="{{ $input }}">
                        @error('starts_at') <span class="text-red-500 text-xs font-bold">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="{{ $label }}">End Date</label>
                        <input type="date" wire:model="expires_at" x-on:input="$wire.periodPreset = 'custom'" class="{{ $input }}">
                        @error('expires_at') <span class="text-red-500 text-xs font-bold">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div>
                    <label class="{{ $label }}">Minimum Spend (৳, optional)</label>
                    <input type="number" step="0.01" wire:model="min_spend" class="{{ $input }}">
                    @error('min_spend') <span class="text-red-500 text-xs font-bold">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="{{ $label }}">Applies To</label>
                    <select wire:model.live="scope" class="{{ $input }}">
                        <option value="order">Whole order</option>
                        <option value="products">Selected products only</option>
                    </select>
                </div>

                @if ($scope === 'products')
                    <div class="space-y-2">
                        <input type="text" wire:model.live.debounce.300ms="productSearch" class="{{ $input }}" placeholder="Search products…">

                        @foreach ($productResults as $product)
                            <button type="button" wire:key="result-{{ $product->id }}" wire:click="addProduct({{ $product->id }})"
                                class="block w-full text-left text-xs px-3 py-2 rounded-lg border border-gray-100 hover:bg-primary-50">
                                + {{ $product->name }}
                            </button>
                        @endforeach

                        <div class="flex flex-wrap gap-1.5">
                            @foreach ($selectedProducts as $product)
                                <button type="button" wire:key="picked-{{ $product->id }}" wire:click="removeProduct({{ $product->id }})"
                                    class="text-xs font-bold bg-primary-50 text-primary-700 rounded-lg px-2 py-1">
                                    {{ $product->name }} ×
                                </button>
                            @endforeach
                        </div>
                        @error('productIds') <span class="text-red-500 text-xs font-bold">{{ $message }}</span> @enderror
                    </div>
                @endif

                <details class="border border-gray-200 rounded-xl p-4">
                    <summary class="text-sm font-bold text-gray-700 cursor-pointer">Card text</summary>
                    <div class="space-y-3 mt-3">
                        <p class="text-[11px] text-gray-400 break-words">
                            {customer_name} {store_name} {discount} {start_date} {end_date} {period} {today} {code} {min_spend} {products}
                        </p>
                        <button type="button" wire:click="resetCardTexts" class="text-xs font-bold text-primary-600">Reset to default text</button>
                        @foreach (['headline' => 'Headline', 'message' => 'Message', 'footer' => 'Footer', 'badge_label' => 'Badge label', 'code_label' => 'Code label'] as $key => $title)
                            <div>
                                <label class="{{ $label }}">{{ $title }}</label>
                                <textarea wire:model="cardTexts.{{ $key }}" rows="{{ $key === 'message' ? 4 : 1 }}" class="{{ $input }}"></textarea>
                                @error('cardTexts.' . $key) <span class="text-red-500 text-xs font-bold">{{ $message }}</span> @enderror
                            </div>
                        @endforeach
                    </div>
                </details>

                <label class="flex items-center justify-between px-4 py-3 bg-gray-50 border border-gray-200 rounded-xl">
                    <span class="text-sm font-bold text-gray-700">Active</span>
                    <input type="checkbox" wire:model="is_active" class="rounded border-gray-300 text-primary-600">
                </label>

                <div class="flex gap-3">
                    @if ($editingId)
                        <button type="button" wire:click="cancelEdit" class="flex-1 py-2.5 border border-gray-200 rounded-xl text-sm font-bold text-gray-600">Cancel</button>
                    @endif
                    <button type="submit" class="flex-1 py-2.5 rounded-xl text-sm font-bold text-white bg-primary-600 hover:bg-primary-700">
                        {{ $editingId ? 'Save Changes' : 'Create Coupon' }}
                    </button>
                </div>
            </form>
        </div>

        <div class="lg:col-span-2 space-y-6">

            @if ($printing)
                <div class="bg-primary-50 border border-primary-200 rounded-2xl p-5 space-y-3">
                    <div class="flex justify-between items-center">
                        <h2 class="font-bold text-gray-900">Print cards: {{ $printing->name ?: $printing->code }}</h2>
                        <button type="button" wire:click="$set('printingId', null)" class="text-xs font-bold text-gray-500">Close</button>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        @include('livewire.admin.partials.card-print-options')
                    </div>
                    @if ($printing->isUnique())
                        @include('livewire.admin.partials.card-period-options')
                    @else
                        <p class="text-[11px] text-gray-500">Shared code: every card uses the dates saved on the coupon.</p>
                    @endif
                    <div class="flex flex-wrap items-center gap-2">
                        <label class="text-xs font-bold text-gray-600">Quantity</label>
                        <input type="number" min="1" max="300" wire:model="quantity" class="w-24 rounded-lg border border-gray-200 px-2 py-2 text-xs">
                        <button type="button" wire:click="printCards(true)" class="px-4 py-2 rounded-lg bg-white border border-gray-200 text-xs font-bold">Preview one</button>
                        <button type="button" wire:click="printCards" wire:loading.attr="disabled" wire:target="printCards"
                            class="px-4 py-2 rounded-lg bg-primary-600 text-white text-xs font-bold">Print cards</button>
                    </div>
                    @error('quantity') <span class="text-red-500 text-xs font-bold">{{ $message }}</span> @enderror
                    @if ($printing->isUnique())
                        <p class="text-[11px] text-gray-500">Each “Print cards” click creates new single-use codes.</p>
                    @endif
                </div>
            @endif

            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-100">
                    <thead class="bg-gray-50/50">
                        <tr>
                            @foreach (['Coupon', 'Discount', 'Validity', 'Status', 'Action'] as $heading)
                                <th class="px-4 py-3 text-left text-xs font-bold text-gray-400 uppercase">{{ $heading }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @forelse ($coupons as $coupon)
                            <tr wire:key="coupon-{{ $coupon->id }}" class="hover:bg-gray-50">
                                <td class="px-4 py-3">
                                    <span class="font-mono font-bold text-sm bg-gray-100 rounded-lg px-2 py-1">{{ $coupon->code }}</span>
                                    <div class="text-[11px] text-gray-500 mt-1">
                                        {{ $coupon->isUnique() ? "Single-use · {$coupon->used_cards_count}/{$coupon->cards_count} used" : 'Shared' }}
                                        {{ $coupon->scope === 'products' ? '· Selected products' : '' }}
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-sm font-black text-primary-600 whitespace-nowrap">
                                    {{ $coupon->type === 'percent' ? (float) $coupon->value . '%' : '৳' . number_format($coupon->value, 2) }}
                                </td>
                                <td class="px-4 py-3 text-xs text-gray-600 whitespace-nowrap">
                                    {{ $coupon->starts_at?->format('d M Y') ?? 'Now' }} – {{ $coupon->expires_at?->format('d M Y') ?? 'Never' }}
                                    <div>Min: {{ $coupon->min_spend ? '৳' . number_format($coupon->min_spend, 2) : 'None' }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-1 text-[10px] font-bold uppercase rounded-full border {{ $badges[$coupon->status()] }}">{{ $coupon->status() }}</span>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap space-x-2 text-xs font-bold">
                                    <button type="button" wire:click="openPrint({{ $coupon->id }})" class="text-emerald-600">Cards</button>
                                    <button type="button" wire:click="edit({{ $coupon->id }})" class="text-primary-600">Edit</button>
                                    <button type="button" wire:click="delete({{ $coupon->id }})" wire:confirm="Delete this coupon and all its printed codes?" class="text-red-500">Delete</button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-6 py-12 text-center text-sm text-gray-500">No coupons found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
                <h2 class="font-bold text-gray-900 mb-3">Card backgrounds</h2>
                <input type="file" wire:model="uploads" multiple accept="image/png,image/jpeg,image/webp" class="text-xs">
                <p wire:loading wire:target="uploads" class="text-xs text-gray-500 mt-1">Uploading…</p>
                @error('uploads') <p class="text-red-500 text-xs font-bold">{{ $message }}</p> @enderror
                @error('uploads.*') <p class="text-red-500 text-xs font-bold">{{ $message }}</p> @enderror

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mt-4">
                    @foreach ($this->cardBackgrounds as $background)
                        <div wire:key="bg-{{ $background->id }}">
                            <button type="button" wire:click="$set('cardBackground', '{{ $background->id }}')" title="Use this background"
                                class="block w-full rounded-xl overflow-hidden border-4 {{ (string) $cardBackground === (string) $background->id ? 'border-primary-600' : 'border-transparent' }}">
                                <img src="{{ Storage::disk('public')->url($background->path) }}" alt="{{ $background->name }}" class="w-full h-24 object-cover">
                            </button>
                            <button type="button" wire:click="deleteBackground({{ $background->id }})" wire:confirm="Delete this background?" class="text-[11px] font-bold text-red-500 mt-1">Delete</button>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>
