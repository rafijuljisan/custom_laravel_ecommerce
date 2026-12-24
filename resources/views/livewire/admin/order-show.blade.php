<div class="space-y-5">

    {{-- ============================================================
         Flash messages (floating toast, top-right)
    ============================================================ --}}
    <x-admin.flash-toast />

    {{-- Cancel reason popup --}}
    @if ($showCancelModal)
        <x-admin.cancel-reason-modal :count="1" />
    @endif

    {{-- Confirmation override popup --}}
    @if ($showConfirmOverride)
        <div class="fixed inset-0 z-50 flex items-end sm:items-center justify-center">
            <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" wire:click="closeConfirmOverride"></div>

            <div class="relative bg-white w-full sm:max-w-md sm:rounded-3xl rounded-t-3xl shadow-2xl overflow-hidden flex flex-col">
                <div class="px-5 pt-5 pb-3 border-b border-gray-100 flex items-center justify-between">
                    <div class="min-w-0">
                        <h2 class="text-base font-black text-gray-900">Override Confirmed By</h2>
                        <p class="text-xs text-gray-500 font-medium">Currently: <span class="font-bold text-gray-700">{{ $order->confirmedBy?->name ?? 'Unknown' }}</span></p>
                    </div>
                    <button type="button" wire:click="closeConfirmOverride" class="text-gray-400 hover:text-gray-900 bg-gray-50 p-2 rounded-full transition" aria-label="Close">
                        <span class="material-symbols-outlined text-[18px]">close</span>
                    </button>
                </div>

                <div class="p-5 space-y-4">
                    <div>
                        <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Confirmed by</label>
                        <select wire:model="overrideUserId"
                            class="w-full px-3 py-2.5 text-sm border border-gray-200 rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-primary-500">
                            <option value="">Select staff member…</option>
                            @foreach ($staffOptions as $staff)
                                <option value="{{ $staff->id }}">{{ $staff->name }}</option>
                            @endforeach
                        </select>
                        @error('overrideUserId') <p class="text-red-500 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Reason (optional)</label>
                        <textarea wire:model="overrideReason" rows="2" maxlength="200" placeholder="e.g. Confirmed on a call from Sumon's phone"
                            class="w-full px-3 py-2.5 text-sm border border-gray-200 rounded-xl resize-none focus:outline-none focus:ring-2 focus:ring-primary-500"></textarea>
                        @error('overrideReason') <p class="text-red-500 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
                    </div>

                    <p class="text-[11px] text-gray-400">
                        Only the person changes. The original confirmation time stays. An Internal Note records this change.
                    </p>
                </div>

                <div class="px-5 py-3.5 border-t border-gray-100 flex gap-2">
                    <button type="button" wire:click="closeConfirmOverride"
                        class="px-4 py-3 text-sm font-bold text-gray-600 bg-gray-100 hover:bg-gray-200 rounded-xl transition">Cancel</button>
                    <button type="button" wire:click="overrideConfirmation"
                        wire:loading.attr="disabled" wire:target="overrideConfirmation"
                        class="flex-1 py-3 text-sm font-bold text-white bg-gray-900 hover:bg-gray-800 disabled:opacity-60 rounded-xl transition shadow-sm">
                        <span wire:loading.remove wire:target="overrideConfirmation">Save Override</span>
                        <span wire:loading wire:target="overrideConfirmation">Saving…</span>
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- ============================================================
         Breadcrumb
    ============================================================ --}}
    <nav class="flex items-center gap-2 text-xs text-gray-500 font-medium">
        <a href="{{ route('admin.orders') }}" class="hover:text-gray-900 transition-colors flex items-center gap-1">
            <span class="material-symbols-outlined text-[15px]">home</span>
            Orders
        </a>
        <span class="text-gray-300">/</span>
        <span class="text-gray-900 font-mono font-semibold">
            #{{ $order->order_number ?? str_pad($order->id, 6, '0', STR_PAD_LEFT) }}
        </span>
    </nav>

    {{-- ============================================================
         Order Header Banner
    ============================================================ --}}
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="space-y-1.5 min-w-0">
            <div class="flex items-center gap-2.5 flex-wrap">
                <a href="{{ route('admin.orders') }}"
                   class="p-1.5 rounded-lg border border-gray-200 hover:bg-gray-100 text-gray-600 transition-colors shrink-0" title="Back to orders">
                    <span class="material-symbols-outlined text-[18px]">arrow_back</span>
                </a>
                <h1 class="text-xl font-black font-mono text-gray-900 tracking-tight truncate">
                    #{{ $order->order_number ?? str_pad($order->id, 6, '0', STR_PAD_LEFT) }}
                </h1>

                <x-admin.status-pill :status="$order->status" />
                <x-admin.status-pill :status="$order->payment_status" :map="['paid' => 'bg-green-100 text-green-800', 'unpaid' => 'bg-red-100 text-red-800', 'refunded' => 'bg-gray-200 text-gray-700']" />

                @if ($order->is_flagged)
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-[11px] font-bold bg-red-50 text-red-600 border border-red-200">
                        🚩 Flagged
                    </span>
                @endif

                @if ($order->isDirectDelivery())
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-[11px] font-semibold bg-violet-50 text-violet-700 border border-violet-200/80">
                        <span class="material-symbols-outlined text-[13px]">two_wheeler</span>
                        Direct Delivery
                    </span>
                @elseif ($order->courier)
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-[11px] font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200/80">
                        <span class="material-symbols-outlined text-[13px]">local_shipping</span>
                        {{ ucfirst($order->courier) }} Booked
                    </span>
                @endif
            </div>

            @if ($order->status === 'cancelled' && $order->cancel_reason)
                <div class="flex items-start gap-1.5 text-xs text-rose-700 bg-rose-50 border border-rose-200 rounded-lg px-3 py-2 max-w-xl">
                    <span class="material-symbols-outlined text-[15px] shrink-0">cancel</span>
                    <p class="break-words"><span class="font-bold">Cancel reason:</span> {{ $order->cancel_reason }}</p>
                </div>
            @endif

            <div class="flex items-center gap-2 text-xs text-gray-500 flex-wrap pt-0.5">
                <span class="flex items-center gap-1">
                    <span class="material-symbols-outlined text-[15px] text-gray-400">calendar_today</span>
                    {{ $order->created_at->format('d M Y, h:i A') }}
                    <span class="text-gray-400">({{ $order->created_at->diffForHumans() }})</span>
                </span>
                <span class="text-gray-300">·</span>
                <span class="flex items-center gap-1">
                    <span class="material-symbols-outlined text-[15px] text-gray-400">storefront</span>
                    {{ $order->sales_channel_label ?? 'Storefront' }}
                </span>
            </div>

            @if ($order->confirmed_at)
                <div class="inline-flex flex-wrap items-center gap-1.5 text-xs font-semibold text-teal-700 bg-teal-50 border border-teal-200 rounded-lg px-3 py-1.5">
                    <span class="material-symbols-outlined text-[15px]">verified</span>
                    Confirmed by <span class="font-black">{{ $order->confirmedBy?->name ?? 'Unknown' }}</span>
                    <span class="text-teal-600 font-medium">
                        · {{ $order->confirmed_at->format('d M Y, h:i A') }}
                        @if ($order->confirmed_from)
                            (from {{ \App\Models\Order::STATUS_META[$order->confirmed_from]['label'] ?? $order->confirmed_from }})
                        @endif
                    </span>
                    @if ($canOverrideConfirm)
                        <button type="button" wire:click="openConfirmOverride"
                            class="ml-1 inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-white border border-teal-300 hover:bg-teal-100 text-teal-800 text-[11px] font-bold transition">
                            <span class="material-symbols-outlined text-[13px]">swap_horiz</span> Override
                        </button>
                    @endif
                </div>
            @endif

            <p class="text-sm mt-1 flex flex-wrap items-center gap-x-2">
                <span class="font-bold text-gray-800">{{ $order->customer_name }}</span>
                @if ($order->customer_phone)
                    <a href="tel:{{ $order->customer_phone }}" class="font-mono font-bold text-primary-600 hover:underline">
                        📞 {{ $order->customer_phone }}
                    </a>
                @endif
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            @can('orders.edit')
                <a href="{{ route('admin.orders', ['reorder' => $order->id]) }}"
                   title="Open the Create Order form pre-filled from this order"
                   class="inline-flex items-center gap-1.5 px-3 py-2.5 rounded-lg border border-primary-200 bg-primary-50 hover:bg-primary-100 text-primary-700 text-xs font-bold transition-colors">
                    <span class="material-symbols-outlined text-[16px]">content_copy</span>
                    Reorder
                </a>
            @endcan

            {{-- Newer --}}
            @if ($newerId)
                <a href="{{ route('admin.orders.show', $newerId) }}"
                   class="inline-flex items-center gap-1 px-3 py-2.5 rounded-lg border border-sky-200 bg-sky-50 hover:bg-sky-100 text-sky-700 text-xs font-bold shadow-sm transition-colors">
                    <span class="material-symbols-outlined text-[15px]">chevron_left</span> Newer
                </a>
            @else
                <span class="inline-flex items-center gap-1 px-3 py-2.5 rounded-lg border border-gray-200 bg-gray-50 text-gray-300 text-xs font-bold cursor-not-allowed select-none">
                    <span class="material-symbols-outlined text-[15px]">chevron_left</span> Newer
                </span>
            @endif

            {{-- Older --}}
            @if ($olderId)
                <a href="{{ route('admin.orders.show', $olderId) }}"
                   class="inline-flex items-center gap-1 px-3 py-2.5 rounded-lg border border-violet-200 bg-violet-50 hover:bg-violet-100 text-violet-700 text-xs font-bold shadow-sm transition-colors">
                    Older <span class="material-symbols-outlined text-[15px]">chevron_right</span>
                </a>
            @else
                <span class="inline-flex items-center gap-1 px-3 py-2.5 rounded-lg border border-gray-200 bg-gray-50 text-gray-300 text-xs font-bold cursor-not-allowed select-none">
                    Older <span class="material-symbols-outlined text-[15px]">chevron_right</span>
                </span>
            @endif

            {{-- Meta Purchase event status / action --}}
            @if ($order->fb_purchase_sent_at)
                @php
                    $metaTitle = 'Sent ' . $order->fb_purchase_sent_at->format('d M Y, h:i A')
                        . ($order->purchaseConfirmedBy ? ' by ' . $order->purchaseConfirmedBy->name : '')
                        . ' — click to resend';
                @endphp
                <button type="button"
                    wire:click="resendPurchase"
                    wire:confirm="Re-send the Purchase event for this order to Meta?"
                    wire:loading.attr="disabled" wire:target="resendPurchase"
                    title="{{ $metaTitle }}"
                    class="inline-flex items-center gap-1.5 px-3 py-2.5 rounded-lg bg-gradient-to-r from-emerald-500 to-green-600 hover:from-emerald-600 hover:to-green-700 text-white text-xs font-bold shadow-sm transition disabled:opacity-60">
                    <span wire:loading.remove wire:target="resendPurchase" class="material-symbols-outlined text-[16px]">check_circle</span>
                    <span wire:loading wire:target="resendPurchase" class="material-symbols-outlined text-[16px] animate-spin">progress_activity</span>
                    <span wire:loading.remove wire:target="resendPurchase">
                        Meta Sent
                        <span class="font-medium opacity-80">· {{ $order->fb_purchase_sent_at->diffForHumans(short: true) }}</span>
                    </span>
                    <span wire:loading wire:target="resendPurchase">Sending…</span>
                </button>
            @else
                <button type="button"
                    wire:click="confirmPurchase"
                    wire:confirm="Confirm this is a genuine order and send the Purchase event to Meta?"
                    wire:loading.attr="disabled" wire:target="confirmPurchase"
                    title="Purchase event not sent yet — click to confirm and send"
                    class="inline-flex items-center gap-1.5 px-3 py-2.5 rounded-lg bg-gradient-to-r from-amber-400 to-orange-500 hover:from-amber-500 hover:to-orange-600 text-white text-xs font-bold shadow-sm transition disabled:opacity-60">
                    <span wire:loading.remove wire:target="confirmPurchase" class="relative flex w-2 h-2">
                        <span class="absolute inline-flex w-full h-full rounded-full bg-white opacity-75 animate-ping"></span>
                        <span class="relative inline-flex w-2 h-2 rounded-full bg-white"></span>
                    </span>
                    <span wire:loading wire:target="confirmPurchase" class="material-symbols-outlined text-[16px] animate-spin">progress_activity</span>
                    <span wire:loading.remove wire:target="confirmPurchase">Meta: Not Sent</span>
                    <span wire:loading wire:target="confirmPurchase">Sending…</span>
                </button>
            @endif

            <select wire:key="status-select-{{ $statusSelectNonce }}"
                wire:change="handleStatusChange($event.target.value)"
                class="text-xs font-bold rounded-lg px-3 py-2.5 border border-gray-200 bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 cursor-pointer">
                @foreach ($orderStatuses as $status => $meta)
                    @continue($status === 'lost' && $order->status !== 'lost')
                    <option value="{{ $status }}" @selected($order->status === $status)>{{ $meta['label'] }}</option>
                @endforeach
            </select>

            <a href="{{ route('orders.invoice', $order->id) }}" target="_blank"
               class="inline-flex items-center gap-1.5 px-3 py-2.5 rounded-lg bg-gray-900 hover:bg-gray-800 text-white text-xs font-bold transition-colors shadow-sm">
                <span class="material-symbols-outlined text-[16px]">print</span>
                Invoice
            </a>

            @if (auth()->user()->can('stock-incidents.create') && ($order->courier || $order->isDirectDelivery()) && in_array($order->status, \App\Services\Finance\StockIncidentService::REPORTABLE_STATUSES, true))
                <a href="{{ route('admin.stock-incidents', ['order' => $order->id]) }}"
                   class="inline-flex items-center gap-1.5 px-3 py-2.5 rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-bold transition-colors">
                    <span class="material-symbols-outlined text-[16px]">report</span>
                    Report lost / damaged
                </a>
            @endif
        </div>
    </div>

    {{-- ============================================================
         Main Layout: 2-column grid (8/4 on lg+)
    ============================================================ --}}
    @if ($duplicates->isNotEmpty())
        <div class="flex items-start gap-2.5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900">
            <span class="material-symbols-outlined text-[18px] shrink-0">content_copy</span>
            <div class="min-w-0">
                <p class="font-bold">
                    Possible duplicate: {{ $duplicates->count() }} other {{ \Illuminate\Support\Str::plural('order', $duplicates->count()) }}
                    from the same phone or address within {{ \App\Services\DuplicateOrderFinder::WINDOW_DAYS }} days
                </p>
                <div class="flex flex-wrap gap-1.5 mt-1.5">
                    @foreach ($duplicates as $d)
                        <a href="{{ route('admin.orders.show', $d->id) }}"
                           class="inline-flex items-center gap-1.5 px-2 py-1 rounded-lg bg-white border border-amber-200 hover:bg-amber-100 transition">
                            <span class="font-mono font-bold">#{{ $d->order_number ?? str_pad($d->id, 6, '0', STR_PAD_LEFT) }}</span>
                            <span class="text-[10px] text-amber-700">{{ $d->created_at->format('d M') }} · {{ $d->dup_reason }}</span>
                            <x-admin.status-pill :status="$d->status" />
                        </a>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">

        {{-- ══════════════ LEFT COLUMN ══════════════ --}}
        <div class="lg:col-span-8 space-y-5">

            {{-- ── A. Order Items & Financial Breakdown ─────────────────────── --}}
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
                <div class="px-5 py-3.5 border-b border-gray-100 flex items-center justify-between">
                    <h2 class="text-sm font-black text-gray-900 flex items-center gap-2">
                        <span class="material-symbols-outlined text-gray-500 text-[20px]">shopping_cart</span>
                        Items <span class="text-gray-400 font-bold">({{ $order->items->count() }})</span>
                    </h2>
                    @php $itemsEditing = $editingItems && $canEditItems; @endphp
                    <div class="flex items-center gap-2">
                        @if ($itemsEditing)
                            <button type="button" wire:click="cancelEditingItems"
                                class="px-3 py-1.5 text-xs font-bold text-gray-600 bg-gray-100 hover:bg-gray-200 rounded-lg transition">
                                Cancel
                            </button>
                            <button type="button" wire:click="updateOrderItems"
                                wire:loading.attr="disabled" wire:target="updateOrderItems"
                                class="px-3 py-1.5 text-xs font-bold text-white bg-gray-900 hover:bg-gray-800 disabled:opacity-60 rounded-lg shadow-sm transition">
                                <span wire:loading.remove wire:target="updateOrderItems">Save Items</span>
                                <span wire:loading wire:target="updateOrderItems">Saving…</span>
                            </button>
                        @else
                            @if ($canEditItems)
                                <button type="button" wire:click="startEditingItems"
                                    class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-bold text-primary-600 bg-primary-50 hover:bg-primary-100 rounded-lg transition">
                                    <span class="material-symbols-outlined text-[14px]">edit</span> Edit Qty / Price
                                </button>
                            @endif
                            <span class="text-xs font-bold text-gray-400 uppercase">{{ $order->payment_method ?: '—' }}</span>
                        @endif
                    </div>
                </div>

                @if ($itemsEditing)
                    @php
                        $previewSubtotal = collect($itemEdits)->sum(
                            fn ($e) => (int) ($e['quantity'] ?? 0) * (float) ($e['unit_price'] ?? 0)
                        );
                    @endphp
                    <div class="px-5 py-2.5 bg-amber-50 border-b border-amber-100 text-[11px] text-amber-800 flex flex-wrap items-center justify-between gap-2">
                        <span>
                            Lower the unit price to give a discount. Stock is adjusted automatically when quantity changes.
                        </span>
                        <span class="font-bold font-mono">New items subtotal: ৳{{ number_format($previewSubtotal, 2) }}</span>
                    </div>
                @endif

                <div class="divide-y divide-gray-100">
                    @foreach ($order->items as $item)
                        @php $thumb = $item->product?->primary_image_url; @endphp
                        <div class="p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 hover:bg-gray-50/40 transition-colors">
                            <div class="flex items-start sm:items-center gap-4 min-w-0">
                                <div class="w-14 h-14 rounded-xl bg-gray-50 border border-gray-100 overflow-hidden shrink-0 flex items-center justify-center relative">
                                    @if ($thumb)
                                        <img src="{{ $thumb }}" alt="" class="w-full h-full object-cover">
                                    @else
                                        <span class="material-symbols-outlined text-[24px] text-gray-300">inventory_2</span>
                                    @endif
                                    <span class="absolute bottom-0.5 right-0.5 bg-gray-900/80 text-[9px] text-white font-mono px-1 rounded">{{ $item->quantity }}x</span>
                                </div>
                                <div class="min-w-0 space-y-1">
                                    <h3 class="text-sm font-bold text-gray-900 leading-snug truncate">{{ $item->product_name }}</h3>
                                    <div class="flex flex-wrap items-center gap-2 text-xs text-gray-500">
                                        @if ($item->variant_name)
                                            <span class="text-[11px] font-bold text-primary-600 uppercase tracking-wide">{{ $item->variant_name }}</span>
                                            <span>·</span>
                                        @endif
                                        @unless ($itemsEditing)
                                            <span>Qty {{ $item->quantity }} × ৳{{ number_format($item->unit_price, 2) }}</span>
                                        @endunless
                                        @if ($item->product?->weight_grams)
                                            <span>·</span>
                                            <span>{{ number_format($item->product->weight_grams) }} g</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            @if ($itemsEditing)
                                @php
                                    $editQty   = (int) ($itemEdits[$item->id]['quantity'] ?? 0);
                                    $editPrice = (float) ($itemEdits[$item->id]['unit_price'] ?? 0);
                                @endphp
                                <div class="flex items-start gap-2 shrink-0" wire:key="edit-item-{{ $item->id }}">
                                    <div>
                                        <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">Qty</label>
                                        <input type="number" min="1" max="9999" step="1"
                                            wire:model.live.debounce.300ms="itemEdits.{{ $item->id }}.quantity"
                                            class="w-20 text-sm font-semibold rounded-lg border border-gray-200 px-2.5 py-2 focus:outline-none focus:ring-2 focus:ring-primary-500">
                                        @error('itemEdits.' . $item->id . '.quantity')
                                            <p class="text-red-500 text-[11px] mt-1 font-bold">{{ $message }}</p>
                                        @enderror
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">Unit price (৳)</label>
                                        <input type="number" min="0" step="0.01"
                                            wire:model.live.debounce.300ms="itemEdits.{{ $item->id }}.unit_price"
                                            class="w-28 text-sm font-semibold rounded-lg border border-gray-200 px-2.5 py-2 focus:outline-none focus:ring-2 focus:ring-primary-500">
                                        @error('itemEdits.' . $item->id . '.unit_price')
                                            <p class="text-red-500 text-[11px] mt-1 font-bold">{{ $message }}</p>
                                        @enderror
                                    </div>
                                    <div class="text-right pt-5">
                                        <span class="text-base font-black text-gray-900 font-mono">৳{{ number_format($editQty * $editPrice, 2) }}</span>
                                        @if (abs($editPrice - (float) $item->unit_price) > 0.004)
                                            <p class="text-[10px] text-gray-400 line-through font-mono">৳{{ number_format($editQty * (float) $item->unit_price, 2) }}</p>
                                        @endif
                                    </div>
                                </div>
                            @else
                                <span class="text-base font-black text-gray-900 font-mono shrink-0">৳{{ number_format($item->subtotal, 2) }}</span>
                            @endif
                        </div>
                    @endforeach
                </div>

                @php $discount = max(0, (float) $order->subtotal + (float) $order->shipping_cost - (float) $order->total); @endphp
                <div class="bg-gray-50 border-t border-gray-100 p-5 space-y-2 text-xs">
                    <div class="flex justify-between items-center text-gray-600">
                        <span>Subtotal</span>
                        <span class="font-mono font-bold text-gray-800">৳{{ number_format($order->subtotal, 2) }}</span>
                    </div>
                    <div class="flex justify-between items-center text-gray-600">
                        <span>Shipping @if ($order->shippingZone) <span class="text-gray-400">({{ $order->shippingZone->name }})</span> @endif</span>
                        <span class="font-mono font-bold text-gray-800">৳{{ number_format($order->shipping_cost, 2) }}</span>
                    </div>
                    @if ($discount > 0)
                        <div class="flex justify-between items-center text-green-600">
                            <span>Discount</span>
                            <span class="font-mono font-bold">−৳{{ number_format($discount, 2) }}</span>
                        </div>
                    @endif
                    <div class="pt-2.5 border-t border-gray-200 flex justify-between items-end">
                        <div>
                            <span class="text-xs font-bold uppercase tracking-wider text-gray-800">Total</span>
                            @if ($order->payment_method === 'cod')
                                <p class="text-[10px] text-amber-600 font-semibold">Collectable on delivery</p>
                            @endif
                        </div>
                        <span class="text-xl font-black font-mono text-primary-600">৳{{ number_format($order->total, 2) }}</span>
                    </div>
                </div>
            </div>

            {{-- ── B. Shipping & Courier Hub ─────────────────────────────────── --}}
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5 space-y-5">
                <div class="flex items-center justify-between pb-3 border-b border-gray-100">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-indigo-600 text-[22px]">local_shipping</span>
                        <div>
                            <h2 class="text-sm font-black text-gray-900">Courier Dispatch &amp; Tracking</h2>
                            <p class="text-xs text-gray-500">Book, track, and manage the shipment for this order</p>
                        </div>
                    </div>
                    @if ($order->isDirectDelivery())
                        <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-violet-100 text-violet-800 flex items-center gap-1">
                            <span class="w-1.5 h-1.5 rounded-full bg-violet-600"></span>
                            Direct Delivery
                        </span>
                    @elseif ($order->courier)
                        <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 flex items-center gap-1">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                            Booked
                        </span>
                    @else
                        <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800">
                            Unbooked
                        </span>
                    @endif
                </div>

                {{-- Delivery destination --}}
                @php
                    $courierAddress = collect([$order->shipping_address, $order->city, $order->postal_code])->filter()->implode(', ');
                @endphp
                <div class="bg-gray-50 border border-gray-100 rounded-xl px-4 py-3.5">
                    <div class="flex items-center justify-between mb-2">
                        <h4 class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Delivery Destination</h4>
                        <button type="button" wire:click="startEditingCustomer"
                            x-on:click="document.getElementById('customer-card').scrollIntoView({ behavior: 'smooth', block: 'center' })"
                            class="text-[11px] font-bold text-primary-600 hover:text-primary-700 transition flex items-center gap-1">
                            <span class="material-symbols-outlined text-[14px]">edit_location_alt</span> Edit
                        </button>
                    </div>
                    <p class="text-sm font-bold text-gray-900">{{ $order->customer_name }}</p>
                    <p class="text-sm font-mono text-gray-700 mt-0.5">{{ $order->customer_phone ?: '—' }}</p>
                    <p class="text-sm text-gray-600 mt-1.5 leading-snug break-words">{{ $courierAddress ?: 'No address on this order.' }}</p>

                    <div class="flex items-center justify-between border-t border-gray-200 mt-3 pt-2.5">
                        <span class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">
                            {{ $order->payment_method === 'cod' ? 'Collect (COD)' : 'Prepaid' }}
                        </span>
                        <span class="text-sm font-black {{ $order->payment_method === 'cod' ? 'text-gray-900' : 'text-gray-400' }}">
                            ৳{{ number_format($order->payment_method === 'cod' ? $order->total : 0, 2) }}
                        </span>
                    </div>
                </div>

                {{-- Phone check: couriers only accept an 11-digit mobile number --}}
                @if (! $order->courier && ! $order->isDirectDelivery())
                    @php
                        $cleanPhone = \App\Support\BdPhone::normalize($order->customer_phone);
                    @endphp

                    @if ($cleanPhone === null)
                        <div class="flex items-start justify-between gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs text-red-800">
                            <div class="flex items-start gap-2 min-w-0">
                                <span class="material-symbols-outlined text-[18px] shrink-0">error</span>
                                <p class="min-w-0">
                                    <span class="font-bold">Invalid phone number:</span>
                                    <span class="font-mono">{{ $order->customer_phone ?: 'empty' }}</span>.
                                    Couriers reject it. Use an 11-digit mobile number like <span class="font-mono">01712345678</span>.
                                </p>
                            </div>
                            <button type="button" wire:click="startEditingCustomer"
                                x-on:click="document.getElementById('customer-card').scrollIntoView({ behavior: 'smooth', block: 'center' })"
                                class="shrink-0 px-3 py-1.5 bg-white border border-red-300 text-red-700 hover:bg-red-100 font-bold rounded-lg transition">
                                Fix phone
                            </button>
                        </div>
                    @elseif ($cleanPhone !== $order->customer_phone)
                        <div class="flex items-start gap-2 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-800">
                            <span class="material-symbols-outlined text-[18px] shrink-0">info</span>
                            <p>
                                Phone format will be corrected automatically before booking:
                                <span class="font-mono">{{ $order->customer_phone }}</span> →
                                <span class="font-mono font-bold">{{ $cleanPhone }}</span>
                            </p>
                        </div>
                    @endif
                @endif

                {{-- Posted courier settlement (source of truth for charges, payout and profit) --}}
                @if ($settlement)
                    @php
                        $sl = $settlement['line'];
                        $ss = $settlement['settlement'];
                    @endphp
                    <div class="bg-emerald-50/50 border border-emerald-200 rounded-xl px-4 py-3.5">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-2.5">
                            <h4 class="text-[11px] font-bold text-emerald-700 uppercase tracking-wider">Courier Settlement</h4>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">
                                @if ($ss)
                                    @can('finance_settlements.view')
                                        <a href="{{ route('admin.finance.settlements', ['open' => $ss->id]) }}" class="hover:underline" title="Open this settlement">{{ $ss->number }} ↗</a>
                                    @else
                                        {{ $ss->number }}
                                    @endcan
                                @endif
                                · {{ config('finance.settlement_outcomes.' . $sl->outcome, ucfirst($sl->outcome)) }}
                            </span>
                        </div>

                        <div class="space-y-1.5 text-xs">
                            <div class="flex justify-between text-gray-600">
                                <span>Collected from customer</span>
                                <span class="font-mono font-bold text-gray-800">৳{{ number_format($settlement['collected'], 2) }}</span>
                            </div>
                            <div class="flex justify-between text-gray-600">
                                <span>Delivery fee</span>
                                <span class="font-mono font-bold text-gray-800">−৳{{ number_format($settlement['delivery'], 2) }}</span>
                            </div>
                            <div class="flex justify-between text-gray-600">
                                <span>COD fee</span>
                                <span class="font-mono font-bold text-gray-800">−৳{{ number_format($settlement['cod'], 2) }}</span>
                            </div>
                            <div class="flex justify-between text-gray-600">
                                <span>Return fee</span>
                                <span class="font-mono font-bold text-gray-800">−৳{{ number_format($settlement['return'], 2) }}</span>
                            </div>
                            <div class="flex justify-between pt-1.5 border-t border-emerald-200 text-gray-700">
                                <span class="font-bold">Net payout</span>
                                <span class="font-mono font-black text-gray-900">৳{{ number_format($settlement['net'], 2) }}</span>
                            </div>

                            @foreach ($settlement['costs'] as $c)
                                <div class="flex justify-between text-gray-500">
                                    <span class="truncate pr-2">Cost: {{ $c['qty'] }} × {{ $c['name'] }}</span>
                                    <span class="font-mono">−৳{{ number_format($c['cost'], 2) }}</span>
                                </div>
                            @endforeach

                            <div class="flex justify-between text-gray-600">
                                <span>Product cost (total)</span>
                                <span class="font-mono font-bold text-gray-800">−৳{{ number_format($settlement['cogs'], 2) }}</span>
                            </div>
                            <div class="flex justify-between pt-1.5 border-t border-emerald-200">
                                <span class="font-bold text-gray-800">Profit on this order</span>
                                <span class="font-mono font-black {{ $settlement['profit'] < 0 ? 'text-red-600' : 'text-emerald-700' }}">৳{{ number_format($settlement['profit'], 2) }}</span>
                            </div>

                            @if ($settlement['others']->isNotEmpty())
                                <div class="pt-2 mt-1 border-t border-emerald-200">
                                    <p class="text-[10px] font-bold text-emerald-700 uppercase tracking-wider mb-1">
                                        Other orders in this payout ({{ $settlement['others_total'] }})
                                    </p>
                                    <div class="flex flex-wrap gap-1">
                                        @foreach ($settlement['others'] as $o)
                                            <a href="{{ route('admin.orders.show', $o->order_id) }}"
                                               class="px-1.5 py-0.5 rounded bg-white border border-emerald-200 text-[10px] font-mono font-bold text-emerald-800 hover:bg-emerald-100">#{{ $o->order_number }}</a>
                                        @endforeach
                                        @if ($settlement['others_total'] > $settlement['others']->count())
                                            <span class="px-1.5 py-0.5 text-[10px] font-semibold text-emerald-700">+{{ $settlement['others_total'] - $settlement['others']->count() }} more</span>
                                        @endif
                                    </div>
                                </div>
                            @endif

                            <div class="flex justify-between text-gray-500 pt-1">
                                <span>Paid on</span>
                                <span>{{ $ss?->settlement_date?->format('d M Y') }}</span>
                            </div>
                            @if ($ss?->statement_ref)
                                <div class="flex justify-between text-gray-500">
                                    <span>Payout ref.</span>
                                    <span class="font-mono">{{ $ss->statement_ref }}</span>
                                </div>
                            @endif
                        </div>
                    </div>
                @endif

                @if ($order->isDirectDelivery())
                    {{-- Direct delivery (no courier) --}}
                    <div class="bg-gradient-to-r from-violet-50/70 via-gray-50 to-transparent rounded-xl p-4 border border-violet-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="flex items-center gap-3.5 min-w-0">
                            <div class="w-11 h-11 rounded-xl bg-white border border-violet-200 flex items-center justify-center text-violet-600 shadow-sm shrink-0">
                                <span class="material-symbols-outlined text-[24px]">two_wheeler</span>
                            </div>
                            <div class="min-w-0">
                                <p class="text-xs font-black uppercase tracking-wider text-violet-900">Direct Delivery</p>
                                <p class="text-xs text-gray-600 mt-1 leading-snug">
                                    Delivered by your own team — no courier booked.
                                    @if ($order->payment_method === 'cod')
                                        Collect <span class="font-bold text-gray-900">৳{{ number_format($order->total, 2) }}</span> on delivery.
                                    @endif
                                </p>
                            </div>
                        </div>

                        @if ($order->status === 'processing')
                            <button type="button" wire:click="revertDirectDelivery"
                                wire:confirm="Undo direct delivery and send this order back to Pending?"
                                class="shrink-0 px-3 py-1.5 bg-white border border-gray-200 hover:bg-gray-50 text-violet-700 text-xs font-bold rounded-lg shadow-sm transition-colors">
                                Undo
                            </button>
                        @endif
                    </div>
                    <p class="text-[11px] text-gray-500">
                        Use the status dropdown at the top to move this order to <strong>Shipped</strong> and then <strong>Delivered</strong>.
                    </p>
                @elseif ($order->courier)
                    {{-- Already booked --}}
                    <div class="bg-gradient-to-r from-indigo-50/70 via-gray-50 to-transparent rounded-xl p-4 border border-indigo-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="flex items-center gap-3.5 min-w-0">
                            <div class="w-11 h-11 rounded-xl bg-white border border-indigo-200 flex items-center justify-center text-indigo-600 shadow-sm shrink-0">
                                <span class="material-symbols-outlined text-[24px]">airport_shuttle</span>
                            </div>
                            <div class="min-w-0">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="text-xs font-black uppercase tracking-wider text-indigo-900">{{ ucfirst($order->courier) }}</span>
                                    <span class="text-[11px] font-mono font-semibold px-2 py-0.5 rounded bg-white text-gray-700 border border-gray-200">
                                        {{ $order->consignment_id }}
                                    </span>
                                </div>
                                @php $latestTrack = $order->trackingEvents->last(); @endphp
                                @if ($order->courier_status)
                                    <div class="mt-1.5">
                                        <x-admin.courier-status :status="$order->courier_status" />
                                    </div>
                                @endif
                                @if ($latestTrack)
                                    <p class="text-xs text-gray-700 mt-1 leading-snug break-words">
                                        <span class="font-bold text-emerald-700">{{ $latestTrack->message }}</span>
                                        <span class="text-gray-400">· {{ $latestTrack->event_at?->diffForHumans() }}</span>
                                    </p>
                                @endif
                            </div>
                        </div>

                        <button wire:click="syncCourierStatus"
                            class="shrink-0 px-3 py-1.5 bg-white border border-gray-200 hover:bg-gray-50 text-indigo-600 text-xs font-bold rounded-lg shadow-sm transition-colors flex items-center gap-1.5">
                            <span wire:loading.remove wire:target="syncCourierStatus" class="material-symbols-outlined text-[16px]">sync</span>
                            <span wire:loading wire:target="syncCourierStatus" class="material-symbols-outlined text-[16px] animate-spin">progress_activity</span>
                            <span wire:loading.remove wire:target="syncCourierStatus">Sync Status</span>
                            <span wire:loading wire:target="syncCourierStatus">Syncing…</span>
                        </button>
                    </div>

                    {{-- Courier charges & payout (hidden once a posted settlement covers this order) --}}
                    @unless ($settlement)
                    @php
                        $cFee       = $order->courier_delivery_fee;
                        $cCod       = $order->courier_cod_fee;
                        $cCollected = $order->courier_collected_amount;
                        $cPayout    = $order->courier_payout_status;
                        $cNet       = ($cCollected !== null)
                            ? (float) $cCollected - (float) ($cFee ?? 0) - (float) ($cCod ?? 0)
                            : null;
                    @endphp
                    <div class="bg-gray-50 border border-gray-100 rounded-xl px-4 py-3.5">
                        <div class="flex items-center justify-between mb-2.5">
                            <h4 class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Courier Charges &amp; Payout</h4>
                            @if ($cPayout === 'paid')
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">Paid to you</span>
                            @elseif ($cPayout === 'unpaid')
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">Awaiting payout</span>
                            @else
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-gray-200 text-gray-600">In progress</span>
                            @endif
                        </div>

                        <div class="space-y-1.5 text-xs">
                            <div class="flex justify-between text-gray-600">
                                <span>Delivery fee</span>
                                <span class="font-mono font-bold text-gray-800">{{ $cFee !== null ? '৳' . number_format((float) $cFee, 2) : '—' }}</span>
                            </div>
                            <div class="flex justify-between text-gray-600">
                                <span>COD fee</span>
                                <span class="font-mono font-bold text-gray-800">{{ $cCod !== null ? '৳' . number_format((float) $cCod, 2) : '—' }}</span>
                            </div>
                            <div class="flex justify-between text-gray-600">
                                <span>Collected from customer</span>
                                <span class="font-mono font-bold text-gray-800">{{ $cCollected !== null ? '৳' . number_format((float) $cCollected, 2) : '—' }}</span>
                            </div>
                            @if ($cNet !== null)
                                <div class="flex justify-between pt-1.5 border-t border-gray-200 text-gray-700">
                                    <span class="font-bold">Estimated payout</span>
                                    <span class="font-mono font-black text-gray-900">৳{{ number_format($cNet, 2) }}</span>
                                </div>
                            @endif
                            @if ($order->courier_invoice_id)
                                <div class="flex justify-between text-gray-500">
                                    <span>Payout ref.</span>
                                    <span class="font-mono">{{ $order->courier_invoice_id }}</span>
                                </div>
                            @endif
                            @if ($order->courier_paid_at)
                                <div class="flex justify-between text-gray-500">
                                    <span>Paid on</span>
                                    <span>{{ $order->courier_paid_at->format('d M Y, h:i A') }}</span>
                                </div>
                            @endif
                        </div>

                        @if ($order->courier === 'steadfast')
                            <p class="text-[10px] text-gray-400 mt-2">
                                Steadfast reports charges per payout, not per parcel, so fees appear after you import the payout in Finance → Settlements.
                            </p>
                        @endif
                    </div>
                    @endunless

                    {{-- Cancel parcel (Carrybee only) --}}
                    @if ($order->courier === 'carrybee' && $canCancelCarrybee)
                        <div class="bg-gray-50 border border-gray-100 rounded-xl px-4 py-3.5 space-y-3" x-data="{ open: false, reason: '' }">
                            <h4 class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Cancel Parcel</h4>
                            <p class="text-xs text-gray-500">
                                Cancels this parcel on Carrybee and moves the order back to Pending, so you can rebook or deliver directly.
                            </p>

                            <button type="button" x-on:click="open = true" x-show="! open"
                                class="w-full py-2 bg-white border border-rose-200 text-rose-700 hover:bg-rose-50 text-xs font-bold rounded-lg transition">
                                Cancel Carrybee Parcel
                            </button>

                            <div x-show="open" x-cloak class="space-y-2">
                                <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider">Reason (optional)</label>
                                <textarea x-model="reason" rows="2" maxlength="200" placeholder="e.g. Customer asked to cancel"
                                    class="w-full text-xs rounded-lg border border-gray-200 px-3 py-2 bg-white resize-none focus:outline-none focus:ring-2 focus:ring-rose-500"></textarea>
                                <div class="flex gap-2">
                                    <button type="button" x-on:click="open = false; reason = ''"
                                        class="px-3 py-2 text-xs font-bold text-gray-600 bg-gray-100 hover:bg-gray-200 rounded-lg transition">Back</button>
                                    <button type="button"
                                        wire:loading.attr="disabled" wire:target="cancelCarrybeeParcel"
                                        x-on:click="if (confirm('Cancel this parcel on Carrybee?')) { $wire.cancelCarrybeeParcel(reason); open = false; reason = ''; }"
                                        class="flex-1 py-2 bg-rose-600 hover:bg-rose-700 disabled:opacity-60 text-white text-xs font-bold rounded-lg transition">
                                        <span wire:loading.remove wire:target="cancelCarrybeeParcel">Confirm Cancel</span>
                                        <span wire:loading wire:target="cancelCarrybeeParcel">Cancelling…</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    @endif

                    {{-- Return request (Steadfast only) --}}
                    @if ($order->courier === 'steadfast' && $order->consignment_id)
                        @php
                            $rrStatus = strtolower((string) ($returnRequest['status'] ?? ''));
                            $rrBadge  = match ($rrStatus) {
                                'pending'                => 'bg-amber-100 text-amber-800',
                                'approved', 'processing' => 'bg-blue-100 text-blue-800',
                                'completed'              => 'bg-emerald-100 text-emerald-800',
                                default                  => 'bg-gray-200 text-gray-600',
                            };
                        @endphp
                        <div class="bg-gray-50 border border-gray-100 rounded-xl px-4 py-3.5 space-y-3" x-data="{ open: false, reason: '' }">
                            <div class="flex items-center justify-between">
                                <h4 class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Return Request</h4>
                                <div class="flex items-center gap-2">
                                    @if ($returnRequest)
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold capitalize {{ $rrBadge }}">{{ $rrStatus ?: 'unknown' }}</span>
                                    @endif
                                    <button type="button" wire:click="syncReturnRequest"
                                        wire:loading.attr="disabled" wire:target="syncReturnRequest"
                                        title="Refresh from Steadfast"
                                        class="text-gray-400 hover:text-indigo-600 transition disabled:opacity-60">
                                        <span wire:loading.remove wire:target="syncReturnRequest" class="material-symbols-outlined text-[16px]">sync</span>
                                        <span wire:loading wire:target="syncReturnRequest" class="material-symbols-outlined text-[16px] animate-spin">progress_activity</span>
                                    </button>
                                </div>
                            </div>

                            @if ($returnRequest)
                                <div class="space-y-1.5 text-xs">
                                    <div class="flex justify-between text-gray-600">
                                        <span>Request ID</span>
                                        <span class="font-mono font-bold text-gray-800">#{{ $returnRequest['id'] ?? '—' }}</span>
                                    </div>
                                    @if (! empty($returnRequest['created_at']))
                                        <div class="flex justify-between text-gray-600">
                                            <span>Requested</span>
                                            <span class="font-semibold text-gray-800">{{ \Illuminate\Support\Carbon::parse($returnRequest['created_at'])->format('d M Y, h:i A') }}</span>
                                        </div>
                                    @endif
                                    @if (! empty($returnRequest['reason']))
                                        <p class="text-gray-600 pt-1.5 border-t border-gray-200 break-words">
                                            <span class="font-bold text-gray-700">Reason:</span> {{ $returnRequest['reason'] }}
                                        </p>
                                    @endif
                                </div>
                            @elseif ($canRequestReturn)
                                <p class="text-xs text-gray-500">Ask Steadfast to bring this parcel back to you before it is delivered.</p>

                                <button type="button" x-on:click="open = ! open" x-show="! open"
                                    class="w-full py-2 bg-white border border-rose-200 text-rose-700 hover:bg-rose-50 text-xs font-bold rounded-lg transition">
                                    Request Return
                                </button>

                                <div x-show="open" x-cloak class="space-y-2">
                                    <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider">Reason (optional)</label>
                                    <textarea x-model="reason" rows="2" maxlength="500" placeholder="e.g. Customer changed their mind"
                                        class="w-full text-xs rounded-lg border border-gray-200 px-3 py-2 bg-white resize-none focus:outline-none focus:ring-2 focus:ring-rose-500"></textarea>
                                    <div class="flex gap-2">
                                        <button type="button" x-on:click="open = false; reason = ''"
                                            class="px-3 py-2 text-xs font-bold text-gray-600 bg-gray-100 hover:bg-gray-200 rounded-lg transition">Cancel</button>
                                        <button type="button"
                                            wire:loading.attr="disabled" wire:target="requestReturn"
                                            x-on:click="if (confirm('Ask Steadfast to bring this parcel back to you?')) { $wire.requestReturn(reason); open = false; reason = ''; }"
                                            class="flex-1 py-2 bg-rose-600 hover:bg-rose-700 disabled:opacity-60 text-white text-xs font-bold rounded-lg transition">
                                            <span wire:loading.remove wire:target="requestReturn">Send Return Request</span>
                                            <span wire:loading wire:target="requestReturn">Sending…</span>
                                        </button>
                                    </div>
                                </div>
                            @else
                                <p class="text-xs text-gray-400">No return request. One can only be made while the parcel is Processing, Shipped or Out for delivery.</p>
                            @endif
                        </div>
                    @endif
                @else
                    {{-- Courier selector --}}
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-gray-500 mb-2">Select Logistics Partner</p>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                            @foreach ([
                                ['steadfast', 'steadfast.png', 'Steadfast'],
                                ['redx',      'redx.png',      'RedX'],
                                ['pathao',    'pathao.png',    'Pathao'],
                                ['carrybee',  'carrybee.png',  'Carrybee'],
                            ] as [$val, $logo, $label])
                                <label class="cursor-pointer" title="{{ $label }}">
                                    <input type="radio" wire:model.live="selectedCourier" value="{{ $val }}" class="sr-only">
                                    <div class="flex items-center justify-center border-2 rounded-xl py-4 px-2 transition relative
                                        {{ $selectedCourier === $val ? 'border-indigo-500 bg-indigo-50' : 'border-gray-100 hover:border-indigo-200' }}">
                                        @if ($selectedCourier === $val)
                                            <span class="absolute top-1.5 right-1.5 w-4 h-4 rounded-full bg-indigo-600 text-white flex items-center justify-center text-[10px]">✓</span>
                                        @endif
                                        <img src="{{ asset($logo) }}" alt="{{ $label }}" class="h-8 max-w-full object-contain">
                                    </div>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    @if ($selectedCourier === 'pathao')
                        @include('livewire.admin.partials.pathao-booking', ['order' => $order])
                    @endif

                    {{-- Steadfast --}}
                    @if ($selectedCourier === 'steadfast')
                        <div class="space-y-3 bg-gray-50 border border-gray-100 rounded-xl p-3.5">
                            <p class="text-[11px] font-bold text-gray-500 uppercase tracking-wider">Delivery Location</p>

                            @if ($steadfastUsingFallback)
                                <p class="text-[11px] text-amber-600 bg-amber-50 border border-amber-100 rounded-lg px-3 py-2">
                                    ⚠️ Couldn't reach Steadfast's live district/thana list — showing local reference
                                    data instead, which may not exactly match Steadfast's coverage. Check your
                                    Steadfast API credentials in Settings if this persists.
                                </p>
                            @else
                                <p class="text-[11px] text-gray-400">
                                    District/thana list is pulled live from Steadfast so it matches their actual coverage.
                                </p>
                            @endif

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                <div>
                                    <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">District</label>
                                    <x-admin.searchable-select
                                        model="steadfastDistrictName"
                                        :options="$this->steadfastDistricts"
                                        placeholder="Select or search district…" />
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">Thana</label>
                                    <x-admin.searchable-select
                                        model="steadfastThanaName"
                                        :options="$this->steadfastThanas"
                                        :disabled="! $steadfastDistrictName"
                                        placeholder="Select or search thana…" />
                                </div>
                            </div>
                        </div>
                    @endif

                    {{-- Carrybee --}}
                    @if ($selectedCourier === 'carrybee')
                        @php $cbStores = $this->carrybeeStoreOptions; @endphp

                        <div class="space-y-1.5 bg-indigo-50/50 border border-indigo-100 rounded-xl p-3.5">
                            <label class="block text-[11px] font-bold text-indigo-600 uppercase tracking-wider">Pickup Store</label>

                            @if (empty($cbStores))
                                <p class="text-[11px] text-amber-600 bg-amber-50 border border-amber-100 rounded-lg px-3 py-2">
                                    ⚠️ No Carrybee store configured.
                                    <a href="{{ route('admin.settings') }}" class="underline font-bold">Add one in Settings → Courier</a>.
                                </p>
                            @else
                                <select wire:model="carrybeeStoreId"
                                    class="w-full text-xs font-semibold rounded-lg border border-gray-200 px-2 py-2.5 focus:outline-none focus:ring-2 focus:ring-indigo-500 bg-white">
                                    @foreach ($cbStores as $store)
                                        <option value="{{ $store['store_id'] }}">{{ $store['name'] }}{{ $store['is_default'] ? ' (default)' : '' }}</option>
                                    @endforeach
                                </select>
                            @endif
                        </div>

                        <div class="space-y-3 bg-gray-50 border border-gray-100 rounded-xl p-3.5">
                            <p class="text-[11px] font-bold text-gray-500 uppercase tracking-wider">Delivery Location</p>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                <div>
                                    <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">City</label>
                                    <x-admin.searchable-select
                                        model="carrybeeCityName"
                                        :options="collect($carrybeeCities)->pluck('name')->all()"
                                        placeholder="Select or search city…" />
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">Zone</label>
                                    <x-admin.searchable-select
                                        model="carrybeeZoneName"
                                        :options="collect($carrybeeZones)->pluck('name')->all()"
                                        :disabled="empty($carrybeeZones)"
                                        placeholder="Select or search zone…" />
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">Area</label>
                                    <x-admin.searchable-select
                                        model="carrybeeAreaName"
                                        :options="collect($carrybeeAreas)->pluck('name')->all()"
                                        :disabled="empty($carrybeeAreas)"
                                        placeholder="Optional — select or search…" />
                                </div>
                            </div>

                            @if (empty($carrybeeCities))
                                <p class="text-[11px] text-amber-600 bg-amber-50 border border-amber-100 rounded-lg px-3 py-2">
                                    ⚠️ Couldn't load cities. Check your Carrybee credentials in Settings → Courier.
                                </p>
                            @endif

                            <div>
                                <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1.5">Delivery Type</label>
                                <div class="flex gap-2">
                                    <label class="flex-1 cursor-pointer">
                                        <input type="radio" wire:model="carrybeeDeliveryType" value="1" class="sr-only">
                                        <div class="text-center text-xs font-bold rounded-lg py-2 border-2 transition
                                            {{ $carrybeeDeliveryType == 1 ? 'border-indigo-500 bg-indigo-50 text-indigo-700' : 'border-gray-200 text-gray-500' }}">
                                            Normal
                                        </div>
                                    </label>
                                    <label class="flex-1 cursor-pointer">
                                        <input type="radio" wire:model="carrybeeDeliveryType" value="2" class="sr-only">
                                        <div class="text-center text-xs font-bold rounded-lg py-2 border-2 transition
                                            {{ $carrybeeDeliveryType == 2 ? 'border-indigo-500 bg-indigo-50 text-indigo-700' : 'border-gray-200 text-gray-500' }}">
                                            Express
                                        </div>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="bg-gray-50 border border-gray-100 rounded-xl p-3.5">
                            <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">Parcel Weight (grams)</label>
                            <div class="flex items-center gap-2">
                                <input type="number" min="1" max="25000" step="1"
                                    wire:model.live.debounce.400ms="courierWeightGrams"
                                    class="flex-1 min-w-0 text-sm font-semibold rounded-lg border border-gray-200 px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-indigo-500 bg-white">
                                <span class="text-xs font-bold text-gray-500 shrink-0">
                                    = {{ number_format(((int) $courierWeightGrams) / 1000, 3) }} kg
                                </span>
                            </div>
                            <p class="text-[11px] text-gray-400 mt-1.5">Auto-calculated from product weight × quantity. Adjust it if the parcel differs.</p>
                            @if ($order->items->contains(fn ($i) => empty($i->product?->weight_grams)))
                                <p class="text-[11px] text-amber-600 bg-amber-50 border border-amber-100 rounded-lg px-3 py-2 mt-2">
                                    ⚠️ Some items have no weight set on the product, so this may be a default. Please check it.
                                </p>
                            @endif
                            @error('courierWeightGrams') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
                        </div>
                    @endif

                    @include('livewire.admin.partials.courier-note-box', ['order' => $order])

                    <button wire:click="bookShipment"
                        wire:loading.attr="disabled" wire:target="bookShipment"
                        class="w-full py-3 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold rounded-xl transition shadow-sm disabled:opacity-50 flex items-center justify-center gap-2">
                        <span wire:loading.remove wire:target="bookShipment">Book with {{ ucfirst($selectedCourier) }}</span>
                        <span wire:loading wire:target="bookShipment" class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-[16px] animate-spin">progress_activity</span> Booking…
                        </span>
                    </button>

                    {{-- Direct delivery alternative --}}
                    <div class="flex items-center gap-3">
                        <span class="flex-1 border-t border-gray-200"></span>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400">or</span>
                        <span class="flex-1 border-t border-gray-200"></span>
                    </div>

                    <div x-data="{ open: false }" class="space-y-2">
                        <button type="button" x-on:click="open = ! open"
                            class="w-full py-3 bg-violet-50 hover:bg-violet-100 text-violet-700 border border-violet-200 text-sm font-bold rounded-xl transition flex items-center justify-center gap-2">
                            <span class="material-symbols-outlined text-[18px]">two_wheeler</span>
                            Deliver Directly (No Courier)
                        </button>

                        <div x-show="open" x-cloak class="space-y-2 bg-violet-50/50 border border-violet-100 rounded-xl p-3.5">
                            <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider">Delivery note (optional)</label>
                            <input type="text" x-ref="directNote" maxlength="200" placeholder="e.g. Delivered by Rahim (own rider)"
                                class="w-full text-xs rounded-lg border border-gray-200 px-3 py-2 bg-white focus:outline-none focus:ring-2 focus:ring-violet-500">
                            <button type="button"
                                wire:loading.attr="disabled" wire:target="markDirectDelivery"
                                x-on:click="$wire.markDirectDelivery($refs.directNote.value); open = false"
                                class="w-full py-2 bg-violet-600 hover:bg-violet-700 disabled:opacity-60 text-white text-xs font-bold rounded-lg transition">
                                <span wire:loading.remove wire:target="markDirectDelivery">Confirm Direct Delivery</span>
                                <span wire:loading wire:target="markDirectDelivery">Saving…</span>
                            </button>
                        </div>
                    </div>

                    {{-- Link a parcel booked directly on the Steadfast website --}}
                    @can('orders.edit')
                        <div x-data="{ open: false }" class="space-y-2">
                            <button type="button" x-on:click="open = ! open"
                                class="w-full py-2.5 bg-white hover:bg-gray-50 text-indigo-700 border border-indigo-200 text-xs font-bold rounded-xl transition flex items-center justify-center gap-2">
                                <span class="material-symbols-outlined text-[16px]">link</span>
                                Link Steadfast parcel (booked on their website)
                            </button>

                            <div x-show="open" x-cloak class="space-y-2 bg-indigo-50/50 border border-indigo-100 rounded-xl p-3.5">
                                <p class="text-[11px] text-gray-500">
                                    Use this when the parcel was entered directly in Steadfast. It only saves the IDs on this order; nothing is sent to Steadfast.
                                </p>
                                <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider">Consignment ID</label>
                                <input type="text" x-ref="linkConsignment" inputmode="numeric" maxlength="20" placeholder="e.g. 313500723"
                                    class="w-full text-xs font-mono rounded-lg border border-gray-200 px-3 py-2 bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider">Tracking code (optional)</label>
                                <input type="text" x-ref="linkTracking" maxlength="100" placeholder="e.g. SFR261027ST44AE70DBD"
                                    class="w-full text-xs font-mono rounded-lg border border-gray-200 px-3 py-2 bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                <button type="button"
                                    wire:loading.attr="disabled" wire:target="linkSteadfastParcel"
                                    x-on:click="$wire.linkSteadfastParcel($refs.linkConsignment.value, $refs.linkTracking.value); open = false"
                                    class="w-full py-2 bg-indigo-600 hover:bg-indigo-700 disabled:opacity-60 text-white text-xs font-bold rounded-lg transition">
                                    <span wire:loading.remove wire:target="linkSteadfastParcel">Link Parcel</span>
                                    <span wire:loading wire:target="linkSteadfastParcel">Linking…</span>
                                </button>
                            </div>
                        </div>
                    @endcan                @endif
            </div>

            {{-- ── C. Shipment Tracking ──────────────────────────────────────── --}}
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5 space-y-3">
                <h2 class="text-sm font-black text-gray-900 flex items-center gap-2">
                    <span class="material-symbols-outlined text-gray-500 text-[20px]">pin_drop</span>
                    Shipment Tracking
                </h2>

                @if ($order->tracking_number)
                    <div class="flex items-center gap-3 bg-blue-50 border border-blue-100 rounded-xl px-4 py-3">
                        <div class="flex-1 min-w-0">
                            <p class="text-xs font-bold text-blue-800 uppercase tracking-wide">Active Tracking</p>
                            <p class="text-sm font-mono font-bold text-blue-900 mt-0.5 truncate">{{ $order->tracking_number }}</p>
                        </div>
                        @if ($order->tracking_url)
                            <a href="{{ $order->tracking_url }}" target="_blank" class="shrink-0 text-xs font-bold text-blue-600 underline flex items-center gap-1">
                                Track <span class="material-symbols-outlined text-[13px]">open_in_new</span>
                            </a>
                        @endif
                    </div>
                @endif

                <input type="text" wire:model="edit_tracking_number" placeholder="Tracking number"
                    class="w-full rounded-xl border border-gray-200 px-4 py-2.5 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-primary-500">
                @error('edit_tracking_number') <p class="text-red-500 text-xs">{{ $message }}</p> @enderror

                <input type="url" wire:model="edit_tracking_url" placeholder="Tracking URL (optional)"
                    class="w-full rounded-xl border border-gray-200 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500">
                @error('edit_tracking_url') <p class="text-red-500 text-xs">{{ $message }}</p> @enderror

                <button wire:click="updateTracking"
                    class="w-full py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition shadow-sm">
                    Save Tracking
                </button>
                <p class="text-xs text-gray-400">Saving a tracking number marks this order <strong>Shipped</strong> automatically.</p>
            </div>

            {{-- ── C.2 Courier Tracking Timeline (from webhook tracking messages) ── --}}
            @if ($order->trackingEvents->isNotEmpty())
                <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5 space-y-4">
                    <h2 class="text-sm font-black text-gray-900 flex items-center gap-2">
                        <span class="material-symbols-outlined text-indigo-600 text-[20px]">route</span>
                        Courier Tracking
                        <span class="text-gray-400 font-bold">({{ $order->trackingEvents->count() }})</span>
                    </h2>
                    <div class="space-y-3 max-h-96 overflow-y-auto pr-1">
                        @foreach ($order->trackingEvents->sortByDesc('event_at') as $event)
                            @php
                                $isRider = str_starts_with(strtolower($event->message), 'rider note');
                                $dot = match ($event->derived_status) {
                                    'returned', 'returning' => 'bg-orange-500',
                                    'assigned_for_delivery' => 'bg-purple-500',
                                    'shipped'               => 'bg-blue-500',
                                    default                 => $isRider ? 'bg-amber-400' : 'bg-gray-300',
                                };
                            @endphp
                            <div wire:key="track-{{ $event->id }}" class="flex items-start gap-3 text-sm">
                                <span class="w-2.5 h-2.5 rounded-full {{ $dot }} mt-1.5 shrink-0"></span>
                                <div class="min-w-0">
                                    <p class="text-gray-800 leading-snug break-words {{ $isRider ? 'italic' : '' }}">{{ $event->message }}</p>
                                    <p class="text-[11px] text-gray-400 mt-0.5">
                                        {{ $event->event_at?->format('d M Y, h:i A') }}
                                        @if ($event->derived_status)
                                            · <span class="font-semibold">{{ \App\Models\Order::STATUS_META[$event->derived_status]['label'] ?? $event->derived_status }}</span>
                                        @endif
                                    </p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- ── D. Status History (visual timeline) ──────────────────────── --}}
            @if ($order->statusHistory->isNotEmpty())
                <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5 space-y-4">
                    <h2 class="text-sm font-black text-gray-900 flex items-center gap-2">
                        <span class="material-symbols-outlined text-gray-500 text-[20px]">timeline</span>
                        Order Journey
                    </h2>
                    <div class="space-y-4">
                        @foreach ($order->statusHistory->sortByDesc('created_at') as $entry)
                            <div class="flex items-start gap-3 text-sm">
                                <div class="w-7 h-7 rounded-full bg-primary-100 text-primary-700 flex items-center justify-center shrink-0 mt-0.5">
                                    <span class="material-symbols-outlined text-[16px]">check</span>
                                </div>
                                <div class="min-w-0">
                                    <span class="font-bold text-gray-800 capitalize">{{ $entry->status }}</span>
                                    @if ($entry->note)
                                        <span class="text-gray-400 text-xs ml-1">— {{ $entry->note }}</span>
                                    @endif
                                    <p class="text-xs text-gray-400 mt-0.5">{{ $entry->created_at->format('d M Y, h:i A') }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

        </div>

        {{-- ══════════════ RIGHT COLUMN ══════════════ --}}
        <div class="lg:col-span-4 space-y-5">

            {{-- ── A. Customer Profile ───────────────────────────────────────── --}}
            @include('livewire.admin.partials.address-suggestion', ['order' => $order])

            <div id="customer-card" class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5 space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-black text-gray-900 flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-gray-500 text-[18px]">person</span>
                        Customer
                    </h2>
                    @if (! $editingCustomer)
                        <button type="button" wire:click="startEditingCustomer" class="text-xs font-bold text-primary-600 hover:text-primary-700">Edit</button>
                    @endif
                </div>

                @if ($editingCustomer)
                    <form wire:submit="updateOrderDetails" class="space-y-3">
                        <div>
                            <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Name</label>
                            <input type="text" wire:model="edit_name" class="w-full px-3 py-2.5 text-sm border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary-500">
                            @error('edit_name') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Phone</label>
                            <input type="text" wire:model="edit_phone" class="w-full px-3 py-2.5 text-sm border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary-500">
                            @error('edit_phone') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Email (optional)</label>
                            <input type="email" wire:model="edit_email" class="w-full px-3 py-2.5 text-sm border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary-500">
                            @error('edit_email') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Address</label>
                            <textarea wire:model="edit_address" rows="3" class="w-full px-3 py-2.5 text-sm border border-gray-200 rounded-xl resize-none focus:outline-none focus:ring-2 focus:ring-primary-500"></textarea>
                            @error('edit_address') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">City</label>
                                <input type="text" wire:model="edit_city" class="w-full px-3 py-2.5 text-sm border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary-500">
                                @error('edit_city') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Thana / Postal</label>
                                <input type="text" wire:model="edit_postal" class="w-full px-3 py-2.5 text-sm border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary-500">
                                @error('edit_postal') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                            </div>
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Delivery Note (optional)</label>
                            <textarea wire:model="edit_notes" rows="3" maxlength="500" placeholder="e.g. Call before delivery, leave with the guard…"
                                class="w-full px-3 py-2.5 text-sm border border-gray-200 rounded-xl resize-none placeholder:text-gray-400 focus:outline-none focus:ring-2 focus:ring-primary-500"></textarea>
                            @error('edit_notes') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div class="flex gap-2 pt-1">
                            <button type="button" wire:click="cancelEditingCustomer"
                                class="px-4 py-2.5 text-xs font-bold text-gray-600 bg-gray-100 hover:bg-gray-200 rounded-xl transition">Cancel</button>
                            <button type="submit" wire:loading.attr="disabled" wire:target="updateOrderDetails"
                                class="flex-1 py-2.5 bg-gray-900 text-white text-xs font-bold rounded-xl hover:bg-gray-800 transition shadow-sm disabled:opacity-60">
                                <span wire:loading.remove wire:target="updateOrderDetails">Save Details</span>
                                <span wire:loading wire:target="updateOrderDetails">Saving…</span>
                            </button>
                        </div>
                    </form>
                @else
                    <div class="flex items-start gap-3">
                        <div class="w-12 h-12 rounded-full bg-gradient-to-tr from-primary-600 to-primary-400 text-white font-bold flex items-center justify-center text-sm shadow-sm shrink-0">
                            {{ strtoupper(substr($order->customer_name, 0, 1)) }}{{ strtoupper(substr(strrchr($order->customer_name, ' ') ?: '', 1, 1)) }}
                        </div>
                        <div class="min-w-0 space-y-1 text-sm">
                            <p class="font-bold text-gray-900 leading-snug">{{ $order->customer_name }}</p>
                            @if ($order->customer_phone)
                                <a href="tel:{{ $order->customer_phone }}" class="inline-flex items-center gap-1.5 font-mono font-bold text-primary-600 hover:underline">
                                    📞 {{ $order->customer_phone }}
                                </a>
                            @endif
                            @if ($order->customer_email)
                                <p class="text-gray-500 break-all">{{ $order->customer_email }}</p>
                            @endif
                            <p class="text-gray-600 leading-snug break-words">
                                {{ collect([$order->shipping_address, $order->city, $order->postal_code])->filter()->implode(', ') ?: 'No address.' }}
                            </p>
                        </div>
                    </div>

                    @if ($order->customer_phone)
                        <div class="grid grid-cols-2 gap-2">
                            <a class="flex items-center justify-center gap-1.5 py-2 px-3 rounded-lg border border-gray-200 hover:border-gray-300 hover:bg-gray-50 text-xs font-bold text-gray-700 transition-colors" href="tel:{{ $order->customer_phone }}">
                                <span class="material-symbols-outlined text-[15px] text-emerald-600">call</span> Call
                            </a>
                            <a class="flex items-center justify-center gap-1.5 py-2 px-3 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-xs font-bold text-white transition-colors" href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $order->customer_phone) }}" target="_blank">
                                <span class="material-symbols-outlined text-[15px]">chat</span> WhatsApp
                            </a>
                        </div>
                    @endif

                    @if ($history && $history['total'] > 0)
                        <div class="pt-2 border-t border-gray-100 flex flex-wrap gap-1.5">
                            <span class="text-[10px] font-bold px-2 py-1 rounded-md bg-gray-100 text-gray-600">{{ $history['total'] }} previous order(s)</span>
                            @if ($history['delivered'] > 0)
                                <span class="text-[10px] font-bold px-2 py-1 rounded-md bg-green-100 text-green-700">{{ $history['delivered'] }} delivered</span>
                            @endif
                            @if ($history['returned'] > 0)
                                <span class="text-[10px] font-bold px-2 py-1 rounded-md bg-orange-100 text-orange-700">{{ $history['returned'] }} returned</span>
                            @endif
                            @if ($history['cancelled'] > 0)
                                <span class="text-[10px] font-bold px-2 py-1 rounded-md bg-red-100 text-red-700">{{ $history['cancelled'] }} cancelled</span>
                            @endif
                        </div>
                    @elseif ($history)
                        <p class="text-[11px] text-gray-400 pt-2 border-t border-gray-100">First order from this phone number.</p>
                    @endif

                    @if ($previousOrders->isNotEmpty())
                        <div class="pt-2 border-t border-gray-100 space-y-1">
                            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Previous orders</p>
                            @foreach ($previousOrders as $prev)
                                <a href="{{ route('admin.orders.show', $prev->id) }}" wire:key="prev-order-{{ $prev->id }}"
                                   class="flex items-center justify-between gap-2 rounded-lg px-2 py-1.5 hover:bg-gray-50 transition-colors">
                                    <span class="min-w-0">
                                        <span class="block text-xs font-mono font-bold text-gray-800">#{{ $prev->order_number ?? str_pad($prev->id, 6, '0', STR_PAD_LEFT) }}</span>
                                        <span class="block text-[10px] text-gray-400">{{ $prev->created_at->format('d M Y') }}</span>
                                    </span>
                                    <span class="flex flex-col items-end gap-0.5 shrink-0">
                                        <x-admin.status-pill :status="$prev->status" />
                                        <span class="text-[11px] font-mono font-bold text-gray-700">৳{{ number_format($prev->total, 2) }}</span>
                                    </span>
                                </a>
                            @endforeach
                            @if ($history && $history['total'] > $previousOrders->count())
                                <p class="text-[10px] text-gray-400 px-2">Showing the latest {{ $previousOrders->count() }} of {{ $history['total'] }}.</p>
                            @endif
                        </div>
                    @endif

                    @if ($order->user_id)
                        <a href="{{ route('admin.customers.show', $order->user_id) }}" class="block text-center py-1.5 text-xs font-bold text-primary-600 hover:text-primary-700 hover:bg-primary-50/50 rounded-lg transition-colors">
                            View Full Customer Profile →
                        </a>
                    @endif
                @endif

                @if (! $editingCustomer)
                    @if ($order->notes)
                        <div class="bg-amber-50 border border-amber-200 rounded-xl p-3.5 text-sm text-amber-900">
                            <div class="flex items-center justify-between mb-1">
                                <span class="font-bold text-xs uppercase tracking-wide">Delivery Note</span>
                                <button type="button" wire:click="startEditingCustomer"
                                    class="text-[11px] font-bold text-amber-700 hover:text-amber-900 flex items-center gap-1 transition">
                                    <span class="material-symbols-outlined text-[14px]">edit</span> Edit
                                </button>
                            </div>
                            <p class="whitespace-pre-line break-words">{{ $order->notes }}</p>
                        </div>
                    @else
                        <button type="button" wire:click="startEditingCustomer"
                            class="w-full flex items-center justify-center gap-1.5 py-2.5 rounded-xl border border-dashed border-gray-300 hover:border-primary-400 hover:bg-primary-50/40 text-xs font-bold text-gray-500 hover:text-primary-600 transition">
                            <span class="material-symbols-outlined text-[16px]">add_notes</span>
                            Add delivery note
                        </button>
                    @endif
                @endif
            </div>

            {{-- ── B. Internal Dispatch Notes / Team Chat ────────────────────── --}}
            {{-- Order source (ads / organic / messenger ...) --}}
            @include('livewire.admin.partials.traffic-source-card', ['order' => $order])

            @if ($canViewNotes)
                <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5 space-y-4">
                    <div class="flex items-center justify-between">
                        <h2 class="text-sm font-black text-gray-900 flex items-center gap-2">
                            <span class="material-symbols-outlined text-gray-500 text-[20px]">sticky_note_2</span>
                            Internal Notes
                        </h2>
                        <span class="text-[11px] text-gray-400 font-semibold">Staff only</span>
                    </div>

                    {{-- Notes thread — conversation style (oldest at top, newest at bottom) --}}
                    @php
                        $chatNotes = $order->internalNotes->sortBy('created_at')->values();
                        $lastDay   = null;
                    @endphp
                    <div x-data="{
                            scrollDown() {
                                this.$nextTick(() => { this.$refs.chat.scrollTop = this.$refs.chat.scrollHeight; });
                            }
                         }"
                         x-init="scrollDown(); new MutationObserver(() => scrollDown()).observe($refs.chat, { childList: true })">
                        <div x-ref="chat" class="bg-gray-50 border border-gray-100 rounded-xl p-3.5 space-y-3 max-h-96 overflow-y-auto">
                            @forelse ($chatNotes as $note)
                                @php
                                    $isMine   = (int) $note->user_id === (int) auth()->id();
                                    $senderName = $note->user->name ?? 'Deleted user';
                                    $initials = strtoupper(substr($senderName, 0, 1))
                                        . strtoupper(substr(strrchr($senderName, ' ') ?: '', 1, 1));
                                    $day      = $note->created_at->toDateString();
                                    $dayLabel = $note->created_at->isToday()
                                        ? 'Today'
                                        : ($note->created_at->isYesterday() ? 'Yesterday' : $note->created_at->format('d M Y'));
                                @endphp

                                <div wire:key="order-note-{{ $note->id }}" class="space-y-3">
                                    @if ($day !== $lastDay)
                                        @php $lastDay = $day; @endphp
                                        <div class="flex items-center gap-3 py-0.5">
                                            <span class="flex-1 border-t border-gray-200"></span>
                                            <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400">{{ $dayLabel }}</span>
                                            <span class="flex-1 border-t border-gray-200"></span>
                                        </div>
                                    @endif

                                    @if ($isMine)
                                        {{-- Your note: right side, primary colour --}}
                                        <div class="flex justify-end">
                                            <div class="max-w-[85%] bg-primary-600 text-white rounded-2xl rounded-br-md px-3.5 py-2.5 shadow-sm">
                                                <p class="text-xs whitespace-pre-line break-words leading-relaxed">{{ $note->body }}</p>
                                                <p class="text-[10px] text-primary-100 text-right mt-1 font-medium">{{ $note->created_at->format('h:i A') }}</p>
                                            </div>
                                        </div>
                                    @else
                                        {{-- Teammate note: left side, white card with avatar --}}
                                        <div class="flex items-end gap-2">
                                            <span class="w-7 h-7 rounded-full bg-primary-100 text-primary-700 font-bold flex items-center justify-center text-[10px] shrink-0"
                                                  title="{{ $senderName }}">
                                                {{ $initials }}
                                            </span>
                                            <div class="max-w-[80%] bg-white border border-gray-100 rounded-2xl rounded-bl-md px-3.5 py-2.5 shadow-sm">
                                                <div class="flex items-center gap-2 mb-1">
                                                    <span class="text-[11px] font-black text-gray-800 truncate">{{ $senderName }}</span>
                                                    <span class="text-[10px] text-gray-400 shrink-0 font-medium">{{ $note->created_at->format('h:i A') }}</span>
                                                </div>
                                                <p class="text-xs text-gray-700 whitespace-pre-line break-words leading-relaxed">{{ $note->body }}</p>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            @empty
                                <div class="text-center py-6 space-y-1">
                                    <span class="material-symbols-outlined text-[28px] text-gray-300">forum</span>
                                    <p class="text-xs text-gray-400">No internal notes yet.</p>
                                </div>
                            @endforelse
                        </div>
                    </div>

                    {{-- Add new note --}}
                    @if ($canAddNotes)
                        <form wire:submit="addNote" class="space-y-1.5">
                            <div class="flex items-end gap-2">
                                <textarea wire:model="newNote" rows="1" placeholder="Write a note for your team…"
                                    x-on:input="$el.style.height = 'auto'; $el.style.height = Math.min($el.scrollHeight, 112) + 'px'"
                                    x-on:keydown.enter="if (! $event.shiftKey) { $event.preventDefault(); $wire.addNote(); $el.style.height = 'auto'; }"
                                    class="flex-1 min-w-0 px-3.5 py-2.5 text-xs bg-gray-50 border border-gray-200 rounded-xl placeholder:text-gray-400 resize-none max-h-28 focus:outline-none focus:bg-white focus:border-primary-500 focus:ring-1 focus:ring-primary-500 transition"></textarea>
                                <button type="submit" wire:loading.attr="disabled" wire:target="addNote"
                                    title="Send note"
                                    class="w-10 h-10 shrink-0 rounded-xl bg-gray-900 hover:bg-gray-800 disabled:opacity-60 text-white shadow-sm transition flex items-center justify-center">
                                    <span wire:loading.remove wire:target="addNote" class="material-symbols-outlined text-[18px]">send</span>
                                    <span wire:loading wire:target="addNote" class="material-symbols-outlined text-[18px] animate-spin">progress_activity</span>
                                </button>
                            </div>
                            @error('newNote') <p class="text-red-500 text-xs font-bold px-1">{{ $message }}</p> @enderror
                            <p class="text-[10px] text-gray-400 px-1">Enter to send · Shift+Enter for new line</p>
                        </form>
                    @endif
                </div>
            @endif

            {{-- ── C. Payment ────────────────────────────────────────────────── --}}
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5 space-y-3">
                <h2 class="text-sm font-black text-gray-900 flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-gray-500 text-[18px]">account_balance</span>
                    Payment
                </h2>
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-500 font-medium">Method</span>
                    <span class="font-bold text-gray-800 uppercase">{{ $order->payment_method ?: '—' }}</span>
                </div>
                <div class="flex items-center justify-between gap-3 text-sm">
                    <span class="text-gray-500 font-medium">Status</span>
                    <select wire:change="updatePaymentStatus($event.target.value)"
                        class="text-xs font-bold rounded-lg px-2 py-1.5 border border-gray-200 focus:outline-none focus:ring-2 focus:ring-primary-500 cursor-pointer">
                        @foreach (['unpaid', 'paid', 'refunded'] as $ps)
                            <option value="{{ $ps }}" @selected($order->payment_status === $ps)>{{ ucfirst($ps) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <livewire:admin.order-adjustments :order-id="$order->id" :key="'adjustments-' . $order->id" />

            {{-- ── C.5 Schedule & Hold ───────────────────────────────────────── --}}
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5 space-y-3" x-data="{ showSchedule: false, showHold: false }">
                <h2 class="text-sm font-black text-gray-900 flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-gray-500 text-[18px]">event_upcoming</span>
                    Schedule &amp; Hold
                </h2>

                @if ($order->status === 'scheduled')
                    <div class="bg-sky-50 border border-sky-200 rounded-xl p-3.5 space-y-2">
                        <p class="text-xs font-bold text-sky-700">
                            📅 Scheduled to ship {{ $order->ship_after?->format('d M Y, h:i A') }}
                            <span class="text-sky-500 font-medium">({{ $order->ship_after?->diffForHumans() }})</span>
                        </p>
                        <button wire:click="releaseScheduledOrder"
                            wire:confirm="Release this order back to Pending now?"
                            class="w-full py-2 bg-white border border-sky-300 text-sky-700 hover:bg-sky-100 text-xs font-bold rounded-lg transition">
                            Release Now
                        </button>
                    </div>
                @elseif ($order->status === 'on_hold')
                    <div class="bg-slate-50 border border-slate-200 rounded-xl p-3.5 space-y-2">
                        <p class="text-xs font-bold text-slate-700">⏸ On Hold</p>
                        @if ($order->hold_reason)
                            <p class="text-xs text-slate-600">{{ $order->hold_reason }}</p>
                        @endif
                        <button wire:click="releaseHold"
                            wire:confirm="Release this order from hold and restore its previous status?"
                            class="w-full py-2 bg-white border border-slate-300 text-slate-700 hover:bg-slate-100 text-xs font-bold rounded-lg transition">
                            Release Hold
                        </button>
                    </div>
                @else
                    <div class="grid grid-cols-2 gap-2">
                        <button type="button" @click="showSchedule = ! showSchedule; showHold = false"
                            class="py-2 text-xs font-bold text-sky-700 bg-sky-50 hover:bg-sky-100 rounded-lg border border-sky-200 transition">
                            📅 Schedule
                        </button>
                        <button type="button" @click="showHold = ! showHold; showSchedule = false"
                            class="py-2 text-xs font-bold text-slate-700 bg-slate-50 hover:bg-slate-100 rounded-lg border border-slate-200 transition">
                            ⏸ Put on Hold
                        </button>
                    </div>

                    <div x-show="showSchedule" x-cloak class="space-y-2 pt-1">
                        <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider">Ship After</label>
                        <input type="datetime-local" x-ref="shipAfterInput"
                            class="w-full text-xs rounded-lg border border-gray-200 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-sky-500">
                        <button type="button"
                            x-on:click="$wire.scheduleOrder($refs.shipAfterInput.value); showSchedule = false"
                            class="w-full py-2 bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold rounded-lg transition">
                            Confirm Schedule
                        </button>
                    </div>

                    <div x-show="showHold" x-cloak class="space-y-2 pt-1">
                        <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider">Reason</label>
                        <input type="text" x-ref="holdReasonInput" placeholder="e.g. Waiting for stock"
                            class="w-full text-xs rounded-lg border border-gray-200 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-slate-500">
                        <button type="button"
                            x-on:click="$wire.putOnHold($refs.holdReasonInput.value); showHold = false"
                            class="w-full py-2 bg-slate-700 hover:bg-slate-800 text-white text-xs font-bold rounded-lg transition">
                            Confirm Hold
                        </button>
                    </div>
                @endif
            </div>

            {{-- ── C. Fraud & Risk ───────────────────────────────────────────── --}}
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5 space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-black text-gray-900 flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[18px] {{ $order->fraud_status === 'fraud' ? 'text-red-600' : ($order->fraud_status === 'suspicious' ? 'text-amber-600' : 'text-emerald-600') }}">verified_user</span>
                        Fraud &amp; Risk
                    </h2>
                    <button wire:click="runFraudCheck" class="text-xs font-bold text-gray-600 bg-gray-100 hover:bg-gray-200 px-3 py-1.5 rounded-lg transition">
                        <span wire:loading.remove wire:target="runFraudCheck">{{ $order->fraud_status ? 'Re-check' : 'Run Check' }}</span>
                        <span wire:loading wire:target="runFraudCheck">Checking…</span>
                    </button>
                </div>

                @if ($order->is_flagged)
                    <div class="bg-red-50 border border-red-200 rounded-xl p-3.5">
                        <div class="flex items-center justify-between mb-2">
                            <h4 class="text-xs font-bold text-red-600 uppercase tracking-wider">🚩 Flagged for Review</h4>
                            <button wire:click="unflagOrder" class="text-xs font-bold text-red-600 bg-white border border-red-200 hover:bg-red-100 px-3 py-1 rounded-lg transition">Clear</button>
                        </div>
                        @if (is_array($order->flag_reasons) && count($order->flag_reasons) > 0)
                            <ul class="space-y-1">
                                @foreach ($order->flag_reasons as $reason)
                                    <li class="text-xs text-red-700">• {{ $reason }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                @endif

                @if ($order->fraud_status)
                    @php
                        $fs = $order->fraud_status;
                        $badgeClass = match ($fs) {
                            'fraud'      => 'bg-red-50 text-red-900 border-red-200',
                            'suspicious' => 'bg-amber-50 text-amber-900 border-amber-200',
                            'safe'       => 'bg-emerald-50 text-emerald-900 border-emerald-200',
                            default      => 'bg-gray-50 text-gray-500 border-gray-200',
                        };
                        $dotClass = match ($fs) {
                            'fraud' => 'bg-red-600', 'suspicious' => 'bg-amber-600', 'safe' => 'bg-emerald-600', default => 'bg-gray-400',
                        };
                        $icon = match ($fs) { 'fraud' => 'gpp_bad', 'suspicious' => 'warning', 'safe' => 'shield', default => 'help' };
                    @endphp
                    <div class="rounded-xl p-3.5 border {{ $badgeClass }} flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-lg {{ $dotClass }} text-white flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-[18px]">{{ $icon }}</span>
                            </div>
                            <div>
                                <p class="text-xs font-black capitalize">{{ ucfirst($fs) }}</p>
                                @if ($order->fraud_checked_at)
                                    <p class="text-[11px] opacity-70 mt-0.5">{{ $order->fraud_checked_at->diffForHumans() }}</p>
                                @endif
                            </div>
                        </div>
                        @if ($order->fraud_score !== null)
                            <div class="text-right shrink-0">
                                <p class="text-[10px] font-bold opacity-60 uppercase">Cancel Rate</p>
                                <p class="text-base font-black">{{ number_format($order->fraud_score, 1) }}%</p>
                            </div>
                        @endif
                    </div>

                    @php $rawData = $order->fraud_data ?? []; @endphp
                    <div class="space-y-2">
                        @foreach (['steadfast', 'pathao', 'redx', 'paperfly', 'carrybee'] as $courierKey)
                            @if (isset($rawData[$courierKey]) && ! isset($rawData[$courierKey]['error']))
                                @php $cd = $rawData[$courierKey]; @endphp
                                <div class="flex items-center justify-between bg-gray-50 rounded-lg px-3 py-2 border border-gray-100">
                                    <span class="text-xs font-bold text-gray-600 capitalize">
                                        {{ $courierKey }}
                                        @if (($cd['fraud_count'] ?? 0) > 0)
                                            <span class="ml-1 text-[10px] font-bold text-red-600" title="Fraud reports filed by couriers">🚩 {{ (int) $cd['fraud_count'] }}</span>
                                        @endif
                                    </span>
                                    <div class="flex items-center gap-3 text-xs font-medium">
                                        <span class="text-green-600">✓ {{ $cd['success'] ?? 0 }}</span>
                                        <span class="text-red-500">✗ {{ $cd['cancel'] ?? 0 }}</span>
                                        <span class="font-bold text-gray-700 w-10 text-right">{{ number_format($cd['success_ratio'] ?? 0, 0) }}%</span>
                                    </div>
                                </div>
                            @endif
                        @endforeach
                    </div>
                @else
                    <p class="text-xs text-gray-400">Not checked yet.</p>
                @endif

                <div class="flex items-center gap-2">
                    @if ($order->fraud_status !== 'fraud')
                        <button wire:click="markAsFraud"
                            wire:confirm="Mark this order as fraud? This will also blacklist the phone number."
                            class="flex-1 text-xs font-bold text-red-600 bg-red-50 hover:bg-red-100 px-3 py-2 rounded-lg transition flex items-center justify-center gap-1">
                            <span class="material-symbols-outlined text-[15px]">block</span> Mark Fraud
                        </button>
                    @endif
                    @if ($order->fraud_status !== 'safe')
                        <button wire:click="markAsSafe"
                            class="flex-1 text-xs font-bold text-green-600 bg-green-50 hover:bg-green-100 px-3 py-2 rounded-lg transition flex items-center justify-center gap-1">
                            <span class="material-symbols-outlined text-[15px]">check_circle</span> Mark Safe
                        </button>
                    @endif
                </div>
            </div>

                        {{-- ── C.6 IP Location Check ─────────────────────────────────────── --}}
<div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5 space-y-4">
    <div class="flex items-center justify-between">
        <h2 class="text-sm font-black text-gray-900 flex items-center gap-1.5">
            <span class="material-symbols-outlined text-gray-500 text-[18px]">location_on</span>
            IP Location
        </h2>
        @if ($order->ip_address)
            <button type="button" wire:click="toggleIpMap" wire:loading.attr="disabled" wire:target="toggleIpMap"
                class="text-xs font-bold text-gray-600 bg-gray-100 hover:bg-gray-200 disabled:opacity-60 px-3 py-1.5 rounded-lg transition">
                <span wire:loading.remove wire:target="toggleIpMap">{{ $showIpMap ? 'Hide' : 'Check Location' }}</span>
                <span wire:loading wire:target="toggleIpMap">Checking…</span>
            </button>
        @endif
    </div>

    @if (! $order->ip_address)
        <p class="text-xs text-gray-400">No IP was recorded for this order (manual and admin-created orders have none).</p>
    @else
        <p class="text-xs text-gray-500">Customer IP: <span class="font-mono font-bold text-gray-800">{{ $order->ip_address }}</span></p>

        @if ($showIpMap)
            @if (($ipGeo['status'] ?? null) === 'success' && $ipVerdict)
                @php
                    $ipBox = match ($ipVerdict['level']) {
                        'match'      => 'bg-emerald-50 border-emerald-200 text-emerald-800',
                        'mismatch'   => 'bg-red-50 border-red-200 text-red-800',
                        'suspicious' => 'bg-red-50 border-red-200 text-red-800',
                        default      => 'bg-amber-50 border-amber-200 text-amber-800',
                    };
                    $addrQuery = collect([$order->shipping_address, $order->city, $order->postal_code])->filter()->implode(', ');
                @endphp

                <div class="rounded-xl border p-3.5 space-y-1 {{ $ipBox }}">
                    <p class="text-xs font-black">{{ $ipVerdict['label'] }}</p>
                    @foreach ($ipVerdict['notes'] as $ipNote)
                        <p class="text-[11px]">• {{ $ipNote }}</p>
                    @endforeach
                </div>

                <div class="grid grid-cols-2 gap-2 text-[11px]">
                    <div class="bg-gray-50 border border-gray-100 rounded-lg px-3 py-2">
                        <p class="text-gray-400 font-bold uppercase text-[10px]">IP area</p>
                        <p class="font-semibold text-gray-800">{{ $ipGeo['city'] ?? '—' }}, {{ $ipGeo['regionName'] ?? '—' }}</p>
                        <p class="text-gray-500">{{ $ipGeo['country'] ?? '' }}</p>
                    </div>
                    <div class="bg-gray-50 border border-gray-100 rounded-lg px-3 py-2">
                        <p class="text-gray-400 font-bold uppercase text-[10px]">Order address</p>
                        <p class="font-semibold text-gray-800 break-words">{{ $order->city ?: '—' }}</p>
                        <p class="text-gray-500 break-words">{{ $order->shipping_address }}</p>
                    </div>
                </div>

                <p class="text-[11px] text-gray-500">ISP: <span class="font-semibold text-gray-700">{{ $ipGeo['isp'] ?? '—' }}</span></p>

                <iframe src="{{ $ipVerdict['embed_url'] }}" loading="lazy" referrerpolicy="no-referrer"
                    class="w-full h-56 rounded-xl border border-gray-200"></iframe>

                <div class="flex flex-wrap gap-3 text-[11px] font-bold">
                    <a href="{{ $ipVerdict['map_url'] }}" target="_blank" rel="noopener" class="text-primary-600 hover:underline">Open IP location ↗</a>
                    @if ($addrQuery !== '')
                        <a href="https://www.openstreetmap.org/search?query={{ urlencode($addrQuery) }}" target="_blank" rel="noopener" class="text-primary-600 hover:underline">Search order address ↗</a>
                    @endif
                </div>

                <p class="text-[10px] text-gray-400">IP location is approximate (usually city level). Use it as a hint, not proof.</p>
            @else
                <p class="text-[11px] text-amber-700 bg-amber-50 border border-amber-100 rounded-lg px-3 py-2">
                    {{ $ipGeo['message'] ?? 'Could not look up this IP.' }}
                </p>
            @endif
        @endif
    @endif
</div>

{{-- ── Pathao customer rating (display only) ─────────────────────── --}}
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-black text-gray-900">Pathao Rating</h2>
                    @if ($order->customer_phone)
                        <button type="button" wire:click="recheckPathaoRating" wire:loading.attr="disabled" wire:target="recheckPathaoRating"
                            class="text-xs font-bold text-gray-600 bg-gray-100 hover:bg-gray-200 disabled:opacity-60 px-3 py-1.5 rounded-lg transition">
                            <span wire:loading.remove wire:target="recheckPathaoRating">{{ $order->pathao_checked_at ? 'Check again' : 'Check Now' }}</span>
                            <span wire:loading wire:target="recheckPathaoRating">Checking…</span>
                        </button>
                    @endif
                </div>

                @if ($order->pathao_rating === 'new_customer')
                    <span class="inline-flex items-center px-2.5 py-1 rounded-md text-[11px] font-bold bg-sky-50 text-sky-700 border border-sky-200">
                        New customer
                    </span>
                @elseif ($order->pathao_rating)
                    @include('livewire.admin.partials.pathao-rating-badge', ['order' => $order])
                @else
                    <p class="text-xs text-gray-400">{{ $order->pathao_checked_at ? 'Not available for this number.' : 'Not checked yet.' }}</p>
                @endif

                @php $pathaoShop = $order->pathaoShopHistory(); @endphp
                @if ($pathaoShop !== null)
                    <div class="pt-3 border-t border-gray-100 space-y-2">
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Pathao history with your shop</p>

                        @if ($pathaoShop['total'] === 0)
                            <p class="text-xs text-gray-500">No other Pathao parcels from your shop.</p>
                        @else
                            <div class="grid grid-cols-3 gap-2 text-center">
                                <div class="bg-gray-50 border border-gray-100 rounded-xl py-2">
                                    <p class="text-lg font-black text-gray-800 font-mono">{{ $pathaoShop['total'] }}</p>
                                    <p class="text-[10px] font-bold text-gray-500 uppercase">Total</p>
                                </div>
                                <div class="bg-green-50 border border-green-100 rounded-xl py-2">
                                    <p class="text-lg font-black text-green-700 font-mono">{{ $pathaoShop['delivered'] }}</p>
                                    <p class="text-[10px] font-bold text-green-600 uppercase">Delivered</p>
                                </div>
                                <div class="bg-orange-50 border border-orange-100 rounded-xl py-2">
                                    <p class="text-lg font-black text-orange-700 font-mono">{{ $pathaoShop['returned'] }}</p>
                                    <p class="text-[10px] font-bold text-orange-600 uppercase">Returned</p>
                                </div>
                            </div>

                            <p class="text-[11px] text-gray-500">
                                @if ($pathaoShop['success_ratio'] !== null)
                                    Success rate: <span class="font-bold text-gray-800">{{ $pathaoShop['success_ratio'] }}%</span>
                                @else
                                    No finished parcels yet.
                                @endif
                                @if ($pathaoShop['other'] > 0)
                                    · {{ $pathaoShop['other'] }} other (open or cancelled)
                                @endif
                            </p>
                        @endif
                    </div>
                @endif

                @if ($order->pathao_check_error)
                    <p class="text-[11px] text-amber-700 bg-amber-50 border border-amber-100 rounded-lg px-3 py-2 break-words">
                        Last check failed: {{ $order->pathao_check_error }}
                    </p>
                @endif

                @if ($order->pathao_checked_at)
                    <p class="text-[10px] text-gray-400">Checked {{ $order->pathao_checked_at->diffForHumans() }} · display only</p>
                @endif
            </div>

{{-- ── D. Steadfast Courier History (display only) ───────────────── --}}
            @php
                $sf          = is_array($order->steadfast_check_data) ? $order->steadfast_check_data : [];
                $sfChecked   = $order->steadfast_checked_at !== null && $sf !== [];
                $sfDelivery  = isset($sf['delivery_ratio']) ? (float) $sf['delivery_ratio'] : null;
                $sfCancel    = isset($sf['cancellation_ratio']) ? (float) $sf['cancellation_ratio'] : null;
                $sfReturn    = isset($sf['return_ratio']) ? (float) $sf['return_ratio'] : null;
                $sfReports   = (int) ($sf['total_reports'] ?? 0);
                $sfDoubtful  = ! empty($sf['doubtful_reports']);
                $sfCats      = is_array($sf['fraud_categories'] ?? null) ? $sf['fraud_categories'] : [];
                $sfLevel     = $sf['level'] ?? null;
                $sfScore     = $sf['score'] ?? null;
                $sfRange     = $sf['volume_range'] ?? null;
                $sfBand      = $sf['volume_band'] ?? null;
                $sfDelCount  = $sf['delivered_count'] ?? null;
                $sfCanCount  = $sf['cancelled_count'] ?? null;
            @endphp
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5 space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-black text-gray-900 flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-gray-500 text-[18px]">history</span>
                        Steadfast History
                    </h2>
                    @if ($order->customer_phone)
                        <button wire:click="recheckSteadfastHistory" wire:loading.attr="disabled" wire:target="recheckSteadfastHistory"
                            class="text-xs font-bold text-gray-600 bg-gray-100 hover:bg-gray-200 disabled:opacity-60 px-3 py-1.5 rounded-lg transition">
                            <span wire:loading.remove wire:target="recheckSteadfastHistory">{{ $sfChecked ? 'Re-check' : 'Check Now' }}</span>
                            <span wire:loading wire:target="recheckSteadfastHistory">Checking…</span>
                        </button>
                    @endif
                </div>

                @if (! $order->customer_phone)
                    <p class="text-xs text-gray-400">No phone number on this order.</p>
                @elseif ($sfChecked)
                    @if (($sf['has_history'] ?? true) === false)
                        <p class="text-xs text-gray-600 bg-gray-50 border border-gray-200 rounded-xl px-3.5 py-3">
                            No finished parcels on record for this number yet. That means <strong>unknown</strong>, not a clean record.
                        </p>
                    @else
                    <div class="grid grid-cols-3 gap-2 text-center">
                        <div class="bg-green-50 border border-green-100 rounded-xl py-2.5">
                            <p class="text-lg font-black text-green-700 font-mono">{{ rtrim(rtrim(number_format($sfDelivery ?? 0, 1), '0'), '.') }}%</p>
                            <p class="text-[10px] font-bold text-green-600 uppercase">Delivered</p>
                            @if ($sfDelCount !== null)
                                <p class="text-[10px] font-mono font-semibold text-green-700">{{ number_format($sfDelCount) }} parcels</p>
                            @endif
                        </div>
                        <div class="bg-red-50 border border-red-100 rounded-xl py-2.5">
                            <p class="text-lg font-black text-red-700 font-mono">{{ rtrim(rtrim(number_format($sfCancel ?? 0, 1), '0'), '.') }}%</p>
                            <p class="text-[10px] font-bold text-red-600 uppercase">Cancelled</p>
                            @if ($sfCanCount !== null)
                                <p class="text-[10px] font-mono font-semibold text-red-700">{{ number_format($sfCanCount) }} parcels</p>
                            @endif
                        </div>
                        <div class="bg-orange-50 border border-orange-100 rounded-xl py-2.5">
                            <p class="text-lg font-black text-orange-700 font-mono">
                                {{ $sfReturn !== null ? rtrim(rtrim(number_format($sfReturn, 1), '0'), '.') . '%' : '—' }}
                            </p>
                            <p class="text-[10px] font-bold text-orange-600 uppercase">Returned</p>
                        </div>
                    </div>

                    <div class="flex h-2 rounded-full overflow-hidden bg-gray-100">
                        <div class="bg-green-500" style="width: {{ min(100, max(0, $sfDelivery ?? 0)) }}%"></div>
                        <div class="bg-red-500" style="width: {{ min(100, max(0, $sfCancel ?? 0)) }}%"></div>
                    </div>
                    @endif

                    <div class="flex flex-wrap items-center gap-1.5">
                        @if ($sfRange)
                            <span class="text-[10px] font-bold px-2 py-1 rounded-md bg-gray-100 text-gray-600">
                                {{ $sfRange }} parcels{{ $sfBand ? ' · ' . ucfirst(str_replace('_', ' ', $sfBand)) . ' volume' : '' }}
                            </span>
                        @endif
                        @if ($sfLevel)
                            <span class="text-[10px] font-bold px-2 py-1 rounded-md bg-amber-100 text-amber-800">
                                Risk: {{ ucfirst($sfLevel) }}{{ $sfScore !== null ? ' (' . $sfScore . ')' : '' }}
                            </span>
                        @endif
                    </div>

                    @if ($sfReports > 0 || $sfDoubtful || count($sfCats) > 0)
                        <div class="bg-red-50 border border-red-200 rounded-xl p-3.5 space-y-1">
                            <h4 class="text-xs font-bold text-red-600 uppercase tracking-wider">
                                🚩 {{ $sfReports }} report(s) filed
                            </h4>
                            @if ($sfDoubtful)
                                <p class="text-xs text-red-700">Some reports are marked doubtful.</p>
                            @endif
                            @foreach ($sfCats as $code => $times)
                                <p class="text-xs text-red-700 break-words">
                                    • {{ is_string($code) ? ucfirst(str_replace('_', ' ', $code)) . ' × ' . (is_scalar($times) ? $times : '?') : (is_scalar($times) ? $times : json_encode($times)) }}
                                </p>
                            @endforeach
                        </div>
                    @endif

                    <p class="text-[10px] text-gray-400">Checked {{ $order->steadfast_checked_at->diffForHumans() }} · display only</p>
                @elseif ($order->steadfast_check_error)
                    <p class="text-[11px] text-amber-700 bg-amber-50 border border-amber-100 rounded-lg px-3 py-2 break-words">
                        ⚠️ Last check failed: {{ $order->steadfast_check_error }}
                    </p>
                @else
                    <p class="text-xs text-gray-400">Not checked yet.</p>
                @endif
            </div>

        </div>
    </div>
</div>
