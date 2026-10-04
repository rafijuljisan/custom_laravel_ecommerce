{{--
    SEO / Open Graph / Twitter head tags.
    Expects in scope: $seo, $title, $description, $storeName, $storeSlogan, $storeLogo
    (same logic as the classic layout, extracted so new layouts don't duplicate it).
--}}
@php
    $seoTitle       = ($seo['title'] ?? null) ?: ($title ?? ($storeName . ($storeSlogan ? ' - ' . $storeSlogan : '')));
    $seoDescription = ($seo['description'] ?? null)
                        ?: ($description
                        ?? (\App\Models\Setting::get('seo_default_description')
                            ?: ($storeName . ($storeSlogan ? ' — ' . $storeSlogan : '') . '. Quality products with fast delivery across Bangladesh.')));

    $seoOgImage = $seo['og_image'] ?? null;
    if ($seoOgImage && \Illuminate\Support\Str::contains($seoOgImage, 'images/og-default.jpg')) {
        $seoOgImage = null;
    }
    $seoOgImage   = $seoOgImage ?: (\App\Models\Setting::get('seo_default_og_image') ?: ($storeLogo ?: null));
    $seoOgType    = $seo['og_type']   ?? 'website';
    $seoCanonical = $seo['og_url']    ?? url()->current();
    $seoKeywords  = $seo['keywords']  ?? '';
    $seoSiteName  = $seo['site_name'] ?? $storeName;

    if ($seoOgImage && ! \Illuminate\Support\Str::startsWith($seoOgImage, ['http://', 'https://'])) {
        $seoOgImage = \Illuminate\Support\Str::startsWith($seoOgImage, '/')
            ? url($seoOgImage)
            : url(\Illuminate\Support\Facades\Storage::url($seoOgImage));
    }

    $seoTitle       = trim(strip_tags((string) $seoTitle));
    $seoDescription = \Illuminate\Support\Str::limit(
        trim(preg_replace('/\s+/u', ' ', strip_tags((string) $seoDescription))),
        200
    );
@endphp

<title>{{ $seoTitle }}</title>
<meta name="description" content="{{ $seoDescription }}">
@if (! empty($seoKeywords))
    <meta name="keywords" content="{{ is_array($seoKeywords) ? implode(', ', $seoKeywords) : $seoKeywords }}">
@endif
<link rel="canonical" href="{{ $seoCanonical }}">

<meta property="og:locale" content="{{ str_replace('-', '_', app()->getLocale()) }}">
<meta property="og:type" content="{{ $seoOgType }}">
<meta property="og:site_name" content="{{ $seoSiteName }}">
<meta property="og:title" content="{{ $seoTitle }}">
<meta property="og:description" content="{{ $seoDescription }}">
<meta property="og:url" content="{{ $seoCanonical }}">

<meta name="twitter:card" content="{{ $seoOgImage ? 'summary_large_image' : 'summary' }}">
<meta name="twitter:title" content="{{ $seoTitle }}">
<meta name="twitter:description" content="{{ $seoDescription }}">

@if ($seoOgImage)
    <meta property="og:image" content="{{ $seoOgImage }}">
    <meta property="og:image:secure_url" content="{{ $seoOgImage }}">
    <meta property="og:image:alt" content="{{ $seoTitle }}">
    <meta name="twitter:image" content="{{ $seoOgImage }}">
@endif

@foreach (($seo['schemas'] ?? []) as $schema)
    <script type="application/ld+json">{!! is_string($schema) ? $schema : json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endforeach
