<div>
    @if ($adjustments->isNotEmpty() || ($mayRequest && $canAdjust))
        @php $input = 'w-full px-3 py-2 text-xs border border-gray-200 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-primary-500'; @endphp

        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5 space-y-4">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-sm font-black text-gray-900">Adjustments</h2>
                @if ($mayRequest && $canAdjust && ! $showForm && ! $adjustments->contains('status', 'pending'))
                    <button type="button" wire:click="openForm" class="px-3 py-1.5 text-xs font-bold text-primary-700 bg-primary-50 hover:bg-primary-100 rounded-lg">
                        Adjust Order
                    </button>
                @endif
            </div>

            @error('adjustment')
                <p class="text-xs font-bold text-red-700 bg-red-50 border border-red-200 rounded-lg px-3 py-2">{{ $message }}</p>
            @enderror

            @if ($showForm)
                <form wire:submit="submit" class="space-y-3 bg-gray-50 border border-gray-200 rounded-xl p-3.5">
                    <select wire:model.live="type" class="{{ $input }}">
                        @foreach (\App\Models\OrderAdjustment::TYPES as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>

                    @if ($type === 'discount')
                        <input type="number" step="0.01" min="0.01" wire:model="amount" placeholder="Discount amount (৳)" class="{{ $input }}">
                    @else
                        @foreach ($order->items as $item)
                            <div wire:key="adj-line-{{ $item->id }}" class="bg-white border border-gray-200 rounded-lg p-3 space-y-2">
                                <p class="text-xs font-bold text-gray-800">
                                    {{ $item->product_name }} @if ($item->variant_name) ({{ $item->variant_name }}) @endif
                                    <span class="text-gray-400">· {{ $item->quantity }} × ৳{{ number_format($item->unit_price, 2) }}</span>
                                </p>
                                <div class="grid grid-cols-2 gap-2">
                                    <input type="number" min="0" max="{{ $item->quantity }}" wire:model="lines.{{ $item->id }}.quantity" placeholder="Affected qty" class="{{ $input }}">
                                    <input type="number" step="0.01" min="0" wire:model="lines.{{ $item->id }}.amount" placeholder="Reduce by ৳" class="{{ $input }}">
                                </div>
                                <select wire:model="lines.{{ $item->id }}.stock_action" class="{{ $input }}">
                                    @foreach (\App\Models\OrderAdjustmentItem::STOCK_ACTIONS as $key => $label)
                                        <option value="{{ $key }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endforeach
                        <p class="text-[11px] text-gray-500">Choose "Return to sellable stock" only after the goods are physically back.</p>
                    @endif

                    <textarea wire:model="note" rows="2" maxlength="500" placeholder="Note (required)" class="{{ $input }}"></textarea>

                    @if ($mayApprove && ! $mustRefund)
                        <label class="flex items-start gap-2 text-xs text-gray-700">
                            <input type="checkbox" wire:model="collected" class="mt-0.5 rounded border-gray-300">
                            The full amount was already collected from the customer (create a refund)
                        </label>
                    @endif

                    <div class="flex gap-2">
                        <button type="button" wire:click="closePanels" class="px-4 py-2 text-xs font-bold text-gray-600 bg-gray-200 rounded-lg">Cancel</button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="submit" class="flex-1 py-2 text-xs font-bold text-white bg-gray-900 rounded-lg disabled:opacity-60">
                            {{ $mayApprove ? 'Apply Adjustment' : 'Send for Approval' }}
                        </button>
                    </div>
                </form>
            @endif

            @foreach ($adjustments as $adjustment)
                @php
                    $badge = match ($adjustment->status) {
                        'approved' => 'bg-emerald-100 text-emerald-800',
                        'pending'  => 'bg-amber-100 text-amber-800',
                        default    => 'bg-gray-200 text-gray-600',
                    };
                @endphp
                <div wire:key="adj-{{ $adjustment->id }}" class="border border-gray-200 rounded-xl p-3 space-y-2 text-xs">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-bold text-gray-900">{{ $adjustment->type_label }} · −৳{{ number_format($adjustment->amount, 2) }}</span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold capitalize {{ $badge }}">{{ $adjustment->status }}</span>
                    </div>

                    @foreach ($adjustment->items as $line)
                        <p class="text-gray-600">{{ $line->quantity }} × {{ $line->product_name }} · ৳{{ number_format($line->amount, 2) }} · {{ \App\Models\OrderAdjustmentItem::STOCK_ACTIONS[$line->stock_action] ?? $line->stock_action }}</p>
                    @endforeach

                    <p class="text-gray-700 whitespace-pre-line break-words">{{ $adjustment->note }}</p>
                    <p class="text-[10px] text-gray-400">
                        Requested by {{ $adjustment->requestedBy?->name ?? 'Unknown' }} · {{ $adjustment->created_at->format('d M Y, h:i A') }}
                        @if ($adjustment->reviewedBy) · Reviewed by {{ $adjustment->reviewedBy->name }} @endif
                    </p>

                    @if ($adjustment->reject_reason) <p class="text-rose-700">Rejected: {{ $adjustment->reject_reason }}</p> @endif
                    @if ($adjustment->reverse_reason) <p class="text-rose-700">Reversed: {{ $adjustment->reverse_reason }}</p> @endif

                    @if ($adjustment->refund_status === 'due')
                        <p class="font-bold text-amber-700">Refund due: ৳{{ number_format($adjustment->refund_amount, 2) }}</p>
                    @elseif ($adjustment->refund_status === 'paid')
                        <p class="font-bold text-emerald-700">Refunded ৳{{ number_format($adjustment->refund_amount, 2) }} by {{ $adjustment->refund_method }} {{ $adjustment->refund_reference }}</p>
                    @endif

                    @if ($adjustment->status === 'approved' && $adjustment->refund_status === 'none' && $order->courier)
                        <p class="text-amber-700">Make sure the courier has the new COD amount.</p>
                    @endif

                    @if ($mayApprove)
                        @if ($adjustment->status === 'pending')
                            @if (! $mustRefund)
                                <label class="flex items-start gap-2 text-gray-700">
                                    <input type="checkbox" wire:model="collected" class="mt-0.5 rounded border-gray-300">
                                    Full amount already collected (create a refund)
                                </label>
                            @endif
                            <div class="flex gap-2">
                                <button type="button" wire:click="approve({{ $adjustment->id }})" wire:confirm="Approve this adjustment?" wire:loading.attr="disabled" class="flex-1 py-1.5 font-bold text-white bg-emerald-600 rounded-lg">Approve</button>
                                <button type="button" wire:click="openAction('reject', {{ $adjustment->id }})" class="px-3 py-1.5 font-bold text-rose-700 bg-rose-50 rounded-lg">Reject</button>
                            </div>
                        @elseif ($adjustment->status === 'approved')
                            <div class="flex gap-2">
                                @if ($adjustment->refund_status === 'due')
                                    <button type="button" wire:click="openAction('refund', {{ $adjustment->id }})" class="px-3 py-1.5 font-bold text-white bg-gray-900 rounded-lg">Mark Refunded</button>
                                @endif
                                @if ($adjustment->refund_status !== 'paid')
                                    <button type="button" wire:click="openAction('reverse', {{ $adjustment->id }})" class="px-3 py-1.5 font-bold text-rose-700 bg-rose-50 rounded-lg">Reverse</button>
                                @endif
                            </div>
                        @endif

                        @if ($action !== '' && $targetId === $adjustment->id)
                            <form wire:submit="runAction" class="space-y-2 bg-gray-50 rounded-lg p-3">
                                @if ($action === 'refund')
                                    <select wire:model="refundAccountId" class="{{ $input }}">
                                        <option value="">Paid from account…</option>
                                        @foreach ($accounts as $account)
                                            <option value="{{ $account->id }}">{{ $account->name }}</option>
                                        @endforeach
                                    </select>
                                    <input type="text" wire:model="refundMethod" maxlength="30" placeholder="Method (bKash, Nagad, cash…)" class="{{ $input }}">
                                    <input type="text" wire:model="refundReference" maxlength="100" placeholder="Transaction ID (optional)" class="{{ $input }}">
                                @else
                                    <textarea wire:model="reason" rows="2" maxlength="255" placeholder="Reason (required)" class="{{ $input }}"></textarea>
                                @endif
                                <div class="flex gap-2">
                                    <button type="button" wire:click="closePanels" class="px-3 py-1.5 font-bold text-gray-600 bg-gray-200 rounded-lg">Cancel</button>
                                    <button type="submit" wire:loading.attr="disabled" wire:target="runAction" class="flex-1 py-1.5 font-bold text-white bg-gray-900 rounded-lg disabled:opacity-60">Confirm</button>
                                </div>
                            </form>
                        @endif
                    @endif
                </div>
            @endforeach
        </div>
    @endif
</div>
