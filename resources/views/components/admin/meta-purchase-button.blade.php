@props(['order', 'block' => false, 'iconOnly' => false])

@php
    $sent     = ! empty($order->fb_purchase_sent_at);
    $blocked  = ! $sent && in_array($order->status, ['cancelled', 'lost'], true);
    $risky    = ! $sent && ($order->is_flagged || $order->fraud_status === 'fraud');
    $canEdit  = (bool) auth()->user()?->can('orders.edit');
    $interact = $canEdit && ! $blocked;
    $number   = $order->order_number ?? $order->id;

    if ($iconOnly) {
        $size = 'w-full h-10 justify-center rounded-xl';
    } elseif ($block) {
        $size = 'w-full justify-center px-3 py-2.5 text-xs rounded-xl';
    } else {
        $size = 'px-2 py-1 text-[10px] rounded-lg';
    }

    if ($sent) {
        $palette = 'bg-emerald-50 text-emerald-700 border border-emerald-200' . ($interact ? ' hover:bg-emerald-100' : '');
        $label   = 'Meta ✓ · ' . $order->fb_purchase_sent_at->diffForHumans(short: true);
        $title   = 'Purchase event sent ' . $order->fb_purchase_sent_at->format('d M Y, h:i A')
                 . ($order->purchaseConfirmedBy ? ' by ' . $order->purchaseConfirmedBy->name : '')
                 . ($interact ? ' — tap to resend' : '');
        $confirm = "Re-send the Purchase event for order #{$number} to Meta?";
        $icon    = 'check_circle';
    } elseif ($blocked) {
        $palette = 'bg-gray-100 text-gray-400 border border-gray-200 cursor-not-allowed';
        $label   = 'Meta n/a';
        $title   = 'Not sent: this order is ' . $order->status . ', so no Purchase event should go to Meta.';
        $confirm = '';
        $icon    = 'block';
    } else {
        $palette = ($risky
                ? 'bg-rose-50 text-rose-700 border border-rose-300'
                : 'bg-amber-50 text-amber-800 border border-amber-300')
            . ($interact ? ($risky ? ' hover:bg-rose-100' : ' hover:bg-amber-100') : '');
        $label   = $block ? 'Confirm Purchase → Meta' : 'Confirm Meta';
        $title   = $risky
            ? 'Not sent. This order is flagged / marked fraud: confirm only if it is genuine.'
            : 'Not sent yet. Tap to confirm this is genuine and send the Purchase event to Meta.';
        $confirm = $risky
            ? "⚠️ Order #{$number} is flagged or marked as fraud.\n\nSend the Purchase event to Meta only if this order is genuine. Continue?"
            : "Confirm order #{$number} is genuine and send the Purchase event to Meta?";
        $icon    = 'campaign';
    }

    $action = $sent ? 'resendPurchase' : 'confirmPurchase';
    $target = $action . '(' . $order->id . ')';
    $dot    = $risky ? 'bg-rose-500' : 'bg-amber-500';
@endphp

@if ($interact)
    <button type="button"
        wire:click="{{ $action }}({{ $order->id }})"
        wire:confirm="{{ $confirm }}"
        wire:loading.attr="disabled" wire:target="{{ $target }}"
        title="{{ $title }}" aria-label="{{ $title }}"
        {{ $attributes->merge(['class' => "relative inline-flex items-center gap-1.5 font-bold whitespace-nowrap transition disabled:opacity-60 {$size} {$palette}"]) }}>

        @if ($iconOnly)
            <span wire:loading.remove wire:target="{{ $target }}" class="material-symbols-outlined text-[20px]">{{ $icon }}</span>
            <span wire:loading wire:target="{{ $target }}" class="material-symbols-outlined text-[20px] animate-spin">progress_activity</span>
            @unless ($sent)
                <span wire:loading.remove wire:target="{{ $target }}" class="absolute top-1.5 right-1.5 flex w-2 h-2">
                    <span class="absolute inline-flex w-full h-full rounded-full {{ $dot }} opacity-75 animate-ping"></span>
                    <span class="relative inline-flex w-2 h-2 rounded-full {{ $dot }}"></span>
                </span>
            @endunless
        @else
            @if ($sent)
                <span wire:loading.remove wire:target="{{ $target }}" class="material-symbols-outlined text-[14px]">check_circle</span>
            @else
                <span wire:loading.remove wire:target="{{ $target }}" class="relative flex w-2 h-2 shrink-0">
                    <span class="absolute inline-flex w-full h-full rounded-full {{ $dot }} opacity-75 animate-ping"></span>
                    <span class="relative inline-flex w-2 h-2 rounded-full {{ $dot }}"></span>
                </span>
            @endif
            <span wire:loading wire:target="{{ $target }}" class="material-symbols-outlined text-[14px] animate-spin">progress_activity</span>
            <span wire:loading.remove wire:target="{{ $target }}">{{ $label }}</span>
            <span wire:loading wire:target="{{ $target }}">Sending…</span>
        @endif
    </button>
@else
    <span title="{{ $title }}" aria-label="{{ $title }}"
        {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 font-bold whitespace-nowrap {$size} {$palette}"]) }}>
        @if ($iconOnly)
            <span class="material-symbols-outlined text-[20px]">{{ $icon }}</span>
        @else
            {{ $label }}
        @endif
    </span>
@endif
