@props([
    'title'       => config('app.name'),
    'description' => '',
    'keywords'    => '',
    'og_image'    => '',
    'og_type'     => 'website',
    'og_url'      => '',
    'site_name'   => config('app.name'),
    'schemas'     => [],
    'noindex'     => false,
])

{{-- Primary --}}
<title>{{ $title }}</title>
@if($noindex)
    <meta name="robots" content="noindex, nofollow">
@else
    <meta name="robots" content="index, follow">
@endif
<meta name="description" content="{{ $description }}">
@if($keywords)
<meta name="keywords" content="{{ $keywords }}">
@endif
<link rel="canonical" href="{{ $og_url }}">

{{-- Open Graph --}}
<meta property="og:type"        content="{{ $og_type }}">
<meta property="og:title"       content="{{ $title }}">
<meta property="og:description" content="{{ $description }}">
<meta property="og:url"         content="{{ $og_url }}">
<meta property="og:site_name"   content="{{ $site_name }}">
@if($og_image)
<meta property="og:image"       content="{{ $og_image }}">
<meta property="og:image:width" content="1200">
<meta property="og:image:height"content="630">
@endif

{{-- Twitter Card --}}
<meta name="twitter:card"        content="summary_large_image">
<meta name="twitter:title"       content="{{ $title }}">
<meta name="twitter:description" content="{{ $description }}">
@if($og_image)
<meta name="twitter:image"       content="{{ $og_image }}">
@endif

{{-- Schema Markup (JSON-LD) --}}
@foreach($schemas as $schema)
<script type="application/ld+json">
{!! json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) !!}
</script>
@endforeach
