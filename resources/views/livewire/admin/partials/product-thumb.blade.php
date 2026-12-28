{{-- Square product thumbnail with a placeholder when the image is missing or broken. Expects $product. --}}
@php $thumbUrl = $product->primary_image_url; @endphp
<span class="relative w-12 h-12 shrink-0 rounded-lg overflow-hidden border border-gray-100 bg-gray-100 flex items-center justify-center">
    <svg class="w-5 h-5 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
    @if ($thumbUrl)
        <img src="{{ $thumbUrl }}" alt="{{ $product->name }}" loading="lazy"
            onerror="this.remove()"
            class="absolute inset-0 w-full h-full object-cover">
    @endif
</span>
