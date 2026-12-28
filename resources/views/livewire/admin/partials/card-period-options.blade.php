@php($field = 'text-xs font-bold rounded-lg px-2 py-2 border border-gray-200 bg-white focus:outline-none focus:ring-2 focus:ring-primary-500')

<div class="flex flex-wrap items-center gap-2">
    <label class="text-xs font-bold text-gray-600">Valid for</label>
    <select wire:model.live="cardPeriod" class="{{ $field }}">
        <option value="coupon">Coupon’s own dates</option>
        @foreach (\App\Support\WishCard::PERIODS as $key => $title)
            <option value="{{ $key }}">{{ $title }}</option>
        @endforeach
    </select>

    @if ($cardPeriod === 'custom')
        <input type="date" wire:model="cardFrom" title="Start date" class="{{ $field }}">
        <input type="date" wire:model="cardTo" title="End date" class="{{ $field }}">
    @endif

    @error('cardFrom') <span class="text-red-500 text-xs font-bold">{{ $message }}</span> @enderror
    @error('cardTo') <span class="text-red-500 text-xs font-bold">{{ $message }}</span> @enderror
</div>
