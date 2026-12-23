<div>
    <label for="{{ $model }}" class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">{{ $label }}</label>
    <input id="{{ $model }}" type="{{ $type }}" wire:model="{{ $model }}"
           autocomplete="{{ $type === 'password' ? 'new-password' : 'off' }}"
           class="w-full rounded-xl border border-gray-200 bg-white px-4 py-3 text-sm focus:outline-none focus:ring-2 {{ $ring }}">
    @error($model) <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
</div>
