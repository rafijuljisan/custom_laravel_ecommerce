<div class="rounded-2xl border border-gray-200 bg-gray-50 p-4 sm:p-5"
     x-data="{ size: '2x3', qty: 1,
               url(format) {
                   const qty = Math.max(1, parseInt(this.qty) || 1);
                   return '{{ route('admin.orders.blank-slips') }}?courier={{ $slipCourier }}&format=' + format + '&size=' + this.size + '&qty=' + qty;
               } }">
    <h3 class="text-sm font-bold text-gray-800">Blank courier slips</h3>
    <p class="text-xs text-gray-500 mt-1 mb-4">
        Print slips to fill in by hand. Uses your saved settings, so save any changes first.
    </p>

    <div class="flex flex-wrap items-end gap-3">
        <label class="text-xs font-bold text-gray-500">
            Size
            <select x-model="size" class="mt-1 block rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm">
                <option value="2x3">2" × 3"</option>
                <option value="3x3">3" × 3"</option>
            </select>
        </label>
        <label class="text-xs font-bold text-gray-500">
            Quantity
            <input type="number" min="1" max="50" x-model="qty" @keydown.enter.prevent
                   class="mt-1 block w-24 rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm">
        </label>
        <a :href="url('single')" target="_blank" rel="noopener"
           class="rounded-lg bg-gray-900 hover:bg-gray-800 px-4 py-2.5 text-xs font-bold text-white">🖨️ Single labels</a>
        <a :href="url('a4')" target="_blank" rel="noopener"
           class="rounded-lg border border-gray-300 bg-white hover:bg-gray-100 px-4 py-2.5 text-xs font-bold text-gray-700">📄 A4 sheets</a>
    </div>

    <p class="text-[11px] text-gray-400 mt-2">
        Quantity means labels for single printing (up to 50) and full pages for A4 (up to 10).
    </p>
</div>
