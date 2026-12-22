{{-- resources/views/landing/ocean-body-mist.blade.php --}}
<!DOCTYPE html>
<html lang="bn">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Ocean Body Mist — ঘামের দুর্গন্ধ নিয়ন্ত্রণে মিনারেল বডি মিস্ট কম্বো</title>
<meta name="description" content="পারফিউম মেরেও গায়ের গন্ধ যায় না? পটাশিয়াম অ্যালাম মিনারেল বেসে তৈরি Ocean Body Mist বগল, পা ও শরীরের দুর্গন্ধ নিয়ন্ত্রণে সহায়ক। Blue Breeze + Pink Blossom কম্বো — ক্যাশ অন ডেলিভারি।">
<meta property="og:title" content="Ocean Body Mist — Fresh · Dry · Confident">
<meta property="og:description" content="পটাশিয়াম অ্যালাম মিনারেল বেসড বডি মিস্ট কম্বো — মাত্র ৳{{ number_format($product->effective_price, 0) }}">
@php
    // Social share image = first gallery image (absolute URL required by crawlers)
    $ogImage = $images[0] ?? ($product->getFirstMediaUrl('images') ?: null);
    if ($ogImage && ! \Illuminate\Support\Str::startsWith($ogImage, ['http://', 'https://'])) {
        $ogImage = url($ogImage);
    }
@endphp
<meta property="og:type" content="product">
<meta property="og:url" content="{{ url()->current() }}">
<meta property="og:site_name" content="{{ \App\Models\Setting::get('store_name', 'ShopBD') }}">
@if($ogImage)
<meta property="og:image" content="{{ $ogImage }}">
<meta property="og:image:secure_url" content="{{ $ogImage }}">
<meta property="og:image:alt" content="{{ $product->name }}">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="Ocean Body Mist — Fresh · Dry · Confident">
<meta name="twitter:image" content="{{ $ogImage }}">
@endif
<meta name="robots" content="index, follow">
@php
    $storeFaviconPath = \App\Models\Setting::get('store_favicon');
    $storeFavicon     = $storeFaviconPath ? \Illuminate\Support\Facades\Storage::disk('public')->url($storeFaviconPath) : null;
@endphp
<link rel="icon" href="{{ $storeFavicon ?: '/favicon.ico' }}">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Bengali:wght@400;500;600;700;800&display=swap" rel="stylesheet">

@php
    $storeName      = \App\Models\Setting::get('store_name', 'ShopBD');
    $storeLogoPath  = \App\Models\Setting::get('store_logo');
    $storeLogo      = $storeLogoPath ? \Illuminate\Support\Facades\Storage::disk('public')->url($storeLogoPath) : null;
    $whatsapp        = \App\Models\Setting::get('whatsapp');
    $whatsappDisplay = $whatsapp ? trim($whatsapp) : null;
    $whatsappDigits  = $whatsapp ? preg_replace('/[^0-9]/', '', $whatsapp) : null;
    // wa.me requires the international format: 01XXXXXXXXX -> 8801XXXXXXXXX
    if ($whatsappDigits && preg_match('/^01\d{9}$/', $whatsappDigits)) {
        $whatsappDigits = '88' . $whatsappDigits;
    }

    // ── Price is LIVE from the product row — update it in Admin → Products ──
    $price    = $product->effective_price;
    $original = $product->discount_price ? $product->base_price : null;
    $off      = ($original && $original > $price) ? round((($original - $price) / $original) * 100) : 0;

    // 1 order unit = 1 combo = Blue Breeze 100ml + Pink Blossom 100ml
    $pcsPerCombo = 2;

    // ── Dynamic checkout field flags (from OceanBodyMistLandingController) ──
    $fieldEmailVisible    = $fieldEmailVisible    ?? true;
    $fieldEmailRequired   = $fieldEmailRequired   ?? false;
    $fieldPhoneVisible    = $fieldPhoneVisible    ?? true;
    $fieldPhoneRequired   = $fieldPhoneRequired   ?? true;
    $fieldAddressVisible  = $fieldAddressVisible  ?? true;
    $fieldAddressRequired = $fieldAddressRequired ?? true;
    $fieldCityVisible     = $fieldCityVisible     ?? true;
    $fieldCityRequired    = $fieldCityRequired    ?? true;
    $fieldPostalVisible   = $fieldPostalVisible   ?? true;
    $fieldPostalRequired  = $fieldPostalRequired  ?? false;
    $fieldNotesVisible    = $fieldNotesVisible    ?? true;
    $fieldZoneVisible     = $fieldZoneVisible     ?? true;
    $fieldZoneRequired    = $fieldZoneRequired    ?? true;

    // Single-product page — "all cart items free-shipping" is this product's own flag.
    $productFreeShipping  = (bool) $product->is_free_shipping;
@endphp

<script>
!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?
n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;
n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;
t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,
document,'script','https://connect.facebook.net/en_US/fbevents.js');
fbq('init', '{{ \App\Models\Setting::get('facebook_pixel_id') }}');
fbq('track', 'PageView');
fbq('track', 'ViewContent', {
    content_ids: ['{{ $product->id }}'],
    content_type: 'product',
    value: {{ $price }},
    currency: 'BDT'
}, { eventID: '{{ $viewContentEventId }}' });
</script>

{{-- TikTok Pixel: does nothing until a Pixel ID is saved in Admin → Settings --}}
<x-tiktok-pixel />
<script>
ttqTrack('ViewContent', { content_ids: ['{{ $product->id }}'], content_type: 'product', value: {{ $price }}, currency: 'BDT' }, '{{ $viewContentEventId }}');
</script>

<style>
:root {
  /* Theme: deep sea teal + brushed bronze on pearl, terracotta reserved for actions */
  --navy: #0b2a2f;
  --navy-dark: #061a1e;
  --blue: #a8743a;           /* bronze accent (labels, numbers, focus) */
  --blue-soft: #f1f6f4;
  --blue-mid: #cfe0dc;
  --pink: #c2562b;           /* CTA terracotta: buttons, badge, small accents */
  --pink-dark: #9e421e;
  --pink-soft: #fbece4;
  --sky: #2f6f9f;            /* Blue Breeze variant only */
  --sky-soft: #ebf3f9;
  --rose: #a63d63;           /* Pink Blossom variant only */
  --rose-soft: #f8edf1;
  --gold: #c9954a;
  --ink: #0c1a1d;
  --text: #2b3a3d;
  --muted: #5f7073;
  --line: #dde5e2;
  --bg-alt: #f6f9f7;
  --r: 4px;
  --font: 'Noto Sans Bengali', sans-serif;
  --accent-line: linear-gradient(90deg, #a8743a, #e3bd7f 50%, #a8743a);
}
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
html { scroll-behavior: smooth; font-size: 17px; }
@media (min-width: 768px) { html { font-size: 18px; } }
body { background: #fff; color: var(--ink); font-family: var(--font); font-size: 1rem; line-height: 1.7; overflow-x: hidden; -webkit-font-smoothing: antialiased; padding-bottom: 76px; counter-reset: sec; }
img { max-width: 100%; display: block; }
a { color: inherit; text-decoration: none; }
button, input, select, textarea { font-family: inherit; }
.container { max-width: 1060px; margin: 0 auto; padding: 0 16px; }

.reveal { opacity: 0; transform: translateY(8px); transition: opacity .4s ease, transform .4s ease; }
.reveal.visible { opacity: 1; transform: none; }

/* ── Topbar + Nav ── */
.topbar { background: var(--navy); color: #fff; text-align: center; font-size: .82rem; font-weight: 600; padding: .45rem 1rem; letter-spacing: .01em; }
.topbar::after { content: ''; display: block; height: 3px; background: var(--accent-line); margin: .45rem -1rem -.45rem; }
.nav-wrapper { position: sticky; top: 0; z-index: 200; background: #fff; border-bottom: 1px solid var(--line); }
.nav { max-width: 1060px; margin: 0 auto; padding: 8px 16px; display: flex; align-items: center; justify-content: space-between; gap: .6rem; }
.nav-logo img { height: 32px; max-width: 150px; width: auto; object-fit: contain; }
.nav-logo-text { font-weight: 800; font-size: 1.1rem; color: var(--navy); }
.nav-actions { display: flex; align-items: center; gap: .5rem; }
.wa-btn { display: inline-flex; align-items: center; gap: .4rem; font-size: .85rem; font-weight: 700; color: #166534; border: 1px solid #bbf7d0; background: #f0fdf4; padding: .42rem .75rem .42rem .5rem; border-radius: var(--r); white-space: nowrap; line-height: 1; }
.wa-btn .wa-ico { width: 22px; height: 22px; flex-shrink: 0; fill: #25d366; }
.nav-order { font-size: .88rem; font-weight: 700; color: #fff; background: var(--pink); padding: .55rem 1rem; border-radius: var(--r); border: none; cursor: pointer; white-space: nowrap; }
.nav-order:hover { background: var(--pink-dark); }
@media (max-width: 520px) {
  .nav { padding: 8px 10px; }
  .wa-btn { font-size: .78rem; padding: .4rem .55rem .4rem .4rem; }
  .wa-btn .wa-ico { width: 20px; height: 20px; }
  .nav-order { font-size: .82rem; padding: .5rem .7rem; }
  .nav-logo img { height: 26px; max-width: 90px; }
}

/* ── Hero ── */
.hero { padding: 18px 0 0; background: linear-gradient(180deg, var(--blue-soft) 0%, #fff 60%); }
.hero-grid { display: grid; grid-template-columns: minmax(0, 1fr); gap: 20px; align-items: start; }
.hero-media { min-width: 0; }

/* gallery */
.gallery-carousel { position: relative; width: 100%; max-width: 540px; margin: 0 auto; }
.gallery-track { display: flex; overflow-x: auto; scroll-snap-type: x mandatory; border: 1px solid var(--navy); background: #fff; scrollbar-width: none; -ms-overflow-style: none; border-radius: var(--r); box-shadow: 6px 6px 0 var(--blue-mid); }
.gallery-track::-webkit-scrollbar { display: none; }
.gallery-slide { flex: 0 0 100%; scroll-snap-align: start; aspect-ratio: 1/1; background: var(--bg-alt); }
.gallery-slide img { width: 100%; height: 100%; object-fit: cover; }
.badge-discount { position: absolute; top: 0; left: 0; background: var(--pink); color: #fff; font-size: .9rem; font-weight: 800; padding: .35rem .8rem; border-radius: var(--r) 0 var(--r) 0; z-index: 3; }
.gallery-nav { position: absolute; top: 50%; transform: translateY(-50%); width: 38px; height: 38px; border: 1px solid var(--line); cursor: pointer; background: rgba(255,255,255,.95); color: var(--navy); font-size: 1.4rem; font-weight: 700; display: flex; align-items: center; justify-content: center; z-index: 3; border-radius: var(--r); transition: background .2s, color .2s; }
.gallery-nav:hover { background: var(--navy); color: #fff; }
.gallery-nav.prev { left: 8px; } .gallery-nav.next { right: 8px; }
.gallery-count { position: absolute; right: 10px; bottom: 10px; z-index: 3; background: rgba(16,27,46,.8); color: #fff; font-size: .8rem; font-weight: 700; letter-spacing: .05em; padding: .15rem .6rem; border-radius: 2px; font-variant-numeric: tabular-nums; }
.gallery-thumbs { position: relative; display: flex; gap: 8px; overflow-x: auto; max-width: 540px; margin: 18px auto 0; padding: 2px 2px 6px; scrollbar-width: thin; }
.gallery-thumb { flex: 0 0 58px; height: 58px; padding: 0; border: 2px solid var(--line); background: #fff; border-radius: var(--r); overflow: hidden; cursor: pointer; opacity: .6; transition: opacity .2s, border-color .2s, transform .2s; }
.gallery-thumb img { width: 100%; height: 100%; object-fit: cover; }
.gallery-thumb:hover { opacity: 1; transform: translateY(-2px); }
.gallery-thumb.active { opacity: 1; border-color: var(--navy); }

/* info column */
.hero-info { display: flex; flex-direction: column; gap: 14px; min-width: 0; }
.hero-kicker { display: flex; flex-wrap: wrap; align-items: center; row-gap: 4px; font-size: .8rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; line-height: 1.5; color: var(--blue); }
.hero-kicker span:first-child { color: var(--navy); }
.hero-kicker span + span::before { content: ''; display: inline-block; width: 5px; height: 5px; margin: 0 .65rem; background: currentColor; opacity: .7; transform: rotate(45deg); vertical-align: middle; }
.hero-headline { font-size: clamp(1.55rem, 5.2vw, 1.95rem); font-weight: 800; line-height: 1.42; color: var(--navy); text-wrap: balance; }
.hero-headline span { color: var(--pink); }
.hero-sub { font-size: 1.02rem; color: var(--text); }

/* Label strip — echoes "FRESH · DRY · CONFIDENT" on the box */
.label-strip { position: relative; display: grid; grid-template-columns: repeat(3, 1fr); border: 1px solid var(--navy); border-radius: var(--r); background: #fff; }
.label-strip::after { content: ''; position: absolute; left: -1px; right: -1px; bottom: -1px; height: 3px; background: var(--accent-line); }
.label-strip div { text-align: center; padding: .65rem .25rem .7rem; font-size: .9rem; font-weight: 800; color: var(--navy); letter-spacing: .12em; text-transform: uppercase; }
.label-strip div + div { border-left: 1px solid var(--line); }

.hero-points { list-style: none; display: flex; flex-direction: column; gap: 8px; font-size: .98rem; color: var(--text); }
.hero-points li { display: flex; gap: 10px; align-items: flex-start; }
.hero-points li::before { content: ''; flex: 0 0 9px; height: 9px; margin-top: .6em; background: var(--pink); transform: rotate(45deg) scale(.8); }
.hero-points b { color: var(--ink); }

.price-card { position: relative; border: 1px solid var(--line); border-radius: var(--r); padding: 14px 16px 12px 22px; background: #fff; overflow: hidden; }
.price-card::before { content: ''; position: absolute; left: 0; top: 0; bottom: 0; width: 5px; background: linear-gradient(180deg, #d6b46a, var(--blue)); }
.price-top { font-size: .88rem; font-weight: 700; color: var(--muted); margin-bottom: 2px; }
.price-row { display: flex; align-items: baseline; gap: 12px; flex-wrap: wrap; }
.price-now { font-size: 2.5rem; font-weight: 800; color: var(--navy); line-height: 1.15; }
.price-old { font-size: 1.1rem; color: #8a98ad; text-decoration: line-through; font-weight: 600; }
.price-save { font-size: .86rem; font-weight: 800; color: var(--pink-dark); background: var(--pink-soft); padding: .2rem .6rem; border-radius: 2px; }
.price-note { font-size: .88rem; color: var(--muted); margin-top: 8px; padding-top: 8px; border-top: 1px dashed var(--line); }

/* CTA */
.cta-btn { position: relative; overflow: hidden; display: flex; flex-direction: column; align-items: center; justify-content: center; width: 100%; background: var(--pink); color: #fff; font-weight: 800; padding: .95rem 1.2rem; border-radius: var(--r); font-size: 1.1rem; border: none; cursor: pointer; transition: background .2s, transform .15s; box-shadow: 0 3px 0 var(--pink-dark); }
.cta-btn small { font-size: .84rem; font-weight: 500; opacity: .95; margin-top: 1px; }
.cta-btn:hover { background: var(--pink-dark); }
.cta-btn:active { transform: translateY(2px); box-shadow: 0 1px 0 var(--pink-dark); }
.cta-btn::after { content: ''; position: absolute; top: 0; bottom: 0; left: -40%; width: 30%; background: linear-gradient(100deg, transparent, rgba(255,255,255,.28), transparent); transform: skewX(-20deg); animation: ctaShine 4.5s ease-in-out infinite; pointer-events: none; }
@keyframes ctaShine { 0%, 60% { left: -40%; } 100% { left: 130%; } }
.cta-wrap { max-width: 460px; width: 100%; }
.hero-info .cta-wrap { max-width: none; }

/* entrance: hero text fades up in sequence */
@keyframes heroRise { from { opacity: 0; transform: translateY(14px); } to { opacity: 1; transform: none; } }
.hero-info > * { animation: heroRise .6s ease both; }
.hero-info > *:nth-child(1) { animation-delay: .05s; }
.hero-info > *:nth-child(2) { animation-delay: .12s; }
.hero-info > *:nth-child(3) { animation-delay: .19s; }
.hero-info > *:nth-child(4) { animation-delay: .26s; }
.hero-info > *:nth-child(5) { animation-delay: .33s; }
.hero-info > *:nth-child(6) { animation-delay: .40s; }
.hero-info > *:nth-child(7) { animation-delay: .47s; }

@media (prefers-reduced-motion: reduce) {
  .hero-info > * { animation: none; }
  .cta-btn::after { animation: none; display: none; }
}

/* Small wave line under the hero — echoes the ocean curves on the label */
.hero::after { content: ''; display: block; height: 14px; margin-top: 26px; background: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='64' height='14' viewBox='0 0 64 14'%3E%3Cpath d='M0 7 Q16 0 32 7 T64 7' fill='none' stroke='%23a8743a' stroke-width='1.6' stroke-opacity='.6'/%3E%3Cpath d='M0 10 Q16 3 32 10 T64 10' fill='none' stroke='%230b2a2f' stroke-width='1.2' stroke-opacity='.3'/%3E%3C/svg%3E") repeat-x center / 64px 14px; }

@media (max-width: 520px) {
  .gallery-thumb { flex-basis: 52px; height: 52px; }
  .gallery-nav { width: 34px; height: 34px; }
}

@media (min-width: 900px) {
  .hero { padding: 34px 0 0; }
  .hero-grid { grid-template-columns: minmax(0, .95fr) minmax(0, 1.05fr); gap: 48px; }
  .hero-media { position: sticky; top: 80px; }
  .gallery-carousel, .gallery-thumbs { margin-left: 0; margin-right: 0; }
  .hero-headline { font-size: 1.95rem; }
  .hero::after { margin-top: 40px; }
}

/* ── Section commons ── */
.section { padding: clamp(32px, 5vw, 54px) 0; }
.section-alt { background: var(--bg-alt); }
.section-head { max-width: 680px; margin: 0 0 22px; counter-increment: sec; }
.section-head::before { content: "০" counter(sec, bengali); display: block; width: fit-content; font-size: .95rem; font-weight: 800; color: var(--blue); letter-spacing: .12em; padding-bottom: 3px; margin-bottom: 8px; border-bottom: 3px solid; border-image: var(--accent-line) 1; }
.section-title { font-size: clamp(1.4rem, 3.8vw, 1.9rem); font-weight: 800; line-height: 1.4; color: var(--navy); }
.section-sub { font-size: 1rem; color: var(--muted); margin-top: 6px; }

/* ── Problems (relatable situations) ── */
.prob-grid { display: grid; grid-template-columns: 1fr; gap: 12px; }
.prob-card { position: relative; overflow: hidden; background: #fff; border: 1px solid var(--line); border-radius: var(--r); padding: 18px 18px 16px; }
.prob-card::before { content: '“'; position: absolute; top: -4px; right: 14px; font-family: Georgia, serif; font-size: 3.8rem; font-weight: 800; line-height: 1; color: var(--blue-mid); }
.prob-say { font-weight: 800; font-size: 1.08rem; line-height: 1.55; color: var(--navy); padding-right: 30px; }
.prob-desc { font-size: .95rem; color: var(--text); margin-top: 6px; }
.prob-end { margin-top: 20px; text-align: center; font-weight: 800; font-size: 1.1rem; line-height: 1.6; color: var(--navy); }
.prob-end span { color: var(--pink); }
@media (min-width: 640px) { .prob-grid { grid-template-columns: 1fr 1fr; } }

/* ── Perfume vs Ocean comparison ── */
.vs-grid { display: grid; grid-template-columns: 1fr; gap: 14px; }
.vs-col { position: relative; overflow: hidden; background: #fff; border: 1px solid var(--line); border-radius: var(--r); padding: 20px 18px; }
.vs-col h3 { font-size: 1.15rem; font-weight: 800; color: var(--navy); margin-bottom: 4px; }
.vs-tag { font-size: .8rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: var(--muted); margin-bottom: 12px; }
.vs-col ul { list-style: none; display: flex; flex-direction: column; gap: 10px; }
.vs-col li { display: flex; gap: 10px; align-items: flex-start; font-size: .98rem; line-height: 1.6; color: var(--text); }
.vs-col li::before { content: '✕'; flex: 0 0 18px; font-weight: 800; color: #b42318; }
.vs-col.good { background: var(--navy); border-color: var(--navy); box-shadow: 6px 6px 0 var(--blue-mid); }
.vs-col.good::before { content: ''; position: absolute; left: 0; right: 0; top: 0; height: 4px; background: var(--accent-line); }
.vs-col.good h3 { color: #fff; }
.vs-col.good .vs-tag { color: var(--blue-mid); }
.vs-col.good li { color: rgba(255,255,255,.9); }
.vs-col.good li::before { content: '✓'; color: #7be0b5; }
.vs-note { margin-top: 16px; font-size: .9rem; color: var(--muted); text-align: center; }
@media (min-width: 720px) { .vs-grid { grid-template-columns: 1fr 1fr; gap: 20px; } }

/* ── Fragrances ── */
.frag-grid { display: grid; grid-template-columns: 1fr; gap: 14px; }
.frag-card { border: 1px solid var(--line); border-radius: var(--r); padding: 16px 18px; background: #fff; }
.frag-card.blue { border-left: 5px solid var(--sky); background: linear-gradient(90deg, var(--sky-soft), #fff 65%); }
.frag-card.pink { border-left: 5px solid var(--rose); background: linear-gradient(90deg, var(--rose-soft), #fff 65%); }
.frag-name { font-weight: 800; font-size: 1.3rem; line-height: 1.3; }
.frag-card.blue .frag-name { color: var(--sky); }
.frag-card.pink .frag-name { color: var(--rose); }
.frag-meta { font-size: .84rem; font-weight: 700; color: var(--muted); letter-spacing: .05em; text-transform: uppercase; margin-top: 2px; }
.frag-desc { font-size: .98rem; color: var(--text); margin-top: 6px; }
.frag-foot { margin-top: 12px; font-size: .95rem; font-weight: 700; color: var(--navy); }
@media (min-width: 640px) { .frag-grid { grid-template-columns: 1fr 1fr; } }

/* ── Benefits ── */
.benefit-list { display: grid; grid-template-columns: 1fr; gap: 0; border: 1px solid var(--line); border-radius: var(--r); background: #fff; }
.benefit { display: flex; gap: 16px; padding: 16px 18px; border-bottom: 1px solid var(--line); align-items: flex-start; }
.benefit:last-child { border-bottom: none; }
.benefit-no { flex: 0 0 auto; font-size: 2rem; font-weight: 800; line-height: 1; min-width: 44px; color: transparent; -webkit-text-stroke: 1.2px var(--blue); }
.benefit-title { font-weight: 800; font-size: 1.05rem; color: var(--ink); line-height: 1.5; }
.benefit-desc { font-size: .95rem; color: var(--text); margin-top: 2px; }
@media (min-width: 760px) {
  .benefit-list { grid-template-columns: 1fr 1fr; }
  .benefit { border-right: 1px solid var(--line); }
  .benefit:nth-child(even) { border-right: none; }
  .benefit:last-child { grid-column: 1 / -1; border-right: none; }
  .benefit:nth-last-child(2):nth-child(odd) { border-bottom: none; }
}

/* ── Where to use ── */
.use-grid { display: grid; grid-template-columns: 1fr; gap: 12px; }
.use-card { position: relative; border: 1px solid var(--line); border-radius: var(--r); padding: 18px 18px 16px; background: #fff; }
.use-card::before { content: ''; position: absolute; left: -1px; right: -1px; top: -1px; height: 4px; background: var(--accent-line); border-radius: var(--r) var(--r) 0 0; }
.use-title { font-weight: 800; font-size: 1.15rem; color: var(--navy); }
.use-en { font-size: .8rem; font-weight: 700; color: var(--muted); letter-spacing: .08em; text-transform: uppercase; margin-bottom: 2px; }
.use-desc { font-size: .95rem; color: var(--text); margin-top: 4px; }
@media (min-width: 720px) { .use-grid { grid-template-columns: repeat(3, 1fr); } }

/* ── Steps: animated timeline ── */
.steps { display: grid; grid-template-columns: 1fr; gap: 0; counter-reset: s; position: relative; }
.step { position: relative; display: flex; gap: 16px; align-items: flex-start; padding-bottom: 22px; counter-increment: s; }
.step:last-child { padding-bottom: 0; }

/* connector line to the next step: grey track + gradient fill that draws in */
.step::before,
.step::after { content: ''; position: absolute; left: 25px; top: 54px; bottom: -2px; width: 2px; }
.step::before { background: var(--line); }
.step::after { background: linear-gradient(180deg, var(--navy), var(--blue)); transform: scaleY(0); transform-origin: top; transition: transform .6s ease .15s; }
.step.on::after { transform: scaleY(1); }
.step:last-child::before,
.step:last-child::after { display: none; }

/* numbered badge */
.step-badge { position: relative; z-index: 1; flex: 0 0 52px; height: 52px; display: flex; align-items: center; justify-content: center; background: #fff; border: 2px solid var(--navy); border-radius: var(--r); color: var(--navy); font-weight: 800; font-size: 1.15rem; letter-spacing: .04em; transition: background .35s ease, color .35s ease, box-shadow .35s ease, border-color .35s ease; }
.step-badge::before { content: "০" counter(s, bengali); }
.step.on .step-badge { background: var(--navy); color: #fff; box-shadow: 4px 4px 0 var(--blue-mid); }
.step:last-child.on .step-badge { background: var(--pink); border-color: var(--pink); box-shadow: 4px 4px 0 var(--pink-soft); }

/* card */
.step-body { position: relative; flex: 1; background: #fff; border: 1px solid var(--line); border-radius: var(--r); padding: 14px 16px 15px; overflow: hidden; transition: transform .3s ease, box-shadow .3s ease, border-color .3s ease; }
.step-body::before { content: ''; position: absolute; left: 0; right: 0; top: 0; height: 3px; background: var(--accent-line); transform: scaleX(0); transform-origin: left; transition: transform .4s ease; }
.step-body:hover { transform: translateY(-3px); border-color: var(--navy); box-shadow: 0 10px 22px rgba(15,23,42,.08); }
.step-body:hover::before { transform: scaleX(1); }
.step-title { font-size: 1.15rem; font-weight: 800; color: var(--navy); line-height: 1.45; }
.step-text { font-size: .98rem; color: var(--text); margin-top: 3px; }

/* hidden-until-scrolled state only applies once JS has tagged the list as .live */
.steps.live .step-body { opacity: 0; transform: translateY(14px); }
.steps.live .step.on .step-body { opacity: 1; transform: none; transition: opacity .5s ease, transform .5s ease, box-shadow .3s ease, border-color .3s ease; }
.steps.live .step.on .step-body:hover { transform: translateY(-3px); }

@media (min-width: 760px) {
  .steps { grid-template-columns: repeat(4, 1fr); gap: 16px; }
  .step { flex-direction: column; gap: 14px; padding-bottom: 0; }
  .step-body { width: 100%; flex: 1; }
  .step::before,
  .step::after { left: 60px; top: 25px; bottom: auto; width: calc(100% - 52px); height: 2px; }
  .step::after { transform: scaleX(0); transform-origin: left; }
  .step.on::after { transform: scaleX(1); }
}

@media (prefers-reduced-motion: reduce) {
  .step::after, .step-badge, .step-body, .step-body::before { transition: none; }
  .steps.live .step-body { opacity: 1; transform: none; }
}

/* ── Ingredients + caution ── */
.info-grid { display: grid; grid-template-columns: 1fr; gap: 16px; align-items: stretch; }
@media (min-width: 820px) { .info-grid { grid-template-columns: 1fr 1.15fr; gap: 20px; } }

/* Ingredient panel (dark) */
.ing-panel { position: relative; overflow: hidden; background: var(--navy); color: #fff; border-radius: var(--r); padding: 24px 22px 22px; display: flex; flex-direction: column; box-shadow: 6px 6px 0 var(--blue-mid); }
.ing-panel::before { content: ''; position: absolute; left: 0; right: 0; top: 0; height: 4px; background: var(--accent-line); }
.ing-panel::after { content: ''; position: absolute; right: -70px; bottom: -70px; width: 240px; height: 240px; border-radius: 50%; background: repeating-radial-gradient(circle, transparent 0 22px, rgba(255,255,255,.07) 22px 23px); pointer-events: none; }
.ing-panel > * { position: relative; z-index: 1; }
.ing-label { font-size: .8rem; font-weight: 700; letter-spacing: .16em; text-transform: uppercase; color: var(--blue-mid); }
.ing-name { font-size: clamp(1.7rem, 5vw, 2.1rem); font-weight: 800; line-height: 1.25; margin-top: 8px; }
.ing-sub { font-size: .92rem; font-weight: 600; color: rgba(255,255,255,.7); letter-spacing: .02em; margin-top: 2px; padding-bottom: 14px; margin-bottom: 14px; border-bottom: 1px solid rgba(255,255,255,.18); }
.ing-text { font-size: 1rem; line-height: 1.8; color: rgba(255,255,255,.88); flex: 1; }
.ing-tags { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 18px; }
.ing-tags span { font-size: .8rem; font-weight: 700; letter-spacing: .04em; padding: .3rem .65rem; border: 1px solid rgba(255,255,255,.3); border-radius: 2px; color: #fff; }

/* Caution panel (light, own warning palette so it stays readable on any theme) */
.warn-panel { --warn: #b45309; --warn-soft: #fff7ed; --bad: #b42318; --bad-soft: #fef3f2; --good: #15803d; --good-soft: #f0fdf4;
  position: relative; overflow: hidden; background: #fff; border: 1px solid var(--line); border-radius: var(--r); padding: 0 0 6px; }
.warn-panel::before { content: ''; display: block; height: 8px; background: repeating-linear-gradient(135deg, var(--warn) 0 10px, #fbbf24 10px 20px); }
.warn-head { display: flex; align-items: center; gap: 14px; padding: 16px 20px 14px; border-bottom: 1px solid var(--line); background: var(--warn-soft); }
.warn-badge { flex: 0 0 44px; height: 44px; display: flex; align-items: center; justify-content: center; background: var(--warn); color: #fff; font-size: 1.6rem; font-weight: 800; border-radius: var(--r); }
.warn-title { font-size: 1.25rem; font-weight: 800; color: var(--navy); line-height: 1.3; }
.warn-sub { font-size: .88rem; color: var(--muted); font-weight: 600; }
.warn-list { list-style: none; display: flex; flex-direction: column; }
.warn-item { display: flex; gap: 14px; align-items: flex-start; padding: 13px 20px; border-bottom: 1px solid var(--line); font-size: 1rem; line-height: 1.65; color: var(--text); transition: background .25s ease; }
.warn-item:last-child { border-bottom: none; }
.warn-item:hover { background: var(--bg-alt); }
.warn-item b { color: var(--ink); }
.warn-mark { flex: 0 0 28px; height: 28px; margin-top: 1px; display: flex; align-items: center; justify-content: center; font-size: .95rem; font-weight: 800; border-radius: 50%; }
.warn-item.info .warn-mark { background: var(--blue-soft); color: var(--navy); border: 1.5px solid var(--navy); font-style: italic; font-family: Georgia, serif; }
.warn-item.no   .warn-mark { background: var(--bad-soft); color: var(--bad); border: 1.5px solid var(--bad); }
.warn-item.do   .warn-mark { background: var(--good-soft); color: var(--good); border: 1.5px solid var(--good); }

/* rows slide in one after another once the grid is revealed */
.info-grid .warn-item { opacity: 0; transform: translateX(14px); }
.info-grid.visible .warn-item { opacity: 1; transform: none; transition: opacity .45s ease, transform .45s ease, background .25s ease; }
.info-grid.visible .warn-item:nth-child(1) { transition-delay: .15s, .15s, 0s; }
.info-grid.visible .warn-item:nth-child(2) { transition-delay: .25s, .25s, 0s; }
.info-grid.visible .warn-item:nth-child(3) { transition-delay: .35s, .35s, 0s; }
.info-grid.visible .warn-item:nth-child(4) { transition-delay: .45s, .45s, 0s; }
.info-grid.visible .warn-item:nth-child(5) { transition-delay: .55s, .55s, 0s; }
.info-grid.visible .warn-item:nth-child(6) { transition-delay: .65s, .65s, 0s; }

@media (prefers-reduced-motion: reduce) {
  .info-grid .warn-item { opacity: 1; transform: none; transition: none; }
}

/* ── Order form ── */
.order-container { border: 1px solid var(--navy); border-radius: var(--r); overflow: hidden; background: #fff; box-shadow: 6px 6px 0 var(--blue-mid); }
.order-head { background: var(--navy); color: #fff; padding: 18px 16px 20px; position: relative; }
.order-head::after { content: ''; position: absolute; left: 0; right: 0; bottom: 0; height: 4px; background: var(--accent-line); }
.order-head h2 { font-size: clamp(1.2rem, 3.4vw, 1.55rem); font-weight: 800; line-height: 1.4; }
.order-head p { font-size: .92rem; opacity: .92; margin-top: 4px; }
.order-body { padding: 16px; }
.order-grid { display: grid; grid-template-columns: 1fr; gap: 16px; }
.order-col { background: var(--bg-alt); border: 1px solid var(--line); border-radius: var(--r); padding: 16px; }
.order-col h3 { font-size: 1.05rem; font-weight: 800; color: var(--navy); margin: 0 0 .9rem; padding-bottom: .55rem; border-bottom: 1px solid var(--line); }
form#orderForm { display: flex; flex-direction: column; }
.field-group { margin-bottom: 14px; }
label.field-label { font-size: .92rem; font-weight: 700; color: var(--text); display: block; margin-bottom: .3rem; }
label.field-label .opt { font-weight: 400; color: #8a98ad; }
label.field-label .req { color: var(--pink); }
input, textarea, select { padding: .75rem .9rem; border: 1.5px solid var(--line); border-radius: var(--r); font-size: 1rem; width: 100%; background: #fff; color: var(--ink); }
input:focus, textarea:focus, select:focus { outline: none; border-color: var(--blue); box-shadow: 0 0 0 3px var(--blue-soft); }
textarea { resize: vertical; min-height: 72px; }
.field-row { display: grid; grid-template-columns: 1fr 1fr; gap: .75rem; }
.phone-note { font-size: .85rem; color: #b45309; font-weight: 600; margin-top: .3rem; }

.zone-grid { display: grid; grid-template-columns: 1fr 1fr; gap: .5rem; margin-top: .3rem; }
.zone-pill { border: 1.5px solid var(--line); border-radius: var(--r); padding: .6rem .75rem; cursor: pointer; font-size: .92rem; background: #fff; }
.zone-pill input { display: none; }
.zone-pill.active { border-color: var(--navy); background: var(--blue-soft); box-shadow: inset 3px 0 0 var(--navy); }
.zone-pill .zn { font-weight: 700; color: var(--text); }
.zone-pill .zc { font-size: .82rem; color: var(--muted); }

.qty-box { display: flex; align-items: center; justify-content: space-between; gap: .6rem; background: #fff; border: 1.5px solid var(--line); border-radius: var(--r); padding: .55rem .85rem; }
.qty-box span { font-weight: 700; font-size: 1rem; color: var(--text); }
.qty-controls { display: flex; align-items: center; gap: .5rem; }
.qty-controls button { width: 36px; height: 36px; border-radius: var(--r); border: none; background: var(--navy); color: #fff; font-size: 1.2rem; font-weight: 800; cursor: pointer; line-height: 1; }
.qty-controls input { width: 44px; text-align: center; padding: .3rem; border: none; background: transparent; font-weight: 800; margin: 0; }

.pcs-note { margin-top: .6rem; font-size: .95rem; font-weight: 700; color: var(--navy); background: var(--blue-soft); border-left: 3px solid var(--blue); padding: .5rem .75rem; border-radius: 2px; }

.total-lines { display: flex; flex-direction: column; gap: .45rem; font-size: 1rem; margin-top: 1rem; }
.total-lines .row2 { display: flex; justify-content: space-between; color: var(--muted); }
.total-lines .row2.grand { border-top: 1px solid var(--line); margin-top: .25rem; padding-top: .6rem; font-weight: 800; color: var(--navy); font-size: 1.25rem; }
.total-lines .amount { color: var(--navy); font-weight: 800; }

button[type=submit] { width: 100%; padding: 1rem; background: var(--pink); color: #fff; border: none; border-radius: var(--r); font-weight: 800; font-size: 1.1rem; cursor: pointer; margin-top: 1rem; transition: background .2s, transform .15s; box-shadow: 0 3px 0 var(--pink-dark); }
button[type=submit]:hover { background: var(--pink-dark); }
button[type=submit]:active { transform: translateY(2px); box-shadow: 0 1px 0 var(--pink-dark); }
button[type=submit]:disabled { opacity: .6; }
.cod-note { text-align: center; font-size: .88rem; color: var(--muted); margin-top: .6rem; }
.error { color: #dc2626; font-size: .95rem; margin-top: .5rem; }

.trust-strip { display: grid; grid-template-columns: repeat(3, 1fr); border-top: 1px solid var(--line); background: var(--bg-alt); }
.trust-strip .item { text-align: center; padding: 12px 6px; font-size: .86rem; font-weight: 700; color: var(--navy); line-height: 1.45; }
.trust-strip .item + .item { border-left: 1px solid var(--line); }

@media (min-width: 900px) {
  .order-body { padding: 24px; }
  .order-grid { grid-template-columns: 1.1fr .9fr; }
  .zone-grid { grid-template-columns: repeat(3, 1fr); }
}

/* ── FAQ ── */
.faq-list { display: flex; flex-direction: column; max-width: 780px; border: 1px solid var(--line); border-radius: var(--r); background: #fff; }
.faq-item { border-bottom: 1px solid var(--line); }
.faq-item:last-child { border-bottom: none; }
.faq-item.open { box-shadow: inset 4px 0 0 var(--pink); }
.faq-question { width: 100%; background: none; border: none; cursor: pointer; padding: 15px 18px; text-align: left; display: flex; align-items: center; justify-content: space-between; gap: 12px; font-size: 1rem; font-weight: 700; color: var(--ink); line-height: 1.55; }
.faq-icon { flex-shrink: 0; color: var(--pink); font-size: 1.4rem; font-weight: 700; line-height: 1; transition: transform .25s; }
.faq-item.open .faq-icon { transform: rotate(45deg); }
.faq-answer { max-height: 0; overflow: hidden; transition: max-height .3s ease; font-size: .98rem; color: var(--text); }
.faq-answer-inner { padding: 0 18px 16px; }
.faq-item.open .faq-answer { max-height: 520px; }

/* ── Footer ── */
.foot { background: var(--navy-dark); color: #a9c4c0; padding: 26px 16px; text-align: center; font-size: .88rem; border-top: 4px solid; border-image: var(--accent-line) 1; }
.foot-brand { color: #fff; font-size: 1.1rem; font-weight: 800; margin-bottom: 4px; }

/* ── Sticky order bar ── */
.sticky-cta-bar { position: fixed; left: 0; right: 0; bottom: 0; z-index: 300; background: #fff; border-top: 1px solid var(--line); box-shadow: 0 -4px 14px rgba(15,23,42,.06); padding: .55rem .8rem; transition: opacity .25s, transform .25s; }
.sticky-inner { max-width: 520px; margin: 0 auto; display: flex; align-items: center; gap: .7rem; }
.sticky-cta-bar .info .p { font-weight: 800; color: var(--navy); font-size: 1.25rem; line-height: 1.1; white-space: nowrap; }
.sticky-cta-bar .info .l { font-size: .76rem; color: var(--muted); white-space: nowrap; }
.sticky-cta-bar .btn { flex: 1; background: var(--pink); color: #fff; border: none; border-radius: var(--r); padding: .8rem 1rem; font-weight: 800; font-size: 1.02rem; cursor: pointer; box-shadow: 0 3px 0 var(--pink-dark); }

/* ── WhatsApp floating ── */
.wa-float { position: fixed; bottom: 88px; right: 12px; z-index: 290; height: 46px; padding: 0 16px 0 11px; display: inline-flex; align-items: center; gap: .5rem; background: #25d366; color: #fff; border-radius: var(--r); font-size: .9rem; font-weight: 800; white-space: nowrap; line-height: 1; box-shadow: 0 3px 10px rgba(15,23,42,.18); }
.wa-float .wa-ico { width: 26px; height: 26px; flex-shrink: 0; fill: #fff; }
</style>
</head>
<body>

{{-- Shared WhatsApp logo (official glyph) — reused via <use href="#wa-icon"> --}}
<svg width="0" height="0" style="position:absolute" aria-hidden="true" focusable="false">
  <symbol id="wa-icon" viewBox="0 0 24 24">
    <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/>
  </symbol>
</svg>

<div class="topbar">সারা বাংলাদেশে ক্যাশ অন ডেলিভারি &nbsp;•&nbsp; পণ্য হাতে পেয়ে টাকা দিন</div>

<div class="nav-wrapper" id="navbar">
  <nav class="nav">
    <a href="/" class="nav-logo">
      @if($storeLogo)
        <img src="{{ $storeLogo }}" alt="{{ $storeName }}">
      @else
        <span class="nav-logo-text">{{ $storeName }}</span>
      @endif
    </a>
    <div class="nav-actions">
      @if($whatsappDigits)
      <a href="https://wa.me/{{ $whatsappDigits }}" target="_blank" rel="noopener" class="wa-btn" aria-label="WhatsApp: {{ $whatsappDisplay }}">
        <svg class="wa-ico" aria-hidden="true"><use href="#wa-icon"/></svg>
        <span>{{ $whatsappDisplay }}</span>
      </a>
      @endif
      <button type="button" class="nav-order" onclick="scrollToOrder()">অর্ডার করুন</button>
    </div>
  </nav>
</div>

{{-- ══ HERO ══ --}}
<section class="hero">
  <div class="container">
    <div class="hero-grid">

      <div class="hero-media">
      <div class="gallery-carousel" id="galleryCarousel">
        <div class="gallery-track" id="galleryTrack">
          @forelse($images as $img)
            <div class="gallery-slide"><img src="{{ $img }}" alt="{{ $product->name }}" @if(! $loop->first) loading="lazy" @endif></div>
          @empty
            <div class="gallery-slide"></div>
          @endforelse
        </div>
        @if($off > 0)
          <span class="badge-discount">{{ $off }}% ছাড়</span>
        @endif
        @if(count($images) > 1)
          <button type="button" class="gallery-nav prev" onclick="galleryMove(-1)" aria-label="আগের ছবি">‹</button>
          <button type="button" class="gallery-nav next" onclick="galleryMove(1)" aria-label="পরের ছবি">›</button>
          <span class="gallery-count" id="galleryCount">1 / {{ count($images) }}</span>
        @endif
      </div>

      @if(count($images) > 1)
        <div class="gallery-thumbs" id="galleryThumbs">
          @foreach($images as $i => $img)
            <button type="button" class="gallery-thumb {{ $i === 0 ? 'active' : '' }}" onclick="galleryGoTo({{ $i }})" aria-label="ছবি {{ $i + 1 }}"><img src="{{ $img }}" alt="" loading="lazy"></button>
          @endforeach
        </div>
      @endif
      </div>

      <div class="hero-info">
        <div class="hero-kicker"><span>Ocean Body Mist</span><span>Blue Breeze + Pink Blossom</span><span>১০০ মি.লি.</span></div>

        <h1 class="hero-headline">পারফিউমে শুধু গন্ধ ঢাকছেন, <span>দুর্গন্ধের সমস্যা</span> থেকেই যাচ্ছে?</h1>

        <p class="hero-sub">সুগন্ধ দিয়ে দুর্গন্ধ ঢাকার বদলে বেছে নিন Potassium Alum Mineral-Based Ocean Body Mist। ঘামের দুর্গন্ধ নিয়ন্ত্রণে সহায়ক, বগল, পা ও শরীরের দুর্গন্ধপ্রবণ স্থানে ব্যবহার করুন।</p>

        <div class="label-strip" aria-label="Fresh Dry Confident">
          <div>Fresh</div><div>Dry</div><div>Confident</div>
        </div>

        <ul class="hero-points">
          <li><span><b>শুধু গন্ধ ঢাকা না:</b> দুর্গন্ধ সৃষ্টিকারী ব্যাকটেরিয়ার কার্যক্রম নিয়ন্ত্রণে সহায়ক।</span></li>
          <li><span><b>এক বোতলেই সব:</b> বগল, পা ও শরীরের যত্ন।</span></li>
          <li><span><b>নারী-পুরুষ সবার জন্য</b> — স্প্রে করুন, ধোয়ার ঝামেলা নেই।</span></li>
        </ul>

        <div class="price-card">
          <div class="price-top">কম্বো প্যাক ({{ $pcsPerCombo }} বোতল)</div>
          <div class="price-row">
            <span class="price-now">৳{{ number_format($price, 0) }}</span>
            @if($original && $original > $price)
              <span class="price-old">৳{{ number_format($original, 0) }}</span>
              <span class="price-save">৳{{ number_format($original - $price, 0) }} সাশ্রয়</span>
            @endif
          </div>
          <div class="price-note">
            @if($productFreeShipping)ফ্রি ডেলিভারি • @endif ক্যাশ অন ডেলিভারি • অগ্রিম টাকা লাগবে না
          </div>
        </div>

        <div class="cta-wrap">
          <button type="button" class="cta-btn" onclick="scrollToOrder()">
            অর্ডার করতে ক্লিক করুন — ৳{{ number_format($price, 0) }}
            <small>পণ্য হাতে পেয়ে মূল্য পরিশোধ করুন</small>
          </button>
        </div>
      </div>

    </div>
  </div>
</section>

{{-- ══ PROBLEMS (relatable) ══ --}}
<section class="section section-alt">
  <div class="container">
    <div class="section-head reveal">
      <h2 class="section-title">এই কথাগুলো কি আপনার সাথেও মেলে?</h2>
      <p class="section-sub">লজ্জার কিছু নেই, অনেকেরই এমন হয়।</p>
    </div>
    <div class="prob-grid reveal">
      <div class="prob-card">
        <div class="prob-say">শীতে ঠান্ডা পানিতে গোসল? আজ থাক, কাল করব!</div>
        <p class="prob-desc">শীতে গোসলটা দুই-তিন দিন পিছিয়ে যায়। ঘাম কম মনে হলেও গায়ের গন্ধটা কিন্তু থেকেই যায়।</p>
      </div>
      <div class="prob-card">
        <div class="prob-say">গন্ধ লাগছে? ঘামের ওপরই পারফিউম মেরে দিই!</div>
        <p class="prob-desc">ঘাম আর পারফিউম মিলে অনেক সময় গন্ধটা আরও বিদঘুটে হয়ে যায়। পারফিউম গন্ধ ঢাকে, কারণটা তো থেকেই যায়।</p>
      </div>
      <div class="prob-card">
        <div class="prob-say">সোয়েটার, জ্যাকেট, জুতা-মোজা — সারাদিন গরমে ঢাকা!</div>
        <p class="prob-desc">শীতের ভারী পোশাকে বগল আর মোজার ভেতরে পা ঘেমে থাকে। জুতা খুললেই অস্বস্তি।</p>
      </div>
      <div class="prob-card">
        <div class="prob-say">কাছে গিয়ে কথা বলতে বা পাশে বসতে সংকোচ লাগে</div>
        <p class="prob-desc">অফিসে, আড্ডায় বা ভ্রমণে মনে হয়, কেউ কিছু ভাবছে না তো? এই চিন্তাটাই সবচেয়ে বিরক্তিকর।</p>
      </div>
    </div>
    <p class="prob-end reveal">তাহলে সমাধান কী? <span>গন্ধ ঢাকা না, গন্ধের কারণ নিয়ন্ত্রণে যত্ন নিন।</span></p>
  </div>
</section>

{{-- ══ SOLUTION: PERFUME vs OCEAN ══ --}}
<section class="section">
  <div class="container">
    <div class="section-head reveal">
      <h2 class="section-title">শুধু পারফিউম নাকি Ocean Body Mist?</h2>
      <p class="section-sub">দুটোর পার্থক্যটা একবার দেখে নিন।</p>
    </div>
    <div class="vs-grid reveal">
      <div class="vs-col">
        <h3>শুধু পারফিউম</h3>
        <div class="vs-tag">Only Fragrance</div>
        <ul>
          <li>গন্ধ ঢাকার চেষ্টা করে, কিন্তু দুর্গন্ধের কারণ যেমন ছিল তেমনই থাকে।</li>
          <li>ঘামের গন্ধের সাথে মিশে কিছুক্ষণ পর আরও অস্বস্তিকর হতে পারে।</li>
          <li>বারবার স্প্রে করতে হয়, তবুও মনে খচখচ থাকে।</li>
        </ul>
      </div>
      <div class="vs-col good">
        <h3>Ocean Body Mist</h3>
        <div class="vs-tag">Mineral-Based Odor Care</div>
        <ul>
          <li>পটাশিয়াম অ্যালাম, যা দুর্গন্ধ সৃষ্টিকারী ব্যাকটেরিয়ার কার্যক্রম নিয়ন্ত্রণে সহায়ক।</li>
          <li>সাথে পাচ্ছেন Blue Breeze ও Pink Blossom-এর সতেজ সুগন্ধ।</li>
          <li>বগল, পা ও শরীর — এক বোতলেই যত্ন।</li>
          <li>পরিষ্কার ও শুকনো ত্বকে স্প্রে করুন। শীত-গরম সব ঋতুতে।</li>
        </ul>
      </div>
    </div>
    <p class="vs-note reveal">* এটি গোসল ও নিয়মিত পরিচ্ছন্নতার বিকল্প নয়, প্রতিদিনের রুটিনে বাড়তি যত্ন।</p>
    <div class="cta-wrap reveal" style="margin-top:20px;">
      <button type="button" class="cta-btn" onclick="scrollToOrder()">
        আজই অর্ডার করুন — ৳{{ number_format($price, 0) }}
        <small>পণ্য হাতে পেয়ে মূল্য পরিশোধ করুন</small>
      </button>
    </div>
  </div>
</section>

{{-- ══ FRAGRANCES / WHAT'S IN THE COMBO ══ --}}
<section class="section section-alt">
  <div class="container">
    <div class="section-head reveal">
      <h2 class="section-title">কম্বোতে পাচ্ছেন দুটি ভ্যারিয়েন্ট</h2>
      <p class="section-sub">একই মিনারেল-বেসড ফর্মুলা, দুটি আলাদা ফ্র্যাগরেন্স।</p>
    </div>
    <div class="frag-grid reveal">
      <div class="frag-card blue">
        <div class="frag-name">Blue Breeze</div>
        <div class="frag-meta">১০০ মি.লি. • Blue Variant</div>
        <p class="frag-desc">ফ্রেশ ব্লু ভ্যারিয়েন্ট। Long lasting, skin friendly ও premium fragrance।</p>
      </div>
      <div class="frag-card pink">
        <div class="frag-name">Pink Blossom</div>
        <div class="frag-meta">১০০ মি.লি. • Pink Variant</div>
        <p class="frag-desc">ফ্লোরাল পিংক ভ্যারিয়েন্ট। Long lasting, skin friendly ও premium fragrance।</p>
      </div>
    </div>
  </div>
</section>

{{-- ══ WHY OCEAN ══ --}}
<section class="section">
  <div class="container">
    <div class="section-head reveal">
      <h2 class="section-title">Ocean Body Mist কেন আলাদা?</h2>
      <p class="section-sub">ঘাম স্বাভাবিক। কিন্তু ঘামের গন্ধের অস্বস্তি নিয়ন্ত্রণে রাখা যায়।</p>
    </div>
    <div class="benefit-list reveal">
            <div class="benefit">
        <div class="benefit-no">০১</div>
        <div><div class="benefit-title">শুধু গন্ধ ঢেকে রাখা নয়</div><div class="benefit-desc">দুর্গন্ধ সৃষ্টিকারী ব্যাকটেরিয়ার কার্যক্রম নিয়ন্ত্রণে সহায়ক। তাই শুধু সুগন্ধ নয়, কারণ ধরেও যত্ন।</div></div>
      </div>
      <div class="benefit">
        <div class="benefit-no">০২</div>
        <div><div class="benefit-title">পটাশিয়াম অ্যালাম মিনারেল কেয়ার</div><div class="benefit-desc">Potassium Alum একটি মিনারেল সল্ট, যা বিভিন্ন Personal Care Product-এ ব্যবহৃত হয়।</div></div>
      </div>
      <div class="benefit">
        <div class="benefit-no">০৩</div>
        <div><div class="benefit-title">বগল, পা ও শরীর — এক বোতলেই</div><div class="benefit-desc">আলাদা আলাদা প্রোডাক্টের ঝামেলা নেই। দুর্গন্ধপ্রবণ যেকোনো জায়গায় ব্যবহার করুন।</div></div>
      </div>
      <div class="benefit">
        <div class="benefit-no">০৪</div>
        <div><div class="benefit-title">শীত-গরম সব ঋতুতেই</div><div class="benefit-desc">ঋতু যাই হোক, প্রতিদিনের Odor Care রুটিনে রাখুন।</div></div>
      </div>
      <div class="benefit">
        <div class="benefit-no">০৫</div>
        <div><div class="benefit-title">সতেজতায় আত্মবিশ্বাসী থাকুন</div><div class="benefit-desc">অফিস, আড্ডা, ভ্রমণ কিংবা সারাদিনের ব্যস্ততায় নিশ্চিন্তে থাকুন।</div></div>
      </div>
    </div>
    <div class="cta-wrap reveal" style="margin-top:20px;">
      <button type="button" class="cta-btn" onclick="scrollToOrder()">অর্ডার করুন — ৳{{ number_format($price, 0) }}</button>
    </div>
  </div>
</section>

{{-- ══ WHERE TO USE ══ --}}
<section class="section section-alt">
  <div class="container">
    <div class="section-head reveal">
      <h2 class="section-title">কোথায় ব্যবহার করবেন?</h2>
    </div>
    <div class="use-grid reveal">
      <div class="use-card">
        <div class="use-en">Underarm Care</div>
        <div class="use-title">বগলে</div>
        <div class="use-desc">ঘামের কারণে বগলে তৈরি অস্বস্তিকর দুর্গন্ধ নিয়ন্ত্রণে সহায়ক। পরিষ্কার ও শুকনো ত্বকে ব্যবহার করুন।</div>
      </div>
      <div class="use-card">
        <div class="use-en">Foot Care</div>
        <div class="use-title">পায়ে</div>
        <div class="use-desc">দীর্ঘক্ষণ জুতা পরে থাকা বা বাইরে চলাফেরার কারণে পায়ে তৈরি দুর্গন্ধজনিত অস্বস্তি কমাতে ব্যবহার করুন।</div>
      </div>
      <div class="use-card">
        <div class="use-en">Body Care</div>
        <div class="use-title">শরীরে</div>
        <div class="use-desc">শরীরের অন্যান্য দুর্গন্ধপ্রবণ স্থানে দৈনন্দিন Personal Care Routine-এর অংশ হিসেবে ব্যবহার করুন।</div>
      </div>
    </div>
  </div>
</section>

{{-- ══ HOW TO USE ══ --}}
<section class="section">
  <div class="container">
    <div class="section-head reveal">
      <h2 class="section-title">ব্যবহারের নিয়ম</h2>
    </div>
    <div class="steps">
      <div class="step">
        <div class="step-badge" aria-hidden="true"></div>
        <div class="step-body">
          <h3 class="step-title">পরিষ্কার করুন</h3>
          <p class="step-text">প্রয়োজনীয় স্থান পরিষ্কার ও শুকনো করে নিন।</p>
        </div>
      </div>
      <div class="step">
        <div class="step-badge" aria-hidden="true"></div>
        <div class="step-body">
          <h3 class="step-title">স্প্রে করুন</h3>
          <p class="step-text">পণ্যের লেবেলের নির্দেশনা অনুযায়ী স্প্রে করুন।</p>
        </div>
      </div>
      <div class="step">
        <div class="step-badge" aria-hidden="true"></div>
        <div class="step-body">
          <h3 class="step-title">শুকাতে দিন</h3>
          <p class="step-text">ত্বকে ব্যবহার করলে স্বাভাবিকভাবে শুকাতে দিন।</p>
        </div>
      </div>
      <div class="step">
        <div class="step-badge" aria-hidden="true"></div>
        <div class="step-body">
          <h3 class="step-title">ধোয়ার দরকার নেই</h3>
          <p class="step-text">লেবেলে ভিন্ন নির্দেশনা না থাকলে ধুয়ে ফেলতে হবে না।</p>
        </div>
      </div>
    </div>
  </div>
</section>

{{-- ══ INGREDIENTS + CAUTION ══ --}}
<section class="section section-alt">
  <div class="container">
    <div class="section-head reveal">
      <h2 class="section-title">উপাদান ও সতর্কতা</h2>
    </div>
    <div class="info-grid reveal">

      {{-- Ingredient panel --}}
      <div class="ing-panel">
        <div class="ing-label">Key Ingredient</div>
        <div class="ing-name">Potassium Alum</div>
        <div class="ing-sub">Potassium Aluminium Sulfate</div>
        <p class="ing-text">Potassium Aluminium Sulfate (Potassium Alum) সহ মিনারেল-ভিত্তিক উপাদান। পটাশিয়াম অ্যালাম একটি মিনারেল সল্ট, যা Personal Care Formulation-এ ব্যবহৃত হয়।</p>
        <div class="ing-tags">
          <span>Mineral Salt</span>
          <span>Mineral-Based</span>
          <span>Personal Care</span>
        </div>
      </div>

      {{-- Caution panel --}}
      <div class="warn-panel">
        <div class="warn-head">
          <span class="warn-badge" aria-hidden="true">!</span>
          <div>
            <h3 class="warn-title">সতর্কতা</h3>
            <div class="warn-sub">ব্যবহারের আগে পড়ে নিন</div>
          </div>
        </div>
        <ul class="warn-list">
          <li class="warn-item info"><span class="warn-mark" aria-hidden="true">i</span><span>শুধুমাত্র বাহ্যিক ব্যবহারের জন্য।</span></li>
          <li class="warn-item no"><span class="warn-mark" aria-hidden="true">✕</span><span>চোখ ও মুখের ভেতরে ব্যবহার করবেন না।</span></li>
          <li class="warn-item no"><span class="warn-mark" aria-hidden="true">✕</span><span>খোলা ক্ষত বা জ্বালাপোড়াযুক্ত ত্বকে ব্যবহার করবেন না।</span></li>
          <li class="warn-item do"><span class="warn-mark" aria-hidden="true">✓</span><span>সংবেদনশীল ত্বকে ব্যবহারের আগে <b>Patch Test</b> করুন।</span></li>
          <li class="warn-item do"><span class="warn-mark" aria-hidden="true">✓</span><span>অস্বস্তি বা জ্বালাপোড়া হলে ব্যবহার বন্ধ করুন।</span></li>
          <li class="warn-item do"><span class="warn-mark" aria-hidden="true">✓</span><span>শিশুদের নাগালের বাইরে এবং ঠান্ডা ও শুকনো জায়গায় রাখুন।</span></li>
        </ul>
      </div>

    </div>
  </div>
</section>

{{-- ══ SOCIAL PROOF (only renders when real screenshots are uploaded) ══ --}}
@if(($socialProof ?? collect())->isNotEmpty())
  @include('landing.partials.social-proof', ['items' => $socialProof])
@endif

{{-- ══ ORDER FORM ══ --}}
<section class="section" id="order">
  <div class="container" style="max-width:940px;">
    <div class="order-container reveal">
      <div class="order-head">
        <h2>অর্ডার নিশ্চিত করতে নিচের তথ্যগুলো দিন</h2>
        <p>কোনো অগ্রিম টাকা দিতে হবে না। পণ্য হাতে পেয়ে মূল্য পরিশোধ করবেন।</p>
      </div>

      <div class="order-body">
        <form id="orderForm" novalidate>
          {{-- Honeypot --}}
          <div style="position:absolute; left:-9999px;" aria-hidden="true">
            <input type="text" name="hp_website" tabindex="-1" autocomplete="off">
          </div>

          <div class="order-grid">
            <div class="order-col">
              <h3>ডেলিভারি তথ্য</h3>

              <div class="field-group">
                <label class="field-label">আপনার নাম <span class="req">*</span></label>
                <input type="text" name="name" placeholder="যেমন: রহিম উদ্দিন" required>
              </div>

              @if($fieldPhoneVisible)
              <div class="field-group">
                <label class="field-label">মোবাইল নম্বর @if($fieldPhoneRequired)<span class="req">*</span>@else<span class="opt">(ঐচ্ছিক)</span>@endif</label>
                <input type="tel" name="phone" placeholder="01XXXXXXXXX" @if($fieldPhoneRequired) required @endif pattern="[0-9+ ]{10,15}">
                <p class="phone-note">অর্ডার নিশ্চিত করতে আমরা কল করব। সঠিক নম্বর দিন।</p>
              </div>
              @endif

              @if($fieldEmailVisible)
              <div class="field-group">
                <label class="field-label">ইমেইল @if($fieldEmailRequired)<span class="req">*</span>@else<span class="opt">(ঐচ্ছিক)</span>@endif</label>
                <input type="email" name="email" placeholder="you@example.com" @if($fieldEmailRequired) required @endif>
              </div>
              @endif

              @if($fieldAddressVisible)
              <div class="field-group">
                <label class="field-label">বিস্তারিত ঠিকানা @if($fieldAddressRequired)<span class="req">*</span>@else<span class="opt">(ঐচ্ছিক)</span>@endif</label>
                <textarea name="address" placeholder="বাড়ি নং, রোড, এলাকা...উপজেলা, জেলা" @if($fieldAddressRequired) required @endif></textarea>
              </div>
              @endif

              <div class="field-row">
                @if($fieldCityVisible)
                <div class="field-group">
                  <label class="field-label">জেলা @if($fieldCityRequired)<span class="req">*</span>@else<span class="opt">(ঐচ্ছিক)</span>@endif</label>
                  <input type="text" name="city" placeholder="যেমনঃ ঢাকা" @if($fieldCityRequired) required @endif>
                </div>
                @endif
                @if($fieldPostalVisible)
                <div class="field-group">
                  <label class="field-label">থানা @if($fieldPostalRequired)<span class="req">*</span>@else<span class="opt">(ঐচ্ছিক)</span>@endif</label>
                  <input type="text" name="thana" placeholder="যেমনঃ ধানমন্ডি" @if($fieldPostalRequired) required @endif>
                </div>
                @endif
              </div>

              @if($fieldZoneVisible && $zones->isNotEmpty())
              <div class="field-group">
                <label class="field-label">ডেলিভারি এলাকা @if($fieldZoneRequired)<span class="req">*</span>@else<span class="opt">(ঐচ্ছিক)</span>@endif</label>
                <div class="zone-grid" id="zoneGrid">
                  @foreach($zones as $i => $zone)
                    <label class="zone-pill {{ $i === 0 ? 'active' : '' }}" data-zone-id="{{ $zone->id }}" onclick="selectZone(this)">
                      <input type="radio" name="shipping_zone_id" value="{{ $zone->id }}" data-base="{{ $zone->base_charge }}" data-perkg="{{ $zone->per_kg_charge }}" data-freeabove="{{ $zone->free_above ?? '' }}" {{ $i === 0 ? 'checked' : '' }}>
                      <div class="zn">{{ $zone->name }}</div>
                      <div class="zc" style="{{ $productFreeShipping ? 'color:var(--blue);font-weight:700;' : '' }}">
                        @if($productFreeShipping)
                          Free shipping
                        @elseif($zone->per_kg_charge > 0)
                          ৳{{ number_format($zone->base_charge, 0) }} + ৳{{ number_format($zone->per_kg_charge, 0) }}/kg
                        @else
                          ৳{{ number_format($zone->base_charge, 0) }}
                        @endif
                      </div>
                    </label>
                  @endforeach
                </div>
              </div>
              @endif

              @if($fieldNotesVisible)
              <div class="field-group" style="margin-bottom:0;">
                <label class="field-label">বিশেষ নির্দেশনা <span class="opt">(ঐচ্ছিক)</span></label>
                <textarea name="notes" placeholder="কোনো বিশেষ নির্দেশনা থাকলে লিখুন..."></textarea>
              </div>
              @endif
            </div>

            <div class="order-col">
              <h3>অর্ডার সামারি</h3>

              <div class="qty-box">
                <span>পরিমাণ <small style="display:block; font-weight:600; font-size:.72rem; color:var(--muted);">১ কম্বো = {{ $pcsPerCombo }} বোতল (Blue Breeze + Pink Blossom)</small></span>
                <div class="qty-controls">
                  <button type="button" onclick="changeQty(-1)" aria-label="কমান">−</button>
                  <input type="number" name="quantity" id="qtyInput" value="1" min="1" readonly>
                  <button type="button" onclick="changeQty(1)" aria-label="বাড়ান">+</button>
                </div>
              </div>

              <div class="pcs-note">আপনি পাচ্ছেন: <span id="pcsCount">{{ $pcsPerCombo }}</span> বোতল</div>

              <div class="total-lines">
                <div class="row2"><span>সাব-টোটাল</span><span class="amount" id="subtotalAmount">৳{{ number_format($price, 0) }}</span></div>
                <div class="row2"><span>ডেলিভারি চার্জ</span><span class="amount" id="shippingAmount">৳0</span></div>
                <div class="row2 grand"><span>সর্বমোট</span><span class="amount" id="totalAmount">৳{{ number_format($price, 0) }}</span></div>
              </div>
              @if($productFreeShipping)
              <p style="font-size:.78rem; color:var(--pink-dark); font-weight:700; margin-top:8px;">ফ্রি ডেলিভারি প্রযোজ্য</p>
              @endif

              <p class="error" id="errorMsg" style="display:none"></p>
              <button type="submit" id="submitBtn">অর্ডার কনফার্ম করুন</button>
              <p class="cod-note">কোনো অগ্রিম পেমেন্ট নয় — পণ্য হাতে পেয়ে টাকা দিন</p>
            </div>
          </div>
        </form>
      </div>

      <div class="trust-strip">
        <div class="item">ক্যাশ অন ডেলিভারি</div>
        <div class="item">সারা দেশে ডেলিভারি</div>
        <div class="item">৭ দিনের রিটার্ন পলিসি</div>
      </div>
    </div>
  </div>
</section>

{{-- ══ FAQ ══ --}}
<section class="section section-alt">
  <div class="container">
    <div class="section-head reveal">
      <h2 class="section-title">সাধারণ প্রশ্ন</h2>
    </div>
    <div class="faq-list reveal">
      <div class="faq-item open">
        <button type="button" class="faq-question" onclick="toggleFaq(this)">ছেলে ও মেয়ে উভয়েই কি ব্যবহার করতে পারবে?<span class="faq-icon">+</span></button>
        <div class="faq-answer"><div class="faq-answer-inner">হ্যাঁ। ব্যক্তিগত পরিচ্ছন্নতা ও দুর্গন্ধ নিয়ন্ত্রণের দৈনন্দিন রুটিনে নারী-পুরুষ উভয়েই ব্যবহার করতে পারবেন।</div></div>
      </div>
      <div class="faq-item">
        <button type="button" class="faq-question" onclick="toggleFaq(this)">কোথায় কোথায় ব্যবহার করা যাবে? জুতা-পায়ে ব্যবহার করা যাবে?<span class="faq-icon">+</span></button>
        <div class="faq-answer"><div class="faq-answer-inner">বগল, পা এবং শরীরের অন্যান্য দুর্গন্ধপ্রবণ স্থানে ব্যবহার করা যায়। দীর্ঘক্ষণ জুতা পরার পর পায়ের দুর্গন্ধজনিত অস্বস্তি কমাতেও ব্যবহার করতে পারেন।</div></div>
      </div>
      <div class="faq-item">
        <button type="button" class="faq-question" onclick="toggleFaq(this)">ব্যবহারের পর কি ধুয়ে ফেলতে হবে?<span class="faq-icon">+</span></button>
        <div class="faq-answer"><div class="faq-answer-inner">না, পণ্যের লেবেলে ভিন্ন নির্দেশনা না থাকলে ধুয়ে ফেলার প্রয়োজন নেই। ত্বকে স্প্রে করে স্বাভাবিকভাবে শুকাতে দিন।</div></div>
      </div>
      <div class="faq-item">
        <button type="button" class="faq-question" onclick="toggleFaq(this)">সংবেদনশীল ত্বকে ব্যবহার করা যাবে?<span class="faq-icon">+</span></button>
        <div class="faq-answer"><div class="faq-answer-inner">সংবেদনশীল ত্বকে ব্যবহারের আগে ছোট জায়গায় Patch Test করুন। কোনো অস্বস্তি বা জ্বালাপোড়া হলে ব্যবহার বন্ধ করুন। খোলা ক্ষত বা জ্বালাপোড়াযুক্ত ত্বকে ব্যবহার করবেন না।</div></div>
      </div>
      <div class="faq-item">
        <button type="button" class="faq-question" onclick="toggleFaq(this)">শীতে তো ঘাম কম হয়, তখনও কি লাগবে?<span class="faq-icon">+</span></button>
        <div class="faq-answer"><div class="faq-answer-inner">শীতে ঘাম কম মনে হলেও ভারী পোশাক আর জুতা-মোজার ভেতরে শরীর ঘেমে থাকে। তাই শীত-গরম সব ঋতুতেই বগল, পা ও শরীরের দুর্গন্ধজনিত অস্বস্তি কমাতে এটি ব্যবহার করতে পারেন।</div></div>
      </div>
      <div class="faq-item">
        <button type="button" class="faq-question" onclick="toggleFaq(this)">আমি তো পারফিউম ব্যবহার করি, তাহলে আলাদা এটা কেন?<span class="faq-icon">+</span></button>
        <div class="faq-answer"><div class="faq-answer-inner">পারফিউম মূলত সুগন্ধ দেয়। ঘামের গন্ধের ওপর স্প্রে করলে দুটো গন্ধ মিশে অনেক সময় আরও অস্বস্তিকর হতে পারে। Ocean Body Mist-এর পটাশিয়াম অ্যালাম দুর্গন্ধ সৃষ্টিকারী ব্যাকটেরিয়ার কার্যক্রম নিয়ন্ত্রণে সহায়ক, সাথে সুগন্ধও পাবেন। এটি গোসল ও নিয়মিত পরিচ্ছন্নতার বিকল্প নয়।</div></div>
      </div>
      <div class="faq-item">
        <button type="button" class="faq-question" onclick="toggleFaq(this)">Cash on Delivery আছে?<span class="faq-icon">+</span></button>
        <div class="faq-answer"><div class="faq-answer-inner">হ্যাঁ, সারা বাংলাদেশে ক্যাশ অন ডেলিভারি। পণ্য হাতে পেয়ে টাকা দিন, অগ্রিম কিছু দিতে হবে না।</div></div>
      </div>
      <div class="faq-item">
        <button type="button" class="faq-question" onclick="toggleFaq(this)">কীভাবে সংরক্ষণ করব?<span class="faq-icon">+</span></button>
        <div class="faq-answer"><div class="faq-answer-inner">ঠান্ডা ও শুকনো জায়গায় রাখুন এবং শিশুদের নাগালের বাইরে রাখুন। শুধুমাত্র বাহ্যিক ব্যবহারের জন্য; চোখ ও মুখের ভেতরে ব্যবহার করবেন না।</div></div>
      </div>
    </div>
  </div>
</section>

{{-- ══ FOOTER ══ --}}
<footer class="foot">
  <div class="foot-brand">{{ $storeName }}</div>
  <div>Ocean Body Mist — Everyday Freshness. Mineral-Based Care.</div>
  <div style="margin-top:4px;">© {{ date('Y') }} {{ $storeName }} — সকল স্বত্ব সংরক্ষিত</div>
</footer>

{{-- ══ STICKY ORDER BAR ══ --}}
<div class="sticky-cta-bar" id="stickyBar" style="opacity:0; transform:translateY(100%); pointer-events:none;">
  <div class="sticky-inner">
    <div class="info">
      <div class="p">৳{{ number_format($price, 0) }}</div>
      <div class="l">কম্বো প্যাক • {{ $pcsPerCombo }} বোতল</div>
    </div>
    <button type="button" class="btn" onclick="scrollToOrder()">অর্ডার করুন</button>
  </div>
</div>

{{-- ══ WHATSAPP FLOAT ══ --}}
@if($whatsappDigits)
<a href="https://wa.me/{{ $whatsappDigits }}" target="_blank" rel="noopener" class="wa-float" aria-label="WhatsApp: {{ $whatsappDisplay }}">
  <svg class="wa-ico" aria-hidden="true"><use href="#wa-icon"/></svg>
  <span>{{ $whatsappDisplay }}</span>
</a>
@endif

<script>
// ── Navbar shadow on scroll ──
const navbar = document.getElementById('navbar');
window.addEventListener('scroll', () => navbar.style.boxShadow = window.scrollY > 40 ? '0 2px 8px rgba(15,23,42,.08)' : 'none', { passive: true });

// ── Reveal on scroll ──
const revealObs = new IntersectionObserver(entries => {
  entries.forEach(e => { if (e.isIntersecting) { e.target.classList.add('visible'); revealObs.unobserve(e.target); } });
}, { threshold: 0.1, rootMargin: '0px 0px -40px 0px' });
document.querySelectorAll('.reveal').forEach(el => revealObs.observe(el));

// ── Usage steps: light up one after another as the section scrolls into view ──
(function () {
  const list = document.querySelector('.steps');
  if (!list) return;
  const items = Array.from(list.children);
  list.classList.add('live');
  const stepObs = new IntersectionObserver(entries => {
    entries.forEach(e => {
      if (!e.isIntersecting) return;
      const i = items.indexOf(e.target);
      setTimeout(() => e.target.classList.add('on'), i * 250);
      stepObs.unobserve(e.target);
    });
  }, { threshold: 0.35 });
  items.forEach(s => stepObs.observe(s));
})();

// ── Sticky bar: hide while the order form itself is on screen ──
const stickyBar = document.getElementById('stickyBar');
const orderSection = document.getElementById('order');
function checkSticky() {
  const r = orderSection.getBoundingClientRect();
  const nearForm = r.top < window.innerHeight * 0.7 && r.bottom > 0;
  const show = window.scrollY > 300 && !nearForm;
  stickyBar.style.opacity = show ? '1' : '0';
  stickyBar.style.transform = show ? 'translateY(0)' : 'translateY(100%)';
  stickyBar.style.pointerEvents = show ? 'auto' : 'none';
}
window.addEventListener('scroll', checkSticky, { passive: true });
checkSticky();

// ── Gallery carousel: thumbnails, counter, gentle autoplay ──
const galleryTrack  = document.getElementById('galleryTrack');
const galleryThumbs = document.querySelectorAll('.gallery-thumb');
const galleryCount  = document.getElementById('galleryCount');
const gallerySlides = galleryTrack ? galleryTrack.children.length : 0;
let galleryAuto = null;

function galleryIndex() {
  return Math.round(galleryTrack.scrollLeft / galleryTrack.clientWidth);
}
function gallerySync() {
  const idx = galleryIndex();
  galleryThumbs.forEach((t, i) => t.classList.toggle('active', i === idx));
  if (galleryCount) galleryCount.textContent = (idx + 1) + ' / ' + gallerySlides;
  const act = galleryThumbs[idx];
  if (act) {
    const strip = act.parentElement;
    strip.scrollTo({ left: act.offsetLeft - (strip.clientWidth - act.clientWidth) / 2, behavior: 'smooth' });
  }
}
function galleryShow(index) {
  if (!galleryTrack) return;
  galleryTrack.scrollTo({ left: index * galleryTrack.clientWidth, behavior: 'smooth' });
}
function galleryStop() {
  if (galleryAuto) { clearInterval(galleryAuto); galleryAuto = null; }
}
function galleryGoTo(index) {
  galleryStop();
  galleryShow(index);
}
function galleryMove(dir) {
  if (!galleryTrack) return;
  galleryStop();
  galleryShow((galleryIndex() + dir + gallerySlides) % gallerySlides);
}

if (galleryTrack && gallerySlides > 1) {
  galleryTrack.addEventListener('scroll', gallerySync, { passive: true });
  gallerySync();

  // autoplay stops for good on the first interaction, and is off for reduced-motion users
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (!reduceMotion) {
    galleryAuto = setInterval(() => {
      if (document.hidden) return;
      galleryShow((galleryIndex() + 1) % gallerySlides);
    }, 4500);
    ['pointerdown', 'touchstart', 'keydown'].forEach(ev =>
      document.getElementById('galleryCarousel').addEventListener(ev, galleryStop, { once: true, passive: true })
    );
  }
}

// ── Pricing constants (declared first — used by tracking + calc below) ──
const unitPrice = {{ $price }};
const pcsPerCombo = {{ $pcsPerCombo }};
const productFreeShipping = @json($productFreeShipping);

function newEventId() {
  return (self.crypto?.randomUUID) ? crypto.randomUUID() : (Date.now() + '-' + Math.random());
}

// ── AddToCart (fires once, on first "Order Now" CTA click) ──
// Browser pixel + server-side CAPI mirror share one eventID so Meta dedupes them.
let addToCartFired = false;
function fireAddToCart() {
  if (addToCartFired) return;
  addToCartFired = true;

  const eventId = newEventId();

  if (typeof fbq !== 'undefined') {
    fbq('track', 'AddToCart', {
      content_ids: ['{{ $product->id }}'],
      content_type: 'product',
      value: unitPrice,
      currency: 'BDT'
    }, { eventID: eventId });
  }

  ttqTrack('AddToCart', { content_ids: ['{{ $product->id }}'], content_type: 'product', value: unitPrice, currency: 'BDT' }, eventId);

  fetch('{{ route('oceanmist.add-to-cart') }}', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'X-CSRF-TOKEN': '{{ csrf_token() }}',
      'Accept': 'application/json'
    },
    body: JSON.stringify({ event_id: eventId })
  }).catch(() => { /* silent — never block the customer on this */ });
}

function scrollToOrder() {
  orderSection.scrollIntoView({ behavior: 'smooth' });
  setTimeout(() => document.querySelector('input[name=name]')?.focus({ preventScroll: true }), 500);
  fireAddToCart();
}

// ── InitiateCheckout (fires once, on first keystroke in the order form) ──
let initiateCheckoutFired = false;
function fireInitiateCheckout() {
  if (initiateCheckoutFired) return;
  initiateCheckoutFired = true;

  const eventId = newEventId();

  if (typeof fbq !== 'undefined') {
    fbq('track', 'InitiateCheckout', {
      content_ids: ['{{ $product->id }}'],
      content_type: 'product',
      value: unitPrice,
      currency: 'BDT'
    }, { eventID: eventId });
  }

  ttqTrack('InitiateCheckout', { content_ids: ['{{ $product->id }}'], content_type: 'product', value: unitPrice, currency: 'BDT' }, eventId);

  fetch('{{ route('oceanmist.initiate-checkout') }}', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'X-CSRF-TOKEN': '{{ csrf_token() }}',
      'Accept': 'application/json'
    },
    body: JSON.stringify({ event_id: eventId })
  }).catch(() => { /* silent — never block the customer on this */ });
}
document.getElementById('orderForm').addEventListener('input', fireInitiateCheckout, { once: true });

// ── Contact (WhatsApp clicks) ──
document.querySelectorAll('.wa-btn, .wa-float').forEach(el => {
  el.addEventListener('click', () => {
    ttqTrack('Contact', { content_name: 'WhatsApp — Ocean Body Mist' });
    if (typeof fbq !== 'undefined') {
      fbq('track', 'Contact', { content_name: 'WhatsApp — Ocean Body Mist' });
    }
  });
});

// ── FAQ accordion ──
function toggleFaq(btn) {
  const item = btn.closest('.faq-item');
  const isOpen = item.classList.contains('open');
  document.querySelectorAll('.faq-item.open').forEach(el => el.classList.remove('open'));
  if (!isOpen) item.classList.add('open');
}

// ── Price / shipping calc ──
const qtyInput = document.getElementById('qtyInput');
const subtotalEl = document.getElementById('subtotalAmount');
const shippingEl = document.getElementById('shippingAmount');
const totalEl = document.getElementById('totalAmount');

function formatBDT(n) { return '৳' + Math.round(n).toLocaleString('en-US'); }

function getSelectedZone() {
    const checked = document.querySelector('input[name=shipping_zone_id]:checked');
    if (!checked) return { base: 0, perkg: 0, freeAbove: null };
    return {
        base: parseFloat(checked.dataset.base) || 0,
        perkg: parseFloat(checked.dataset.perkg) || 0,
        freeAbove: checked.dataset.freeabove !== '' ? parseFloat(checked.dataset.freeabove) : null,
    };
}

function recalc() {
    const qty = parseInt(qtyInput.value, 10) || 1;
    const subtotal = unitPrice * qty;
    const zone = getSelectedZone();

    let shipping = 0;
    if (!productFreeShipping) {
        shipping = zone.base + (zone.perkg * 1.0); // weight fixed at 1kg for this single-product page
        if (zone.freeAbove !== null && subtotal >= zone.freeAbove) {
            shipping = 0;
        }
    }

    const pcsEl = document.getElementById('pcsCount');
    if (pcsEl) pcsEl.textContent = (qty * pcsPerCombo).toLocaleString('bn-BD');

    subtotalEl.textContent = formatBDT(subtotal);
    shippingEl.textContent = shipping === 0 ? 'ফ্রি' : formatBDT(shipping);
    totalEl.textContent = formatBDT(subtotal + shipping);
}

function changeQty(delta) {
    let val = parseInt(qtyInput.value, 10) || 1;
    val = Math.max(1, val + delta);
    qtyInput.value = val;
    recalc();
}

function selectZone(label) {
    document.querySelectorAll('#zoneGrid .zone-pill').forEach(el => el.classList.remove('active'));
    label.classList.add('active');
    label.querySelector('input[type=radio]').checked = true;
    recalc();
}

recalc();

// ── Incomplete-order autosave: debounced, fires once name+phone present ──
let autosaveTimer = null;
function scheduleAutosave() {
    clearTimeout(autosaveTimer);
    autosaveTimer = setTimeout(sendAutosave, 1500);
}
function sendAutosave() {
    const form = document.getElementById('orderForm');
    const name  = form.querySelector('[name=name]')?.value?.trim();
    const phone = form.querySelector('[name=phone]')?.value?.trim();
    if (!name || !phone) return;

    const payload = Object.fromEntries(new FormData(form));

    fetch('{{ route('oceanmist.autosave') }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Accept': 'application/json'
        },
        body: JSON.stringify(payload)
    }).catch(() => { /* silent — never block the customer on this */ });
}
document.getElementById('orderForm').addEventListener('input', scheduleAutosave);

// ── Order submit ──
let currentEventId = null;

async function submitOrder(customerChoice) {
    const btn = document.getElementById('submitBtn');
    const errorMsg = document.getElementById('errorMsg');
    btn.disabled = true;
    btn.textContent = 'অপেক্ষা করুন...';
    errorMsg.innerHTML = '';
    errorMsg.style.display = 'none';

    if (!currentEventId) currentEventId = newEventId();

    const payload = Object.fromEntries(new FormData(document.getElementById('orderForm')));
    payload.event_id = currentEventId;
    if (customerChoice) payload.customer_choice = customerChoice;

    try {
        const res = await fetch('{{ route('oceanmist.order') }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: JSON.stringify(payload)
        });

        if (res.status === 409) {
            const data = await res.json();
            showCustomerConflict(data.masked_email);
            return;
        }

        if (!res.ok) {
            const err = await res.json();
            throw new Error(err.message || 'Something went wrong');
        }

        const data = await res.json();

        // Purchase is intentionally NOT fired from the browser. It is sent
        // server-side (CAPI) only when an admin clicks "Confirm Purchase".
        window.location = data.redirect;
    } catch (err) {
        errorMsg.textContent = err.message || 'অর্ডার সম্পন্ন করা যায়নি, আবার চেষ্টা করুন।';
        errorMsg.style.display = 'block';
        btn.disabled = false;
        btn.textContent = 'অর্ডার কনফার্ম করুন';
    }
}

function showCustomerConflict(maskedEmail) {
    const btn = document.getElementById('submitBtn');
    const errorMsg = document.getElementById('errorMsg');
    btn.disabled = false;
    btn.textContent = 'অর্ডার কনফার্ম করুন';

    errorMsg.style.display = 'block';
    errorMsg.style.color = 'inherit';
    errorMsg.innerHTML = `
        <div style="background:var(--blue-soft); border:1px solid var(--line); border-radius:4px; padding:.8rem; margin-top:.4rem;">
            <p style="font-size:.85rem; color:#334155; margin-bottom:.6rem;">আপনার নম্বরের সাথে <strong>${maskedEmail}</strong> ইমেইলের একটি অ্যাকাউন্ট যুক্ত আছে। কীভাবে এগিয়ে যেতে চান?</p>
            <div style="display:flex; gap:.5rem; flex-wrap:wrap;">
                <button type="button" onclick="submitOrder('email')" style="flex:1; background:var(--navy); color:#fff; border:none; border-radius:4px; padding:.6rem .8rem; font-weight:700; font-size:.8rem; cursor:pointer;">ঐ অ্যাকাউন্ট দিয়ে চালিয়ে যান</button>
                <button type="button" onclick="submitOrder('new')" style="flex:1; background:#fff; color:#334155; border:1.5px solid var(--line); border-radius:4px; padding:.6rem .8rem; font-weight:700; font-size:.8rem; cursor:pointer;">নতুন অ্যাকাউন্ট তৈরি করুন</button>
            </div>
        </div>
    `;
}

document.getElementById('orderForm').addEventListener('submit', function (e) {
    e.preventDefault();
    submitOrder(null);
});
</script>

{{-- Visitor activity tracking (same component the main shop layout uses) --}}
<x-visitor-tracker />
@include('landing.partials.repeat-order-popup')
</body>
</html>
