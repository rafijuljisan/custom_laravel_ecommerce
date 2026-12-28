@php($select = 'text-xs font-bold rounded-lg px-2 py-2 border border-gray-200 bg-white focus:outline-none focus:ring-2 focus:ring-primary-500')

<select wire:model.live="cardSize" class="{{ $select }}">
    @foreach (\App\Support\WishCard::SIZES as $key => $size)
        <option value="{{ $key }}">{{ $size[0] }}</option>
    @endforeach
</select>

@if ($cardSize === 'custom')
    <input type="number" wire:model="cardWidth" min="45" max="200" title="Width (mm)" class="{{ $select }} w-20">
    <input type="number" wire:model="cardHeight" min="45" max="280" title="Height (mm)" class="{{ $select }} w-20">
@endif

<select wire:model="cardLayout" class="{{ $select }}">
    <option value="a4">A4 sheet (many cards)</option>
    <option value="single">One card per page</option>
</select>

<select wire:model="cardMode" class="{{ $select }}">
    <option value="color">Colour</option>
    <option value="bw">Black &amp; white</option>
</select>

<select wire:model="cardTheme" class="{{ $select }}">
    @foreach (\App\Support\WishCard::THEMES as $key => $theme)
        <option value="{{ $key }}">{{ $theme[0] }}</option>
    @endforeach
</select>

<select wire:model="cardBackground" class="{{ $select }}">
    <option value="">Theme gradient</option>
    @foreach ($this->cardBackgrounds as $background)
        <option value="{{ $background->id }}">{{ $background->name }}</option>
    @endforeach
</select>

<select wire:model="cardStyle" class="{{ $select }}">
    @foreach (\App\Support\WishCard::STYLES as $key => $label)
        <option value="{{ $key }}">{{ $label }}</option>
    @endforeach
</select>

<select wire:model="cardTextSize" class="{{ $select }}">
    @foreach (\App\Support\WishCard::TEXT_SIZES as $key => $textSize)
        <option value="{{ $key }}">{{ $textSize[0] }}</option>
    @endforeach
</select>

<label class="inline-flex items-center gap-1.5 text-xs font-bold text-gray-600">
    <input type="checkbox" wire:model="cardBanglaDigits" class="rounded border-gray-300"> বাংলা সংখ্যা
</label>
