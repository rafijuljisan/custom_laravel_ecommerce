@can('coupons.view')
    <div class="w-full flex flex-wrap items-center gap-1.5 pt-2 border-t border-primary-200">
        <select wire:model.live="wishCouponId" class="text-xs font-bold rounded-lg px-2 py-2 border border-gray-200 bg-white">
            <option value="">Wish card coupon…</option>
            @foreach ($this->wishCoupons as $coupon)
                <option value="{{ $coupon->id }}">{{ $coupon->name ?: $coupon->code }}</option>
            @endforeach
        </select>

        @include('livewire.admin.partials.card-print-options')

        @if ($this->wishCoupons->firstWhere('id', (int) $wishCouponId)?->isUnique())
            @include('livewire.admin.partials.card-period-options')
        @endif

        <button type="button" wire:click="printWishCards" wire:loading.attr="disabled" wire:target="printWishCards"
            class="bg-primary-600 hover:bg-primary-700 text-white px-3 py-2 rounded-lg font-bold text-xs transition">
            🎁 Print Wish Cards
        </button>
    </div>
@endcan
