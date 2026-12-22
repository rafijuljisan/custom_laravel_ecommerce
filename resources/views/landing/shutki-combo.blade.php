{{-- resources/views/landing/shutki-combo.blade.php --}}
<!DOCTYPE html>
<html lang="bn">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>প্রিমিয়াম শুঁটকি — ছুরি, লইট্টা, রূপচাঁদা | ক্যাশ অন ডেলিভারি</title>
<meta name="description" content="ছুরি, লইট্টা ও রূপচাঁদা শুঁটকি — ৫০০ গ্রাম বা ১ কেজি, পছন্দমতো মিলিয়ে অর্ডার করুন। ক্যাশ অন ডেলিভারি, সারা বাংলাদেশে।">
<meta property="og:title" content="প্রিমিয়াম শুঁটকি — ছুরি, লইট্টা, রূপচাঁদা">
<meta property="og:description" content="পছন্দের শুঁটকি আর ওজন বেছে নিন — ৳{{ number_format($minPrice, 0) }} থেকে শুরু। ক্যাশ অন ডেলিভারি।">
@php
    $ogImage = $catalog[0]['images'][0] ?? null;
    if ($ogImage && ! \Illuminate\Support\Str::startsWith($ogImage, ['http://', 'https://'])) {
        $ogImage = url($ogImage);
    }
@endphp
<meta property="og:type" content="website">
<meta property="og:url" content="{{ url()->current() }}">
<meta property="og:site_name" content="{{ \App\Models\Setting::get('store_name', 'ShopBD') }}">
@if($ogImage)
<meta property="og:image" content="{{ $ogImage }}">
<meta property="og:image:secure_url" content="{{ $ogImage }}">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:image" content="{{ $ogImage }}">
@endif
<meta name="robots" content="index, follow">
@php
    $storeFaviconPath = \App\Models\Setting::get('store_favicon');
    $storeFavicon     = $storeFaviconPath ? \Illuminate\Support\Facades\Storage::disk('public')->url($storeFaviconPath) : null;

    $storeName     = \App\Models\Setting::get('store_name', 'ShopBD');
    $storeLogoPath = \App\Models\Setting::get('store_logo');
    $storeLogo     = $storeLogoPath ? \Illuminate\Support\Facades\Storage::disk('public')->url($storeLogoPath) : null;

    $whatsapp        = \App\Models\Setting::get('whatsapp');
    $whatsappDisplay = $whatsapp ? trim($whatsapp) : null;
    $whatsappDigits  = $whatsapp ? preg_replace('/[^0-9]/', '', $whatsapp) : null;
    if ($whatsappDigits && preg_match('/^01\d{9}$/', $whatsappDigits)) {
        $whatsappDigits = '88' . $whatsappDigits;
    }

    // Free delivery is shown ONLY where the product itself is flagged free-shipping in Admin → Products.
    $allFree = collect($catalog)->every(fn ($p) => $p['is_free_shipping']);
    $anyFree = collect($catalog)->contains(fn ($p) => $p['is_free_shipping']);

    // Marketing copy (stays hardcoded; price, weights, stock, images come live from the DB).
    $copy = [
        'premium-churi-shutki' => [
            'use'   => 'ভর্তা, ভুনা আর ঝাল রান্নায়',
            'blurb' => 'গরম ভাত, কাঁচা মরিচ আর পেঁয়াজের সঙ্গে ছুরি শুঁটকি রান্নার স্বাদই আলাদা।',
        ],
        'premium-loitta-shutki' => [
            'use'   => 'ভর্তা আর ভুনার জন্য',
            'blurb' => 'বাঙালির প্রিয় লইট্টা শুঁটকি। ভর্তা, ভুনা ও দেশি রান্নায় ঘরোয়া স্বাদ।',
        ],
        'premium-rupchanda-shutki' => [
            'use'   => 'ভুনা আর ঝাল রান্নায়',
            'blurb' => 'রূপচাঁদা শুঁটকির স্বাদে আপনার ঘরোয়া রান্নায় আনুন ভিন্নতা।',
        ],
    ];

    // Paste REAL customer feedback here (only rendered when filled):
    // $testimonials = [['name' => 'নাম', 'place' => 'এলাকা', 'text' => 'মন্তব্য'], ...];
    $testimonials = [];
@endphp
<link rel="icon" href="{{ $storeFavicon ?: '/favicon.ico' }}">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&family=Noto+Serif+Bengali:wght@600;700;800&display=swap" rel="stylesheet">

<script>
!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?
n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;
n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;
t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,
document,'script','https://connect.facebook.net/en_US/fbevents.js');
fbq('init', '{{ \App\Models\Setting::get('facebook_pixel_id') }}');
fbq('track', 'PageView');
fbq('track', 'ViewContent', {
    content_ids: @json(collect($catalog)->pluck('id')->map(fn ($id) => (string) $id)->all()),
    content_type: 'product',
    value: {{ $minPrice }},
    currency: 'BDT'
}, { eventID: '{{ $viewContentEventId }}' });
</script>

{{-- TikTok Pixel: does nothing until a Pixel ID is saved in Admin → Settings --}}
<x-tiktok-pixel />
<script>
ttqTrack('ViewContent', {
    content_ids: @json(collect($catalog)->pluck('id')->map(fn ($id) => (string) $id)->all()),
    content_type: 'product',
    value: {{ $minPrice }},
    currency: 'BDT'
}, '{{ $viewContentEventId }}');
</script>

<style>
:root {
  --sea: #0b3640; --sea-d: #06252c; --sea-l: #14505c;
  --salt: #f1f5f2; --white: #fff;
  --kraft: #d8b377; --kraft-d: #8a6430; --kraft-l: #f6e9cd;
  --chili: #c4281b; --chili-d: #9a1d12;
  --haldi: #f5b81c; --haldi-d: #b98300;
  --ink: #14262b; --muted: #566a6e; --line: #d9e2de;
  --r: 14px;
  --serif: 'Noto Serif Bengali', 'Hind Siliguri', serif;
  --sans: 'Hind Siliguri', 'Noto Sans Bengali', sans-serif;
  --hole: var(--salt);
}
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
html { scroll-behavior: smooth; scroll-padding-top: 64px; }
body { background: var(--salt); color: var(--ink); font-family: var(--sans); font-size: 16px; line-height: 1.7; overflow-x: hidden; -webkit-font-smoothing: antialiased; padding-bottom: 88px; }
img { max-width: 100%; display: block; }
[hidden] { display: none !important; }
a { color: inherit; text-decoration: none; }
button, input, select, textarea { font-family: inherit; font-size: inherit; }
button { cursor: pointer; }
:focus-visible { outline: 3px solid var(--haldi); outline-offset: 2px; }
.wrap { max-width: 1080px; margin: 0 auto; padding: 0 16px; }
@media (prefers-reduced-motion: reduce) { html { scroll-behavior: auto; } * { animation: none !important; transition: none !important; } }

/* ── Top strip + nav ── */
.strip { background: var(--haldi); color: var(--sea-d); text-align: center; font-weight: 700; font-size: .86rem; padding: .45rem 1rem; }
.nav-bar { position: sticky; top: 0; z-index: 200; background: var(--white); border-bottom: 1px solid var(--line); }
.nav { max-width: 1080px; margin: 0 auto; padding: 9px 16px; display: flex; align-items: center; justify-content: space-between; gap: .6rem; }
.nav-logo img { height: 32px; max-width: 130px; width: auto; object-fit: contain; }
.nav-logo-text { font-family: var(--serif); font-weight: 800; font-size: 1.1rem; color: var(--sea); }
.nav-actions { display: flex; align-items: center; gap: .5rem; }
.wa-btn { display: inline-flex; align-items: center; gap: .4rem; font-weight: 700; font-size: .82rem; color: #0b6b3a; background: #e7f7ee; border: 1px solid #a9e0c1; padding: .4rem .8rem .4rem .45rem; border-radius: 30px; line-height: 1; white-space: nowrap; }
.wa-btn .wa-ico { width: 22px; height: 22px; fill: #25d366; flex-shrink: 0; }
.nav-order { background: var(--chili); color: #fff; border: 0; border-radius: 10px; font-weight: 700; font-size: .9rem; padding: .55rem 1rem; white-space: nowrap; }
@media (max-width: 520px) {
  .nav { gap: .4rem; padding: 9px 10px; }
  .nav-actions { gap: .35rem; }
  .wa-btn { font-size: .74rem; padding: .35rem .6rem .35rem .35rem; gap: .3rem; }
  .wa-btn .wa-ico { width: 20px; height: 20px; }
  .nav-order { font-size: .8rem; padding: .5rem .7rem; }
  .nav-logo img { height: 28px; max-width: 80px; }
}

/* ── Buttons ── */
.btn { display: inline-flex; align-items: center; justify-content: center; gap: .5rem; border: 0; border-radius: var(--r); font-weight: 700; font-size: 1.05rem; padding: .95rem 1.5rem; line-height: 1.3; text-align: center; transition: background .15s, transform .15s; }
.btn:active { transform: scale(.98); }
.btn-cta { background: var(--chili); color: #fff; box-shadow: 0 6px 0 var(--chili-d), 0 14px 22px rgba(196,40,27,.25); }
.btn-cta:hover { background: #d3301f; }
.btn-haldi { background: var(--haldi); color: var(--sea-d); box-shadow: 0 6px 0 var(--haldi-d); }
.btn-ghost { background: transparent; color: #fff; border: 1.5px solid rgba(255,255,255,.55); }
.btn small { display: block; font-weight: 500; font-size: .76rem; opacity: .92; }
.btn-block { width: 100%; }
.cta-row { display: flex; flex-wrap: wrap; gap: .8rem; }

/* ── Hero: woven-mat (পাটি) texture ── */
.hero { background-color: var(--sea-d); background-image: repeating-linear-gradient(45deg, rgba(255,255,255,.04) 0 7px, transparent 7px 14px), repeating-linear-gradient(-45deg, rgba(255,255,255,.04) 0 7px, transparent 7px 14px); color: #fff; padding: 34px 0 44px; --hole: var(--sea-d); }
.hero-grid { display: grid; gap: 28px; align-items: center; }
.hero h1 { font-family: var(--serif); font-weight: 800; font-size: clamp(1.9rem, 6.4vw, 3.1rem); line-height: 1.28; }
.hero-sub { margin-top: 12px; font-size: 1.05rem; color: #cfe3e5; max-width: 34em; }
.hero .cta-row { margin-top: 22px; }
.hero-note { margin-top: 14px; font-size: .86rem; color: #a9c8cc; }
.chit-list { display: grid; gap: 12px; }
.chit-title { font-family: var(--serif); font-weight: 700; color: var(--haldi); font-size: 1rem; margin-bottom: 2px; }
@media (min-width: 880px) {
  .hero { padding: 56px 0 64px; }
  .hero-grid { grid-template-columns: 1.25fr .75fr; gap: 48px; }
}

/* ── Kraft price chit (the page's signature element) ── */
.chit { position: relative; display: flex; align-items: center; justify-content: space-between; gap: 10px; width: 100%; text-align: left; background: var(--kraft-l); color: var(--ink); border: 1.5px dashed var(--kraft-d); border-radius: 10px; padding: .7rem .95rem .7rem 2.3rem; }
.chit::before { content: ""; position: absolute; left: .8rem; top: 50%; width: 12px; height: 12px; margin-top: -6px; border-radius: 50%; background: var(--hole); border: 1.5px solid var(--kraft-d); }
.chit b { font-family: var(--serif); font-size: 1.05rem; }
.chit span { font-size: .84rem; color: #5b4521; }
.chit em { font-style: normal; font-weight: 700; color: var(--chili-d); white-space: nowrap; }
button.chit:hover { background: #fff3d6; }

/* ── Sections ── */
.sec { padding: 44px 0; }
.sec-white { background: var(--white); }
.sec-sea { background: var(--sea); color: #fff; }
.sec-head { max-width: 640px; margin: 0 auto 26px; text-align: center; }
.sec-head h2 { font-family: var(--serif); font-weight: 800; font-size: clamp(1.45rem, 4.6vw, 2.15rem); line-height: 1.35; }
.sec-head p { margin-top: 6px; color: var(--muted); }
.sec-sea .sec-head p { color: #b6d2d5; }
.sec-cta { margin-top: 26px; display: flex; justify-content: center; }
.sec-cta .btn { min-width: min(100%, 340px); }

/* ── Product picker ── */
.pgrid { display: grid; gap: 18px; }
@media (min-width: 760px) { .pgrid { grid-template-columns: repeat(3, 1fr); align-items: start; } }
.pcard { background: var(--white); border: 1px solid var(--line); border-radius: 18px; overflow: hidden; box-shadow: 0 10px 28px rgba(11,54,64,.08); }
.pimg { position: relative; aspect-ratio: 1/1; background: linear-gradient(160deg, var(--sea-l), var(--sea-d)); }
.pimg img { width: 100%; height: 100%; object-fit: cover; }
.pimg-empty { width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; font-size: 4rem; }
.pfree { position: absolute; top: 10px; left: 10px; background: var(--haldi); color: var(--sea-d); font-weight: 700; font-size: .78rem; padding: .2rem .7rem; border-radius: 30px; }
.thumbs { display: flex; gap: 6px; padding: 8px 12px 0; }
.thumb { width: 44px; height: 44px; border: 2px solid transparent; border-radius: 8px; overflow: hidden; padding: 0; background: var(--salt); opacity: .7; }
.thumb img { width: 100%; height: 100%; object-fit: cover; }
.thumb.on { border-color: var(--chili); opacity: 1; }
.pbody { padding: 14px 14px 16px; }
.pname { font-family: var(--serif); font-weight: 800; font-size: 1.3rem; line-height: 1.3; }
.puse { font-size: .86rem; font-weight: 600; color: var(--chili-d); }
.pdesc { margin-top: 4px; font-size: .9rem; color: var(--muted); }
.tags { margin-top: 12px; display: grid; gap: 10px; --hole: var(--white); }

.tag { position: relative; display: flex; align-items: center; justify-content: space-between; gap: 8px; background: var(--kraft-l); border: 1.5px dashed var(--kraft-d); border-radius: 10px; padding: .6rem .7rem .6rem 2.1rem; transition: background .15s, border-color .15s; }
.tag::before { content: ""; position: absolute; left: .7rem; top: 50%; width: 12px; height: 12px; margin-top: -6px; border-radius: 50%; background: var(--hole); border: 1.5px solid var(--kraft-d); }
.tag.on { background: var(--haldi); border-style: solid; border-color: var(--haldi-d); }
.tag-w { font-weight: 700; font-size: 1.02rem; line-height: 1.2; }
.tag-p { font-family: var(--serif); font-weight: 800; font-size: 1.15rem; color: var(--chili-d); line-height: 1.2; }
.tag.on .tag-p { color: var(--sea-d); }
.tag-save { display: inline-block; margin-top: 2px; font-size: .72rem; font-weight: 700; color: #0b6b3a; background: #e7f7ee; border-radius: 30px; padding: 0 .55rem; }
.tag-ctl { flex-shrink: 0; }
.add-btn { background: var(--sea); color: #fff; border: 0; border-radius: 9px; font-weight: 700; font-size: .88rem; padding: .5rem .8rem; }
.add-btn:disabled { background: #9aa9ac; cursor: not-allowed; }
.stepper { display: flex; align-items: center; background: #fff; border-radius: 9px; border: 1.5px solid var(--sea); }
.stepper button { width: 36px; height: 36px; background: var(--sea); color: #fff; border: 0; font-size: 1.2rem; font-weight: 700; line-height: 1; }
.stepper button:first-child { border-radius: 6px 0 0 6px; }
.stepper button:last-child { border-radius: 0 6px 6px 0; }
.stepper span { min-width: 34px; text-align: center; font-weight: 700; font-variant-numeric: tabular-nums; }
.pick-note { text-align: center; margin-top: 22px; font-weight: 600; color: var(--muted); }

/* ── Trust ── */
.trust { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
.trust-item { text-align: center; padding: 16px 10px; background: var(--salt); border-radius: var(--r); border: 1px solid var(--line); }
.trust-item .ic { font-size: 1.7rem; line-height: 1.2; }
.trust-item b { display: block; font-family: var(--serif); font-size: .98rem; }
.trust-item p { font-size: .82rem; color: var(--muted); line-height: 1.5; }
@media (min-width: 760px) { .trust { grid-template-columns: repeat(4, 1fr); } }

/* ── Steps ── */
.steps { display: grid; gap: 12px; max-width: 760px; margin: 0 auto; }
.step { display: flex; gap: 14px; align-items: flex-start; background: var(--sea-l); border-radius: var(--r); padding: 14px 16px; }
.step-no { flex-shrink: 0; width: 38px; height: 38px; border-radius: 50%; background: var(--haldi); color: var(--sea-d); font-weight: 800; display: flex; align-items: center; justify-content: center; }
.step b { font-family: var(--serif); font-size: 1.02rem; display: block; }
.step p { font-size: .9rem; color: #cfe3e5; line-height: 1.55; }

/* ── Cooking ── */
.cook { display: grid; gap: 14px; }
@media (min-width: 760px) { .cook { grid-template-columns: repeat(3, 1fr); } }
.cook-card { background: var(--white); border: 1px solid var(--line); border-left: 5px solid var(--chili); border-radius: var(--r); padding: 16px; }
.cook-card h3 { font-family: var(--serif); font-size: 1.12rem; }
.cook-card p { font-size: .9rem; color: var(--muted); margin-top: 4px; }

/* ── Testimonials ── */
.tgrid { display: grid; gap: 14px; }
@media (min-width: 760px) { .tgrid { grid-template-columns: repeat(3, 1fr); } }
.tcard { background: var(--white); border: 1px solid var(--line); border-radius: var(--r); padding: 18px; }
.tcard p { font-size: .95rem; }
.tcard footer { margin-top: 10px; font-weight: 700; font-size: .88rem; }
.tcard footer span { color: var(--muted); font-weight: 500; }

/* ── FAQ ── */
.faq { max-width: 760px; margin: 0 auto; display: grid; gap: 10px; }
.faq-item { background: var(--white); border: 1px solid var(--line); border-radius: var(--r); overflow: hidden; }
.faq-q { width: 100%; display: flex; justify-content: space-between; align-items: center; gap: 12px; text-align: left; background: none; border: 0; padding: 14px 16px; font-weight: 700; font-size: .98rem; color: var(--ink); }
.faq-ic { width: 26px; height: 26px; border-radius: 50%; background: var(--salt); color: var(--chili); font-weight: 700; display: flex; align-items: center; justify-content: center; flex-shrink: 0; transition: transform .25s; }
.faq-item.open .faq-ic { transform: rotate(45deg); background: var(--chili); color: #fff; }
.faq-a { display: none; padding: 0 16px 14px; color: var(--muted); font-size: .94rem; }
.faq-item.open .faq-a { display: block; }

/* ── Order form ── */
.order-box { background: var(--white); border: 2px solid var(--sea); border-radius: 22px; overflow: hidden; box-shadow: 0 16px 40px rgba(11,54,64,.14); }
.order-head { background: var(--sea); color: #fff; text-align: center; padding: 20px 16px; }
.order-head h2 { font-family: var(--serif); font-weight: 800; font-size: clamp(1.2rem, 4vw, 1.7rem); line-height: 1.35; }
.order-head p { margin-top: 4px; font-size: .9rem; color: #b6d2d5; }
.order-body { padding: 18px 14px; }
.order-grid { display: grid; gap: 16px; }
.order-col { background: var(--salt); border: 1px solid var(--line); border-radius: 16px; padding: 16px; }
.order-col h3 { font-family: var(--serif); font-size: 1.05rem; color: var(--sea); padding-bottom: .55rem; margin-bottom: .9rem; border-bottom: 1px solid var(--line); }
@media (min-width: 900px) { .order-body { padding: 28px; } .order-grid { grid-template-columns: 1.1fr .9fr; } }
.field { margin-bottom: 13px; }
.field label { display: block; font-weight: 600; font-size: .9rem; margin-bottom: .3rem; }
.field .req { color: var(--chili); }
.field .opt { color: #8a9a9d; font-weight: 400; }
input[type=text], input[type=tel], input[type=email], textarea { width: 100%; padding: .78rem .95rem; border: 1.5px solid var(--line); border-radius: 11px; background: #fff; font-size: 1rem; }
input:focus, textarea:focus { outline: none; border-color: var(--sea-l); box-shadow: 0 0 0 3px rgba(20,80,92,.15); }
textarea { min-height: 70px; resize: vertical; }
.two { display: grid; grid-template-columns: 1fr 1fr; gap: .8rem; }
.hint { font-size: .8rem; color: var(--kraft-d); font-weight: 600; margin-top: .3rem; }
.zones { display: grid; grid-template-columns: 1fr 1fr; gap: .5rem; }
.zone { border: 1.5px solid var(--line); border-radius: 11px; background: #fff; padding: .6rem .75rem; cursor: pointer; }
.zone input { display: none; }
.zone.active { border-color: var(--sea); background: #e6f1f2; box-shadow: inset 0 0 0 1px var(--sea); }
.zone b { display: block; font-size: .92rem; }
.zone span { font-size: .8rem; color: var(--muted); }

.cart-lines { display: grid; gap: 8px; margin-bottom: 12px; }
.cart-line { display: flex; align-items: center; justify-content: space-between; gap: 8px; background: #fff; border: 1px solid var(--line); border-radius: 11px; padding: .55rem .7rem; }
.cart-line b { display: block; font-size: .92rem; line-height: 1.3; }
.cart-line span { font-size: .8rem; color: var(--muted); }
.cart-line .lt { font-weight: 700; color: var(--sea); white-space: nowrap; }
.cart-line .stepper button { width: 30px; height: 30px; }
.cart-empty { text-align: center; padding: 16px 10px; background: #fff; border: 1.5px dashed var(--kraft-d); border-radius: 12px; margin-bottom: 12px; }
.cart-empty p { font-weight: 600; margin-bottom: 10px; }
.totals { display: grid; gap: 6px; font-size: .95rem; }
.totals .row { display: flex; justify-content: space-between; color: var(--muted); }
.totals .row b { color: var(--ink); }
.totals .grand { border-top: 1.5px dashed var(--kraft-d); margin-top: 4px; padding-top: 10px; font-family: var(--serif); font-weight: 800; font-size: 1.2rem; color: var(--sea); }
.totals .grand b { color: var(--chili-d); }
.free-note { margin-top: 10px; text-align: center; font-weight: 700; font-size: .88rem; color: #0b6b3a; background: #e7f7ee; border-radius: 10px; padding: .4rem; }
.error { display: none; margin-top: 12px; color: #b3261e; font-weight: 600; font-size: .92rem; }
.cod-note { text-align: center; margin-top: .6rem; font-size: .84rem; color: var(--muted); }
#submitBtn:disabled { opacity: .65; }
.trust-bar { display: flex; flex-wrap: wrap; justify-content: space-around; gap: .4rem 1rem; padding: 14px; background: var(--salt); border-top: 1px solid var(--line); font-weight: 600; font-size: .85rem; color: var(--sea); }

/* ── Footer ── */
.foot { background: var(--sea-d); color: #9bbcc0; text-align: center; padding: 26px 16px; font-size: .85rem; }
.foot b { display: block; color: #fff; font-family: var(--serif); font-size: 1.1rem; }

/* ── Sticky cart bar ── */
.sbar { position: fixed; left: 0; right: 0; bottom: 0; z-index: 300; background: var(--white); border-top: 2px solid var(--sea); box-shadow: 0 -10px 26px rgba(11,54,64,.16); padding: .55rem .8rem; transition: transform .25s, opacity .25s; }
.sbar-in { max-width: 560px; margin: 0 auto; display: flex; align-items: center; gap: .7rem; }
.sbar-info { line-height: 1.2; min-width: 0; }
.sbar-info b { display: block; font-family: var(--serif); font-size: 1.15rem; color: var(--sea); white-space: nowrap; }
.sbar-info span { font-size: .78rem; color: var(--muted); white-space: nowrap; }
.sbar .btn { flex: 1; padding: .8rem 1rem; font-size: 1rem; box-shadow: 0 4px 0 var(--chili-d); }
.sbar.bump { animation: bump .35s; }
@keyframes bump { 40% { transform: translateY(-6px); } }

.toast { position: fixed; left: 50%; bottom: 96px; transform: translate(-50%, 20px); background: var(--sea-d); color: #fff; font-weight: 600; font-size: .9rem; padding: .55rem 1.1rem; border-radius: 30px; opacity: 0; pointer-events: none; transition: opacity .2s, transform .2s; z-index: 400; max-width: 90vw; text-align: center; }
.toast.show { opacity: 1; transform: translate(-50%, 0); }

.wa-float { position: fixed; right: 12px; bottom: 92px; z-index: 290; height: 48px; padding: 0 16px 0 12px; display: inline-flex; align-items: center; gap: .5rem; background: #25d366; color: #fff; border-radius: 30px; box-shadow: 0 8px 20px rgba(0,0,0,.25); font-weight: 700; font-size: .92rem; white-space: nowrap; line-height: 1; font-variant-numeric: tabular-nums; }
.wa-float .wa-ico { width: 28px; height: 28px; fill: #fff; flex-shrink: 0; }

.btn-wa { background: #25d366; color: #fff; box-shadow: 0 6px 0 #168a45; }
.btn-wa:hover { background: #2fdc72; }
.btn-wa .wa-ico { width: 26px; height: 26px; fill: #fff; flex-shrink: 0; }
</style>
</head>
<body>

{{-- Shared WhatsApp glyph --}}
<svg width="0" height="0" style="position:absolute" aria-hidden="true" focusable="false">
  <symbol id="wa-icon" viewBox="0 0 24 24">
    <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/>
  </symbol>
</svg>

<div class="strip">
  @if($allFree)
    🚚 সারা বাংলাদেশে ফ্রি ডেলিভারি, আর ক্যাশ অন ডেলিভারিতে টাকা দিন পণ্য হাতে পেয়ে
  @else
    💵 ক্যাশ অন ডেলিভারি: পণ্য হাতে পেয়ে, খুলে দেখে টাকা দিন
  @endif
</div>

<div class="nav-bar">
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
      <button type="button" class="nav-order" onclick="goOrder()">অর্ডার করুন</button>
    </div>
  </nav>
</div>

{{-- ══ HERO ══ --}}
<header class="hero">
  <div class="wrap hero-grid">
    <div>
      <h1>বাঙালির ভাতের পাতে আসল শুঁটকির স্বাদ, এবার ঘরে বসেই</h1>
      <p class="hero-sub">ছুরি, লইট্টা আর রূপচাঁদা — যে মাছ, যত ওজন, যেভাবে খুশি মিলিয়ে নিন। ৫০০ গ্রাম বা ১ কেজি, দুটোই আছে। পণ্য হাতে পেয়ে টাকা দিন।</p>
      <div class="cta-row">
        <button type="button" class="btn btn-cta" onclick="goShop()">
          <span>পছন্দের শুঁটকি বেছে নিন<small>৳{{ number_format($minPrice, 0) }} থেকে শুরু</small></span>
        </button>
        @if($whatsappDigits)
        <a class="btn btn-wa" href="https://wa.me/{{ $whatsappDigits }}" target="_blank" rel="noopener">
  <svg class="wa-ico" aria-hidden="true"><use href="#wa-icon"/></svg>
  <span>WhatsApp-এ জিজ্ঞেস করুন<small>{{ $whatsappDisplay }}</small></span>
</a>
        @endif
      </div>
      <p class="hero-note">কোনো অগ্রিম টাকা লাগবে না। অর্ডারের পর আমরা ফোন করে নিশ্চিত করব।</p>
    </div>

    <div class="chit-list" aria-label="দামের তালিকা">
      <div class="chit-title">আজকের দাম</div>
      @foreach($catalog as $p)
        @php $first = $p['variants'][0]; @endphp
        <button type="button" class="chit" onclick="goProduct('{{ $p['slug'] }}')">
          <div><b>{{ $p['display_name'] }}</b><br><span>{{ $first['weight_label'] }} থেকে</span></div>
          <em>৳{{ number_format($first['price'], 0) }}</em>
        </button>
      @endforeach
    </div>
  </div>
</header>

{{-- ══ PRODUCT PICKER ══ --}}
<section class="sec" id="shop">
  <div class="wrap">
    <div class="sec-head">
      <h2>পছন্দের শুঁটকি আর ওজন বেছে নিন</h2>
      <p>এক অর্ডারে একাধিক মাছ ও ওজন নিতে পারবেন। পছন্দের প্যাকেজ সিলেক্ট করুন।</p>
    </div>

    <div class="pgrid">
      @foreach($catalog as $p)
        @php $c = $copy[$p['slug']] ?? ['use' => '', 'blurb' => '']; @endphp
        <article class="pcard" id="p-{{ $p['slug'] }}">
          <div class="pimg">
            @if(! empty($p['images']))
              <img src="{{ $p['images'][0] }}" alt="{{ $p['display_name'] }}" @if(! $loop->first) loading="lazy" @endif>
            @else
              <div class="pimg-empty" aria-hidden="true">🐟</div>
            @endif
            @if($p['is_free_shipping'])
              <span class="pfree">ফ্রি ডেলিভারি</span>
            @endif
          </div>
          @if(count($p['images']) > 1)
            <div class="thumbs">
              @foreach($p['images'] as $i => $img)
                <button type="button" class="thumb {{ $i === 0 ? 'on' : '' }}" data-src="{{ $img }}" onclick="swapImg(this)" aria-label="ছবি {{ $i + 1 }}"><img src="{{ $img }}" alt="" loading="lazy"></button>
              @endforeach
            </div>
          @endif

          <div class="pbody">
            <h3 class="pname">{{ $p['display_name'] }}</h3>
            <div class="puse">{{ $c['use'] }}</div>
            <p class="pdesc">{{ $c['blurb'] }}</p>

            <div class="tags">
              @foreach($p['variants'] as $v)
                <div class="tag" data-variant="{{ $v['id'] }}">
                  <div>
                    <div class="tag-w">{{ $v['weight_label'] }}</div>
                    <div class="tag-p">৳{{ number_format($v['price'], 0) }}</div>
                    @if($v['saving'] > 0)
                      <span class="tag-save">৳{{ number_format($v['saving'], 0) }} সাশ্রয়</span>
                    @endif
                  </div>
                  <div class="tag-ctl">
                    @if($v['in_stock'])
                      <button type="button" class="add-btn" data-add onclick="changeQty({{ $v['id'] }}, 1)">+ সিলেক্ট করুন</button>
                      <div class="stepper" data-stepper hidden>
                        <button type="button" onclick="changeQty({{ $v['id'] }}, -1)" aria-label="কমান">−</button>
                        <span data-qty>0</span>
                        <button type="button" onclick="changeQty({{ $v['id'] }}, 1)" aria-label="বাড়ান">+</button>
                      </div>
                    @else
                      <button type="button" class="add-btn" disabled>স্টক শেষ</button>
                    @endif
                  </div>
                </div>
              @endforeach
            </div>
          </div>
        </article>
      @endforeach
    </div>

    <div class="sec-cta">
      <button type="button" class="btn btn-cta" onclick="goOrder()">
        <span id="shopCtaText">অর্ডার কনফার্ম করুন</span>
      </button>
    </div>
  </div>
</section>

{{-- ══ TRUST ══ --}}
<section class="sec sec-white">
  <div class="wrap">
    <div class="sec-head"><h2>কেন নিশ্চিন্তে অর্ডার করবেন?</h2></div>
    <div class="trust">
      <div class="trust-item"><div class="ic">💵</div><b>ক্যাশ অন ডেলিভারি</b><p>অগ্রিম টাকা নয়, পণ্য হাতে পেয়ে পরিশোধ</p></div>
      <div class="trust-item"><div class="ic">📦</div><b>খুলে দেখে নিন</b><p>ডেলিভারি ম্যানের সামনে পণ্য দেখে টাকা দিন</p></div>
      <div class="trust-item"><div class="ic">📞</div><b>ফোনে নিশ্চিতকরণ</b><p>অর্ডারের পর আমরা কল করে ঠিকানা মিলিয়ে নিই</p></div>
      <div class="trust-item"><div class="ic">🚚</div><b>সারা দেশে ডেলিভারি</b><p>@if($allFree)ডেলিভারি চার্জ ফ্রি@else ঢাকা ও ঢাকার বাইরে সব জায়গায়@endif</p></div>
    </div>
    <div class="sec-cta">
      <button type="button" class="btn btn-cta" onclick="goShop()"><span>এখনই শুঁটকি বেছে নিন</span></button>
    </div>
  </div>
</section>

{{-- ══ HOW IT WORKS ══ --}}
<section class="sec sec-sea">
  <div class="wrap">
    <div class="sec-head">
      <h2>অর্ডার করা খুব সহজ, ৪টি ধাপে</h2>
      <p>কোনো ঝামেলা নেই, কোনো অগ্রিম টাকাও নেই।</p>
    </div>
    <div class="steps">
      <div class="step"><div class="step-no">১</div><div><b>মাছ আর ওজন বেছে নিন</b><p>ছুরি, লইট্টা বা রূপচাঁদা। ৫০০ গ্রাম অথবা ১ কেজি, একাধিক মিলিয়েও নিতে পারেন।</p></div></div>
      <div class="step"><div class="step-no">২</div><div><b>নাম, মোবাইল আর ঠিকানা দিন</b><p>নিচের ফর্মে তথ্য দিয়ে “অর্ডার কনফার্ম করুন” চাপুন।</p></div></div>
      <div class="step"><div class="step-no">৩</div><div><b>আমরা ফোন করব</b><p>অর্ডার আর ঠিকানা নিশ্চিত করতে আপনাকে কল করা হবে।</p></div></div>
      <div class="step"><div class="step-no">৪</div><div><b>হাতে পেয়ে টাকা দিন</b><p>পণ্য খুলে দেখে ডেলিভারি ম্যানকে টাকা পরিশোধ করুন।</p></div></div>
    </div>
    <div class="sec-cta">
      <button type="button" class="btn btn-haldi" onclick="goOrder()"><span>অর্ডার শুরু করুন</span></button>
    </div>
  </div>
</section>

{{-- ══ COOKING IDEAS ══ --}}
<section class="sec">
  <div class="wrap">
    <div class="sec-head">
      <h2>ভর্তা, ভুনা বা ঝাল, যেভাবে খুশি রাঁধুন</h2>
      <p>রান্নার আগে শুঁটকি ভালোভাবে পরিষ্কার করে ধুয়ে নিন। এরপর পছন্দমতো মসলায় রান্না করুন।</p>
    </div>
    <div class="cook">
      <div class="cook-card"><h3>শুঁটকি ভর্তা</h3><p>পেঁয়াজ, রসুন আর কাঁচা মরিচের সঙ্গে ভর্তা। গরম ভাতে অসাধারণ।</p></div>
      <div class="cook-card"><h3>শুঁটকি ভুনা</h3><p>পেঁয়াজ-মসলা কষিয়ে ধীরে ভুনা করুন। ছুটির দিনের দুপুরের আয়োজন।</p></div>
      <div class="cook-card"><h3>ঝাল রান্না</h3><p>মরিচের ঝালে জমে ওঠা দেশি রেসিপি। ভাতের সঙ্গে বাড়তি এক প্লেট লাগবেই।</p></div>
    </div>
    <div class="sec-cta">
      <button type="button" class="btn btn-cta" onclick="goShop()"><span>আমার শুঁটকি বেছে নিই</span></button>
    </div>
  </div>
</section>

{{-- ══ TESTIMONIALS (renders only when real feedback is added at the top of this file) ══ --}}
@if(! empty($testimonials))
<section class="sec sec-white">
  <div class="wrap">
    <div class="sec-head"><h2>ক্রেতারা যা বলছেন</h2></div>
    <div class="tgrid">
      @foreach($testimonials as $t)
        <blockquote class="tcard">
          <p>“{{ $t['text'] }}”</p>
          <footer>{{ $t['name'] }} <span>{{ $t['place'] ?? '' }}</span></footer>
        </blockquote>
      @endforeach
    </div>
  </div>
</section>
@endif

{{-- ══ FAQ ══ --}}
<section class="sec @if(empty($testimonials)) sec-white @endif">
  <div class="wrap">
    <div class="sec-head"><h2>সাধারণ কিছু প্রশ্ন</h2></div>
    <div class="faq">
      <div class="faq-item open">
        <button type="button" class="faq-q" onclick="toggleFaq(this)">একই অর্ডারে ছুরি, লইট্টা আর রূপচাঁদা একসাথে নেওয়া যাবে?<span class="faq-ic">+</span></button>
        <div class="faq-a">জি, যাবে। প্রতিটি মাছে ৫০০ গ্রাম বা ১ কেজি আলাদাভাবে বেছে নিন। সব মিলিয়ে একটি অর্ডার হবে।</div>
      </div>
      <div class="faq-item">
        <button type="button" class="faq-q" onclick="toggleFaq(this)">ক্যাশ অন ডেলিভারি আছে?<span class="faq-ic">+</span></button>
        <div class="faq-a">হ্যাঁ। কোনো অগ্রিম টাকা লাগবে না। পণ্য হাতে পেয়ে, খুলে দেখে টাকা দিন।</div>
      </div>
      <div class="faq-item">
        <button type="button" class="faq-q" onclick="toggleFaq(this)">ডেলিভারি চার্জ কত?<span class="faq-ic">+</span></button>
        <div class="faq-a">
          @if($allFree)
            সব অর্ডারে ডেলিভারি ফ্রি।
          @elseif($anyFree)
            যে পণ্যে “ফ্রি ডেলিভারি” লেখা আছে সেগুলো ফ্রি। অন্য পণ্য থাকলে এলাকা অনুযায়ী চার্জ লাগে, যা অর্ডার ফর্মে দেখতে পাবেন।
          @else
            ডেলিভারি এলাকা অনুযায়ী চার্জ লাগে। এলাকা বাছাই করলেই অর্ডার ফর্মে মোট দাম দেখতে পাবেন।
          @endif
        </div>
      </div>
      <div class="faq-item">
        <button type="button" class="faq-q" onclick="toggleFaq(this)">রান্নার আগে কী করতে হবে?<span class="faq-ic">+</span></button>
        <div class="faq-a">শুঁটকি ভালোভাবে পরিষ্কার করে প্রয়োজনমতো ধুয়ে নিন। এরপর পছন্দ অনুযায়ী পেঁয়াজ, রসুন, কাঁচা মরিচ ও মসলা দিয়ে রান্না করুন।</div>
      </div>
      <div class="faq-item">
        <button type="button" class="faq-q" onclick="toggleFaq(this)">কীভাবে সংরক্ষণ করব?<span class="faq-ic">+</span></button>
        <div class="faq-a">ঠান্ডা ও শুকনো জায়গায়, বাতাস ঢোকে না এমন কৌটায় রাখুন। সরাসরি রোদ ও ভেজা জায়গা থেকে দূরে রাখুন।</div>
      </div>
      <div class="faq-item">
        <button type="button" class="faq-q" onclick="toggleFaq(this)">অর্ডারের পর কী হবে?<span class="faq-ic">+</span></button>
        <div class="faq-a">আমরা আপনাকে ফোন করে অর্ডার ও ঠিকানা নিশ্চিত করব। এরপর পণ্য আপনার ঠিকানায় পাঠানো হবে।</div>
      </div>
    </div>
    <div class="sec-cta">
      <button type="button" class="btn btn-cta" onclick="goOrder()"><span>অর্ডার করতে চাই</span></button>
    </div>
  </div>
</section>

{{-- ══ ORDER FORM ══ --}}
<section class="sec" id="order">
  <div class="wrap" style="max-width:960px;">
    <div class="order-box">
      <div class="order-head">
        <h2>অর্ডার নিশ্চিত করতে নিচের তথ্য দিন</h2>
        <p>কোনো অগ্রিম টাকা নয়। পণ্য হাতে পেয়ে টাকা দিন।</p>
      </div>

      <div class="order-body">
        <form id="orderForm" novalidate>
          <div style="position:absolute; left:-9999px;" aria-hidden="true">
            <input type="text" name="hp_website" tabindex="-1" autocomplete="off">
          </div>

          <div class="order-grid">
            {{-- Delivery details --}}
            <div class="order-col">
              <h3>ডেলিভারির তথ্য</h3>

              <div class="field">
                <label for="f-name">আপনার নাম <span class="req">*</span></label>
                <input id="f-name" type="text" name="name" placeholder="যেমন: রহিম উদ্দিন" autocomplete="name" required>
              </div>

              @if($fieldPhoneVisible)
              <div class="field">
                <label for="f-phone">মোবাইল নম্বর @if($fieldPhoneRequired)<span class="req">*</span>@else<span class="opt">(ঐচ্ছিক)</span>@endif</label>
                <input id="f-phone" type="tel" inputmode="numeric" name="phone" placeholder="01XXXXXXXXX" autocomplete="tel" @if($fieldPhoneRequired) required @endif>
                <p class="hint">📞 অর্ডার নিশ্চিত করতে আমরা কল করব, তাই সঠিক নম্বর দিন।</p>
              </div>
              @endif

              @if($fieldEmailVisible)
              <div class="field">
                <label for="f-email">ইমেইল @if($fieldEmailRequired)<span class="req">*</span>@else<span class="opt">(ঐচ্ছিক)</span>@endif</label>
                <input id="f-email" type="email" name="email" placeholder="you@example.com" autocomplete="email" @if($fieldEmailRequired) required @endif>
              </div>
              @endif

              @if($fieldAddressVisible)
              <div class="field">
                <label for="f-address">বিস্তারিত ঠিকানা @if($fieldAddressRequired)<span class="req">*</span>@else<span class="opt">(ঐচ্ছিক)</span>@endif</label>
                <textarea id="f-address" name="address" placeholder="বাড়ি নং, রোড, গ্রাম/এলাকা, উপজেলা" autocomplete="street-address" @if($fieldAddressRequired) required @endif></textarea>
              </div>
              @endif

              @if($fieldCityVisible || $fieldPostalVisible)
              <div class="two">
                @if($fieldCityVisible)
                <div class="field">
                  <label for="f-city">জেলা @if($fieldCityRequired)<span class="req">*</span>@else<span class="opt">(ঐচ্ছিক)</span>@endif</label>
                  <input id="f-city" type="text" name="city" placeholder="যেমন: ঢাকা" @if($fieldCityRequired) required @endif>
                </div>
                @endif
                @if($fieldPostalVisible)
                <div class="field">
                  <label for="f-thana">থানা @if($fieldPostalRequired)<span class="req">*</span>@else<span class="opt">(ঐচ্ছিক)</span>@endif</label>
                  <input id="f-thana" type="text" name="thana" placeholder="যেমন: ধানমন্ডি" @if($fieldPostalRequired) required @endif>
                </div>
                @endif
              </div>
              @endif

              @if($fieldZoneVisible && $zones->isNotEmpty())
              <div class="field">
                <label>ডেলিভারি এলাকা @if($fieldZoneRequired)<span class="req">*</span>@else<span class="opt">(ঐচ্ছিক)</span>@endif</label>
                <div class="zones" id="zoneGrid">
                  @foreach($zones as $zone)
                    <label class="zone" onclick="selectZone(this)">
                      <input type="radio" name="shipping_zone_id" value="{{ $zone->id }}" data-base="{{ $zone->base_charge }}" data-perkg="{{ $zone->per_kg_charge }}" data-freeabove="{{ $zone->free_above ?? '' }}">
                      <b>{{ $zone->name }}</b>
                      <span class="zone-cost">@if($allFree) ফ্রি @else ৳{{ number_format($zone->base_charge, 0) }} @endif</span>
                    </label>
                  @endforeach
                </div>
              </div>
              @endif

              @if($fieldNotesVisible)
              <div class="field" style="margin-bottom:0;">
                <label for="f-notes">বিশেষ নির্দেশনা <span class="opt">(ঐচ্ছিক)</span></label>
                <textarea id="f-notes" name="notes" placeholder="কোনো বিশেষ কথা থাকলে লিখুন"></textarea>
              </div>
              @endif
            </div>

            {{-- Cart summary --}}
            <div class="order-col">
              <h3>আপনার অর্ডার</h3>

              <div id="cartLines" class="cart-lines"></div>
              <div id="cartEmpty" class="cart-empty">
                <p>এখনো কিছু বেছে নেননি</p>
                <button type="button" class="btn btn-haldi" onclick="goShop()">শুঁটকি বেছে নিন</button>
              </div>

              <div class="totals">
                <div class="row"><span>মোট ওজন</span><b id="weightAmount">০</b></div>
                <div class="row"><span>সাব-টোটাল</span><b id="subtotalAmount">৳0</b></div>
                <div class="row"><span>ডেলিভারি চার্জ</span><b id="shippingAmount">৳0</b></div>
                <div class="row grand"><span>সর্বমোট</span><b id="totalAmount">৳0</b></div>
              </div>
              <p class="free-note" id="freeNote" hidden>🎉 আপনার অর্ডারে ডেলিভারি চার্জ ফ্রি!</p>

              <p class="error" id="errorMsg"></p>
              <button type="submit" id="submitBtn" class="btn btn-cta btn-block" style="margin-top:14px;">অর্ডার কনফার্ম করুন</button>
              <p class="cod-note">✅ অগ্রিম পেমেন্ট নয়, পণ্য হাতে পেয়ে টাকা দিন</p>
@if($whatsappDigits)
<a class="btn btn-wa btn-block" style="margin-top:12px;" href="https://wa.me/{{ $whatsappDigits }}" target="_blank" rel="noopener">
  <svg class="wa-ico" aria-hidden="true"><use href="#wa-icon"/></svg>
  <span>অর্ডারে সমস্যা? WhatsApp করুন<small>{{ $whatsappDisplay }}</small></span>
</a>
@endif
            </div>
          </div>
        </form>
      </div>

      <div class="trust-bar">
        <span>💵 ক্যাশ অন ডেলিভারি</span>
        <span>📦 খুলে দেখে টাকা দিন</span>
        <span>🚚 সারা বাংলাদেশে</span>
      </div>
    </div>
  </div>
</section>

<footer class="foot">
  <b>{{ $storeName }}</b>
  © {{ date('Y') }} {{ $storeName }}, সকল স্বত্ব সংরক্ষিত
</footer>

{{-- ══ STICKY CART BAR ══ --}}
<div class="sbar" id="stickyBar" style="opacity:0; transform:translateY(100%); pointer-events:none;">
  <div class="sbar-in">
    <div class="sbar-info">
      <b id="sbarTotal">৳{{ number_format($minPrice, 0) }}</b>
      <span id="sbarLabel">থেকে শুরু</span>
    </div>
    <button type="button" class="btn btn-cta" id="sbarBtn" onclick="goOrder()">শুঁটকি বেছে নিন</button>
  </div>
</div>

<div class="toast" id="toast" role="status" aria-live="polite"></div>

@if($whatsappDigits)
<a href="https://wa.me/{{ $whatsappDigits }}" target="_blank" rel="noopener" class="wa-float" aria-label="WhatsApp: {{ $whatsappDisplay }}">
  <svg class="wa-ico" aria-hidden="true"><use href="#wa-icon"/></svg>
  <span>{{ $whatsappDisplay }}</span>
</a>
@endif

<script>
// ───────────────────────── Data (live from DB) ─────────────────────────
const CATALOG = @json($catalog);
const VARIANTS = {};
CATALOG.forEach(p => p.variants.forEach(v => {
  VARIANTS[v.id] = Object.assign({}, v, { product_id: p.id, product_name: p.display_name, free: !!p.is_free_shipping });
}));
const MAX_QTY = 20;
const MIN_PRICE = {{ $minPrice }};
const cart = {}; // variantId -> quantity

// ───────────────────────── Helpers ─────────────────────────
const bn  = s => String(s).replace(/\d/g, d => '০১২৩৪৫৬৭৮৯'[d]);
const fmt = n => '৳' + Math.round(n).toLocaleString('en-US');
const uuid = () => (self.crypto && crypto.randomUUID) ? crypto.randomUUID() : (Date.now() + '-' + Math.random());
const CSRF = '{{ csrf_token() }}';

function postJson(url, body) {
  return fetch(url, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
    body: JSON.stringify(body)
  });
}

function weightText(kg) {
  if (kg < 1) return bn(Math.round(kg * 1000)) + ' গ্রাম';
  return bn(String(parseFloat(kg.toFixed(2)))) + ' কেজি';
}

let toastTimer = null;
function toast(msg) {
  const el = document.getElementById('toast');
  el.textContent = msg;
  el.classList.add('show');
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => el.classList.remove('show'), 1800);
}

function cartArray() {
  return Object.keys(cart).filter(id => cart[id] > 0).map(id => ({ variant_id: parseInt(id, 10), quantity: cart[id] }));
}

function totals() {
  let subtotal = 0, weight = 0, count = 0, allFree = true;
  const lines = cartArray();
  lines.forEach(l => {
    const v = VARIANTS[l.variant_id];
    subtotal += v.price * l.quantity;
    weight   += v.weight_kg * l.quantity;
    count    += l.quantity;
    if (!v.free) allFree = false;
  });
  if (!lines.length) allFree = false;
  return { lines, subtotal, weight, count, allFree };
}

// ───────────────────────── Navigation / CTAs ─────────────────────────
function goShop()  { document.getElementById('shop').scrollIntoView({ behavior: 'smooth' }); }
function goProduct(slug) { document.getElementById('p-' + slug).scrollIntoView({ behavior: 'smooth', block: 'start' }); }
function goOrder() {
  if (!cartArray().length) { toast('আগে পছন্দের শুঁটকি বেছে নিন'); goShop(); return; }
  document.getElementById('order').scrollIntoView({ behavior: 'smooth' });
  setTimeout(() => document.querySelector('input[name=name]')?.focus({ preventScroll: true }), 600);
}
function swapImg(btn) {
  const card = btn.closest('.pcard');
  card.querySelector('.pimg img').src = btn.dataset.src;
  card.querySelectorAll('.thumb').forEach(t => t.classList.toggle('on', t === btn));
}
function toggleFaq(btn) {
  const item = btn.closest('.faq-item');
  const wasOpen = item.classList.contains('open');
  document.querySelectorAll('.faq-item.open').forEach(el => el.classList.remove('open'));
  if (!wasOpen) item.classList.add('open');
}

// ───────────────────────── Facebook Pixel + CAPI ─────────────────────────
let addToCartFired = false;
function fireAddToCart(variantId) {
  if (addToCartFired) return;
  addToCartFired = true;
  const v = VARIANTS[variantId];
  const eventId = uuid();
  if (typeof fbq !== 'undefined') {
    fbq('track', 'AddToCart', { content_ids: [String(v.product_id)], content_type: 'product', value: v.price, currency: 'BDT' }, { eventID: eventId });
  }
  ttqTrack('AddToCart', { content_ids: [String(v.product_id)], content_type: 'product', value: v.price, currency: 'BDT' }, eventId);
  postJson('{{ route('shutki.add-to-cart') }}', { event_id: eventId, variant_id: variantId }).catch(() => {});
}

let initiateCheckoutFired = false;
function fireInitiateCheckout() {
  if (initiateCheckoutFired) return;
  initiateCheckoutFired = true;
  const t = totals();
  const ids = t.lines.length
    ? [...new Set(t.lines.map(l => String(VARIANTS[l.variant_id].product_id)))]
    : CATALOG.map(p => String(p.id));
  const eventId = uuid();
  if (typeof fbq !== 'undefined') {
    fbq('track', 'InitiateCheckout', { content_ids: ids, content_type: 'product', value: t.subtotal, currency: 'BDT' }, { eventID: eventId });
  }
  ttqTrack('InitiateCheckout', { content_ids: ids, content_type: 'product', value: t.subtotal, currency: 'BDT' }, eventId);
  postJson('{{ route('shutki.initiate-checkout') }}', { event_id: eventId, cart: t.lines }).catch(() => {});
}
document.getElementById('orderForm').addEventListener('input', fireInitiateCheckout, { once: true });

document.querySelectorAll('.wa-btn, .wa-float, .btn-wa').forEach(el => {
  el.addEventListener('click', () => {
    ttqTrack('Contact', { content_name: 'WhatsApp — Shutki Landing' });
    if (typeof fbq !== 'undefined') fbq('track', 'Contact', { content_name: 'WhatsApp — Shutki Landing' });
  });
});

// ───────────────────────── Cart ─────────────────────────
function changeQty(variantId, delta) {
  const v = VARIANTS[variantId];
  if (!v || !v.in_stock) return;
  const current = cart[variantId] || 0;
  const next = Math.max(0, Math.min(MAX_QTY, current + delta));
  if (next === current) return;
  cart[variantId] = next;
  if (next === 0) delete cart[variantId];

  if (delta > 0 && current === 0) {
    toast(v.product_name + ' (' + v.weight_label + ') যোগ হয়েছে');
    fireAddToCart(variantId);
  }

  render(true);
  scheduleAutosave();
  scheduleQuote();
}

function removeLine(variantId) { delete cart[variantId]; render(false); scheduleAutosave(); scheduleQuote(); }

// ───────────────────────── Shipping ─────────────────────────
const zoneInputs = Array.from(document.querySelectorAll('input[name=shipping_zone_id]'));
const hasZones = zoneInputs.length > 0;

// Delivery charges come from the server (ShippingZone::calculateCharge), so the
// amount shown here is always the amount that will be charged.
let quotes = {};          // zoneId -> charge
let quotesSig = null;     // the cart these quotes belong to
let quotesFailed = false;
let quoteTimer = null;
let quoteReq = 0;

function cartSig() { return JSON.stringify(cartArray()); }

function scheduleQuote() {
  clearTimeout(quoteTimer);
  quoteTimer = setTimeout(fetchQuotes, 250);
}

async function fetchQuotes() {
  const sig = cartSig();
  const t = totals();

  if (!t.lines.length || t.allFree || !hasZones) {
    quotes = {}; quotesSig = sig; quotesFailed = false;
    render(false);
    return;
  }

  const reqId = ++quoteReq;
  try {
    const res = await postJson('{{ route('shutki.shipping-quote') }}', { cart: t.lines });
    if (!res.ok) throw new Error('quote failed');
    const data = await res.json();
    if (reqId !== quoteReq) return; // a newer request took over
    quotes = data.quotes || {};
    quotesFailed = false;
  } catch (e) {
    if (reqId !== quoteReq) return;
    quotes = {};
    quotesFailed = true;
  }

  quotesSig = sig;
  render(false);
}
function selectZone(label) {
  document.querySelectorAll('#zoneGrid .zone').forEach(el => el.classList.remove('active'));
  label.classList.add('active');
  label.querySelector('input[type=radio]').checked = true;
  render(false);
  scheduleAutosave();
}

// ───────────────────────── Render ─────────────────────────
function render(bumpBar) {
  const t = totals();

  // Product-card tags
  document.querySelectorAll('.tag[data-variant]').forEach(tag => {
    const id = tag.dataset.variant;
    const qty = cart[id] || 0;
    tag.classList.toggle('on', qty > 0);
    const add = tag.querySelector('[data-add]');
    const stepper = tag.querySelector('[data-stepper]');
    if (add && stepper) {
      add.hidden = qty > 0;
      stepper.hidden = qty === 0;
      stepper.querySelector('[data-qty]').textContent = bn(qty);
    }
  });

  // Cart lines inside the order form
  const linesEl = document.getElementById('cartLines');
  linesEl.innerHTML = t.lines.map(l => {
    const v = VARIANTS[l.variant_id];
    return '<div class="cart-line">' +
      '<div><b>' + v.product_name + '</b><span>' + v.weight_label + ' × ' + bn(l.quantity) + '</span></div>' +
      '<div class="stepper">' +
        '<button type="button" onclick="changeQty(' + v.id + ',-1)" aria-label="কমান">−</button>' +
        '<span>' + bn(l.quantity) + '</span>' +
        '<button type="button" onclick="changeQty(' + v.id + ',1)" aria-label="বাড়ান">+</button>' +
      '</div>' +
      '<div class="lt">' + fmt(v.price * l.quantity) + '</div>' +
      '<button type="button" onclick="removeLine(' + v.id + ')" aria-label="বাদ দিন" style="background:none;border:0;color:#b3261e;font-size:1.2rem;">×</button>' +
    '</div>';
  }).join('');
  document.getElementById('cartEmpty').hidden = t.lines.length > 0;

  // Shipping (quoted by the server)
  const checked = document.querySelector('input[name=shipping_zone_id]:checked');
  const fresh = quotesSig === cartSig();
  const quoteOf = input => (fresh && quotes[input.value] !== undefined) ? parseFloat(quotes[input.value]) : null;

  let shipping = 0, shippingText;
  if (!t.lines.length) {
    shippingText = fmt(0);
  } else if (t.allFree) {
    shippingText = 'ফ্রি';
  } else if (hasZones && !checked) {
    shippingText = 'এলাকা বাছাই করুন';
  } else if (hasZones && quotesFailed) {
    shippingText = 'অর্ডারের সময় যোগ হবে';
  } else if (hasZones) {
    const q = quoteOf(checked);
    if (q === null) {
      shippingText = 'হিসাব হচ্ছে...';
    } else {
      shipping = q;
      shippingText = q === 0 ? 'ফ্রি' : fmt(q);
    }
  } else {
    shippingText = fmt(0);
  }

  // Zone pill prices follow the cart and the chosen weights
  zoneInputs.forEach(input => {
    const out = input.closest('.zone').querySelector('.zone-cost');
    if (!t.lines.length) { out.textContent = fmt(parseFloat(input.dataset.base) || 0) + ' থেকে'; return; }
    if (t.allFree)       { out.textContent = 'ফ্রি'; return; }
    if (quotesFailed)    { out.textContent = '—'; return; }
    const q = quoteOf(input);
    out.textContent = q === null ? '...' : (q === 0 ? 'ফ্রি' : fmt(q));
  });

  document.getElementById('weightAmount').textContent = t.lines.length ? weightText(t.weight) : '০';
  document.getElementById('subtotalAmount').textContent = fmt(t.subtotal);
  document.getElementById('shippingAmount').textContent = shippingText;
  document.getElementById('totalAmount').textContent = fmt(t.subtotal + shipping);
  document.getElementById('freeNote').hidden = !t.allFree;

  const submitBtn = document.getElementById('submitBtn');
  if (!submitBtn.disabled) {
    submitBtn.textContent = t.lines.length ? 'অর্ডার কনফার্ম করুন — ' + fmt(t.subtotal + shipping) : 'অর্ডার কনফার্ম করুন';
  }

  // Sticky bar content + CTA text
  document.getElementById('sbarTotal').textContent = t.lines.length ? fmt(t.subtotal + shipping) : fmt(MIN_PRICE);
  document.getElementById('sbarLabel').textContent = t.lines.length ? (bn(t.count) + 'টি প্যাক, ' + weightText(t.weight)) : 'থেকে শুরু';
  document.getElementById('sbarBtn').textContent = t.lines.length ? 'অর্ডার করুন' : 'শুঁটকি বেছে নিন';
  document.getElementById('shopCtaText').textContent = t.lines.length ? 'অর্ডার কনফার্ম করুন (' + fmt(t.subtotal) + ')' : 'পছন্দের শুঁটকি বেছে নিন';

  if (bumpBar) {
    const bar = document.getElementById('stickyBar');
    bar.classList.remove('bump'); void bar.offsetWidth; bar.classList.add('bump');
  }
}

// Sticky bar: hidden while the order form is on screen
const stickyBar = document.getElementById('stickyBar');
const orderSection = document.getElementById('order');
function checkSticky() {
  const r = orderSection.getBoundingClientRect();
  const nearForm = r.top < window.innerHeight * 0.6 && r.bottom > 0;
  const show = window.scrollY > 250 && !nearForm;
  stickyBar.style.opacity = show ? '1' : '0';
  stickyBar.style.transform = show ? 'translateY(0)' : 'translateY(100%)';
  stickyBar.style.pointerEvents = show ? 'auto' : 'none';
}
window.addEventListener('scroll', checkSticky, { passive: true });

// ───────────────────────── Input niceties ─────────────────────────
// Bangla digits typed into the phone box become English digits automatically.
const phoneInput = document.querySelector('input[name=phone]');
if (phoneInput) {
  phoneInput.addEventListener('input', () => {
    const fixed = phoneInput.value.replace(/[০-৯]/g, d => '০১২৩৪৫৬৭৮৯'.indexOf(d)).replace(/[^\d+ ]/g, '');
    if (fixed !== phoneInput.value) phoneInput.value = fixed;
  });
}

// ───────────────────────── Autosave (incomplete orders) ─────────────────────────
function formPayload() {
  const payload = Object.fromEntries(new FormData(document.getElementById('orderForm')));
  payload.cart = cartArray();
  return payload;
}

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
  postJson('{{ route('shutki.autosave') }}', formPayload()).catch(() => {});
}
document.getElementById('orderForm').addEventListener('input', scheduleAutosave);

// ───────────────────────── Submit ─────────────────────────
let currentEventId = null;

function showError(html) {
  const el = document.getElementById('errorMsg');
  el.innerHTML = html;
  el.style.display = html ? 'block' : 'none';
}

async function submitOrder(customerChoice) {
  const btn = document.getElementById('submitBtn');

  if (!cartArray().length) {
    showError('আপনার কার্ট খালি। আগে পছন্দের শুঁটকি বেছে নিন।');
    toast('আগে পছন্দের শুঁটকি বেছে নিন');
    goShop();
    return;
  }

  btn.disabled = true;
  btn.textContent = 'অপেক্ষা করুন...';
  showError('');

  if (!currentEventId) currentEventId = uuid();

  const payload = formPayload();
  payload.event_id = currentEventId;
  if (customerChoice) payload.customer_choice = customerChoice;

  try {
    const res = await postJson('{{ route('shutki.order') }}', payload);

    if (res.status === 409) {
      const data = await res.json();
      showCustomerConflict(data.masked_email);
      return;
    }

    if (!res.ok) {
      const err = await res.json().catch(() => ({}));
      let msg = err.message;
      if (err.errors) {
        const first = Object.values(err.errors)[0];
        if (first && first[0]) msg = first[0];
      }
      throw new Error(msg || 'অর্ডার সম্পন্ন করা যায়নি, আবার চেষ্টা করুন।');
    }

    const data = await res.json();
    // Purchase is NOT fired from the browser — sent server-side when an admin confirms.
    window.location = data.redirect;
  } catch (err) {
    showError(err.message || 'অর্ডার সম্পন্ন করা যায়নি, আবার চেষ্টা করুন।');
    btn.disabled = false;
    render(false);
  }
}

function showCustomerConflict(maskedEmail) {
  const btn = document.getElementById('submitBtn');
  btn.disabled = false;
  render(false);

  showError(
    '<div style="background:#e6f1f2;border:1px solid var(--line);border-radius:11px;padding:.85rem;color:var(--ink);">' +
      '<p style="font-size:.9rem;margin-bottom:.6rem;">আপনার নম্বরের সাথে <strong>' + maskedEmail + '</strong> ইমেইলের একটি অ্যাকাউন্ট যুক্ত আছে। কীভাবে এগিয়ে যেতে চান?</p>' +
      '<div style="display:flex;gap:.5rem;flex-wrap:wrap;">' +
        '<button type="button" onclick="submitOrder(\'email\')" style="flex:1;background:var(--sea);color:#fff;border:0;border-radius:9px;padding:.65rem .8rem;font-weight:700;">ঐ অ্যাকাউন্ট দিয়ে চালিয়ে যান</button>' +
        '<button type="button" onclick="submitOrder(\'new\')" style="flex:1;background:#fff;color:var(--ink);border:1.5px solid var(--line);border-radius:9px;padding:.65rem .8rem;font-weight:700;">নতুন অ্যাকাউন্ট তৈরি করুন</button>' +
      '</div>' +
    '</div>'
  );
}

document.getElementById('orderForm').addEventListener('submit', function (e) {
  e.preventDefault();
  submitOrder(null);
});

// ───────────────────────── Init ─────────────────────────
render(false);
checkSticky();
</script>
{{-- Visitor activity tracking (same component the main shop layout uses) --}}
<x-visitor-tracker />
@include('landing.partials.repeat-order-popup')
</body>
</html>
