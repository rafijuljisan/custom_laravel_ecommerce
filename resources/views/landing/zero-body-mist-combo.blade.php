{{-- resources/views/landing/zero-body-mist-combo.blade.php --}}
<!DOCTYPE html>
<html lang="bn">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Zero Body Mist Combo — ন্যাচারাল ও মিনারেল বেসড মাল্টি-পারপাজ মিস্ট</title>
<meta name="description" content="প্রাকৃতিক ও খনিজ উপাদানসমৃদ্ধ মাল্টি-পারপাজ মিস্ট। Light fragrance, everyday freshness ও foot odor management-এর জন্য — Bangladesh Science Lab কর্তৃক পরীক্ষিত।">
<meta property="og:title" content="Zero Body Mist Combo — Fresh Feel. Light Fragrance. Everyday Care.">
<meta property="og:description" content="Natural & Mineral Based Mist — Launch Offer মাত্র ৳{{ number_format($product->effective_price, 0) }}">
@php
    // Social share image = first gallery image of the product (absolute URL required by crawlers)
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
<meta name="twitter:title" content="Zero Body Mist Combo — Fresh Feel. Light Fragrance. Everyday Care.">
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
<link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Bengali:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

@php
    $theme = \App\Models\Setting::get('store_theme', 'indigo');
    $themeMap = [
        'indigo' => ['50'=>'#EEF2FF','100'=>'#E0E7FF','500'=>'#6366F1','600'=>'#4F46E5','700'=>'#4338CA','800'=>'#3730A3'],
        'blue'   => ['50'=>'#EFF6FF','100'=>'#DBEAFE','500'=>'#3B82F6','600'=>'#2563EB','700'=>'#1D4ED8','800'=>'#1E40AF'],
        'orange' => ['50'=>'#FFF7ED','100'=>'#FFEDD5','500'=>'#F97316','600'=>'#EA580C','700'=>'#C2410C','800'=>'#9A3412'],
        'green'  => ['50'=>'#ECFDF5','100'=>'#D1FAE5','500'=>'#10B981','600'=>'#059669','700'=>'#047857','800'=>'#065F46'],
        'red'    => ['50'=>'#FFF1F2','100'=>'#FFE4E6','500'=>'#F43F5E','600'=>'#E11D48','700'=>'#BE123C','800'=>'#9F1239'],
    ];
    $c = $themeMap[$theme] ?? $themeMap['indigo'];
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

    // ── Dynamic checkout field flags (from ZeroBodyMistLandingController) ──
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

    // Single-product page — "all cart items free-shipping" is simply this
    // product's own flag (mirrors $forceFree in the controller).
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
  --p-50: {{ $c['50'] }}; --p-100: {{ $c['100'] }}; --p-500: {{ $c['500'] }};
  --p-600: {{ $c['600'] }}; --p-700: {{ $c['700'] }}; --p-800: {{ $c['800'] }};
  --cta: #c2410c; --cta-dark: #9a3412; --cta-light: #fff5f2; --cta-line: #ffe6de;
  --ink: #0f172a; --muted: #64748b; --line: #e2e8f0; --bg-alt: #f8fafc;
  --radius: 12px; --radius-lg: 20px;
  --font: 'Noto Sans Bengali', sans-serif;
  --ease: cubic-bezier(0.16, 1, 0.3, 1);
  --shadow-sm: 0 2px 8px rgba(15,23,42,.06);
  --shadow-md: 0 12px 32px rgba(15,23,42,.10);
}
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
html { scroll-behavior: smooth; }
body { background: #fff; color: var(--ink); font-family: var(--font); line-height: 1.7; overflow-x: hidden; -webkit-font-smoothing: antialiased; padding-bottom: 84px; }
img { max-width: 100%; display: block; }
a { color: inherit; text-decoration: none; }
button, input, select, textarea { font-family: inherit; }
.container { max-width: 1080px; margin: 0 auto; padding: 0 16px; }

.reveal { opacity: 0; transform: translateY(12px); transition: opacity .5s var(--ease), transform .5s var(--ease); }
.reveal.visible { opacity: 1; transform: translateY(0); }

/* ── Topbar + Nav ── */
.topbar { background: var(--p-800); color: #fff; text-align: center; font-size: .76rem; font-weight: 600; padding: .5rem 1rem; }
.nav-wrapper { position: sticky; top: 0; z-index: 200; background: rgba(255,255,255,.94); backdrop-filter: blur(10px); border-bottom: 1px solid var(--line); }
.nav-wrapper.scrolled { box-shadow: var(--shadow-sm); }
.nav { max-width: 1080px; margin: 0 auto; padding: 10px 16px; display: flex; align-items: center; justify-content: space-between; gap: .75rem; }
.nav-logo img { height: 32px; max-width: 140px; width: auto; object-fit: contain; }
.nav-logo-text { font-weight: 800; font-size: 1.05rem; color: var(--p-700); }
.nav-actions { display: flex; align-items: center; gap: .5rem; }
.wa-btn { display: inline-flex; align-items: center; gap: .45rem; font-size: .8rem; font-weight: 700; color: #047857; background: #ecfdf5; border: 1px solid #a7f3d0; padding: .45rem .85rem .45rem .5rem; border-radius: 30px; white-space: nowrap; line-height: 1; }
.wa-btn .wa-ico { width: 22px; height: 22px; flex-shrink: 0; fill: #25d366; }
.wa-btn span { font-variant-numeric: tabular-nums; letter-spacing: .01em; }
.nav-order { font-size: .82rem; font-weight: 800; color: #fff; background: var(--cta); padding: .55rem 1rem; border-radius: var(--radius); border: none; cursor: pointer; white-space: nowrap; }
@media (max-width: 520px) {
  .nav { gap: .4rem; padding: 10px 10px; }
  .nav-actions { gap: .35rem; }
  .wa-btn { font-size: .72rem; padding: .4rem .6rem .4rem .4rem; gap: .3rem; }
  .wa-btn .wa-ico { width: 20px; height: 20px; }
  .nav-order { font-size: .76rem; padding: .5rem .7rem; }
  .nav-logo img { height: 28px; max-width: 90px; }
}

/* ── Hero ── */
.hero { padding: 24px 0 36px; background: radial-gradient(circle at 50% 0%, var(--p-50) 0%, #fff 70%); }
.hero-grid { display: grid; grid-template-columns: 1fr; gap: 24px; align-items: center; }
.gallery-carousel { position: relative; width: 100%; max-width: 460px; margin: 0 auto; }
.gallery-track { display: flex; overflow-x: auto; scroll-snap-type: x mandatory; border-radius: var(--radius-lg); border: 1px solid var(--line); background: #fff; box-shadow: var(--shadow-md); scrollbar-width: none; -ms-overflow-style: none; }
.gallery-track::-webkit-scrollbar { display: none; }
.gallery-slide { flex: 0 0 100%; scroll-snap-align: start; aspect-ratio: 1/1; background: var(--bg-alt); }
.gallery-slide img { width: 100%; height: 100%; object-fit: cover; }
.badge-discount { position: absolute; top: 12px; left: 12px; background: var(--cta); color: #fff; font-size: .76rem; font-weight: 800; padding: .35rem .8rem; border-radius: 30px; z-index: 3; }
.gallery-nav { position: absolute; top: 50%; transform: translateY(-50%); width: 34px; height: 34px; border-radius: 50%; border: none; cursor: pointer; background: rgba(255,255,255,.92); color: var(--p-700); font-size: 1.3rem; font-weight: 800; display: flex; align-items: center; justify-content: center; box-shadow: var(--shadow-sm); z-index: 3; }
.gallery-nav.prev { left: 8px; } .gallery-nav.next { right: 8px; }
.gallery-dots { display: flex; justify-content: center; gap: 6px; margin-top: 12px; }
.gallery-dot { width: 7px; height: 7px; border-radius: 50%; background: var(--line); cursor: pointer; transition: all .2s; border: none; padding: 0; }
.gallery-dot.active { background: var(--p-600); width: 20px; border-radius: 4px; }

.hero-info { display: flex; flex-direction: column; gap: 14px; text-align: center; }
.hero-eyebrow { display: inline-block; align-self: center; font-size: .74rem; font-weight: 700; color: var(--p-700); background: var(--p-50); border: 1px solid var(--p-100); padding: .3rem .85rem; border-radius: 30px; }
.hero-headline { font-size: clamp(1.5rem, 5vw, 2.3rem); font-weight: 900; line-height: 1.3; color: var(--ink); }
.hero-headline em { font-style: normal; color: var(--p-700); }
.hero-sub { font-size: .9rem; color: var(--muted); font-weight: 500; }
.hero-points { list-style: none; display: flex; flex-direction: column; gap: 8px; text-align: left; font-size: .86rem; color: #334155; }
.hero-points li { display: flex; gap: 8px; align-items: flex-start; }
.hero-points b { color: var(--ink); }

.hero-badges { display: flex; flex-wrap: wrap; justify-content: center; gap: .45rem; }
.hero-badge { font-size: .72rem; font-weight: 700; color: var(--p-700); background: #fff; border: 1px solid var(--p-100); padding: .3rem .7rem; border-radius: 30px; }
.hero-badge.free-delivery { color: var(--cta-dark); background: var(--cta-light); border-color: var(--cta-line); }

.price-card { background: #fff; border: 1px solid var(--p-100); border-radius: var(--radius-lg); padding: 16px; box-shadow: var(--shadow-sm); }
.price-row { display: flex; align-items: center; justify-content: center; gap: 12px; flex-wrap: wrap; }
.price-now { font-size: 2.3rem; font-weight: 900; color: var(--p-700); line-height: 1; }
.price-old { font-size: 1.05rem; color: #94a3b8; text-decoration: line-through; font-weight: 600; }
.price-save { font-size: .74rem; font-weight: 800; color: var(--cta-dark); background: var(--cta-light); border: 1px solid var(--cta-line); padding: .25rem .7rem; border-radius: 30px; }
.combo-tag { text-align: center; font-size: .8rem; font-weight: 800; color: var(--cta-dark); background: var(--cta-light); border: 1px dashed var(--cta-line); padding: .35rem .8rem; border-radius: 30px; margin-bottom: 10px; }
.price-unit { font-size: .9rem; font-weight: 700; color: var(--muted); margin-left: -4px; }
.pcs-note { margin-top: .6rem; text-align: center; font-size: .82rem; font-weight: 700; color: var(--p-800); background: var(--p-50); border: 1px solid var(--p-100); border-radius: var(--radius); padding: .5rem; }
@media (min-width: 900px) { .combo-tag { display: inline-block; } }
.countdown { margin-top: 12px; padding-top: 12px; border-top: 1px dashed var(--line); display: flex; align-items: center; justify-content: center; gap: 10px; flex-wrap: wrap; }
.countdown-label { font-size: .78rem; font-weight: 800; color: var(--cta-dark); }
.countdown-timer { display: flex; align-items: center; gap: 5px; }
.countdown-unit { background: var(--cta-light); border: 1px solid var(--cta-line); border-radius: 8px; padding: 4px 8px; min-width: 44px; display: flex; flex-direction: column; align-items: center; }
.countdown-unit span { color: var(--cta-dark); font-weight: 800; font-size: 1rem; line-height: 1.2; font-variant-numeric: tabular-nums; }
.countdown-unit small { color: #94a3b8; font-size: .58rem; font-weight: 600; }
.countdown-sep { color: #fdba74; font-weight: 800; }

.cta-btn { display: flex; flex-direction: column; align-items: center; justify-content: center; width: 100%; background: var(--cta); color: #fff; font-weight: 800; padding: .9rem 1.4rem; border-radius: var(--radius-lg); font-size: 1.02rem; border: none; cursor: pointer; box-shadow: 0 8px 20px rgba(194,65,12,.28); transition: background .2s, transform .2s; }
.cta-btn small { font-size: .7rem; font-weight: 500; opacity: .92; margin-top: 1px; }
.cta-btn:hover { background: var(--cta-dark); }
.cta-btn:active { transform: scale(.98); }
.cta-wrap { max-width: 420px; margin: 0 auto; width: 100%; }

@media (min-width: 900px) {
  .hero { padding: 40px 0 56px; }
  .hero-grid { grid-template-columns: 1fr 1fr; gap: 48px; }
  .hero-info { text-align: left; }
  .hero-eyebrow { align-self: flex-start; }
  .hero-badges, .price-row, .countdown { justify-content: flex-start; }
  .cta-wrap { margin: 0; }
}

/* ── Section commons ── */
.section { padding: clamp(36px, 6vw, 64px) 0; }
.section-alt { background: var(--bg-alt); }
.section-head { text-align: center; max-width: 620px; margin: 0 auto 28px; }
.section-label { display: inline-block; font-size: .72rem; font-weight: 800; color: var(--p-700); background: var(--p-50); border: 1px solid var(--p-100); padding: .25rem .8rem; border-radius: 30px; letter-spacing: .04em; margin-bottom: 10px; }
.section-title { font-size: clamp(1.35rem, 3.6vw, 2rem); font-weight: 900; line-height: 1.3; }
.section-sub { font-size: .9rem; color: var(--muted); margin-top: 6px; }

/* ── Benefits ── */
.benefits-grid { display: grid; grid-template-columns: 1fr; gap: 14px; }
.benefit-card { padding: 22px; background: #fff; border: 1px solid var(--line); border-radius: var(--radius-lg); box-shadow: var(--shadow-sm); }
.benefit-icon { width: 46px; height: 46px; border-radius: 14px; background: var(--p-50); border: 1px solid var(--p-100); display: flex; align-items: center; justify-content: center; font-size: 1.4rem; margin-bottom: 12px; }
.benefit-title { font-weight: 800; font-size: 1rem; margin-bottom: 4px; }
.benefit-desc { font-size: .86rem; color: var(--muted); line-height: 1.65; }
.benefit-foot { margin-top: 10px; font-size: .78rem; font-weight: 800; color: var(--p-700); }
@media (min-width: 720px) { .benefits-grid { grid-template-columns: repeat(3, 1fr); } }

/* ── Problem → Solution ── */
.ps-grid { display: grid; grid-template-columns: 1fr; gap: 14px; max-width: 900px; margin: 0 auto; }
.ps-card { border-radius: var(--radius-lg); padding: 22px; border: 1px solid var(--line); }
.ps-card.problem { background: #fff7f7; border-color: #fecaca; }
.ps-card.solution { background: var(--p-50); border: 2px solid var(--p-500); }
.ps-title { font-weight: 800; font-size: .98rem; margin-bottom: 12px; }
.ps-card.problem .ps-title { color: #b91c1c; }
.ps-card.solution .ps-title { color: var(--p-800); }
.ps-list { list-style: none; display: flex; flex-direction: column; gap: 9px; font-size: .88rem; color: #334155; }
@media (min-width: 720px) { .ps-grid { grid-template-columns: 1fr 1fr; } }

/* ── Steps ── */
.steps-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
.step-card { background: #fff; border: 1px solid var(--line); border-radius: var(--radius-lg); padding: 18px 12px; text-align: center; }
.step-no { width: 40px; height: 40px; border-radius: 50%; background: var(--p-100); color: var(--p-800); font-weight: 900; display: flex; align-items: center; justify-content: center; margin: 0 auto 8px; }
.step-card:last-child .step-no { background: var(--p-700); color: #fff; }
.step-title { font-weight: 800; font-size: .9rem; }
.step-desc { font-size: .78rem; color: var(--muted); margin-top: 2px; line-height: 1.55; }
@media (min-width: 720px) { .steps-grid { grid-template-columns: repeat(4, 1fr); } }

/* ── Video ── */
.video-wrap { position: relative; border-radius: var(--radius-lg); overflow: hidden; box-shadow: var(--shadow-md); aspect-ratio: 16/9; background: #000; max-width: 760px; margin: 0 auto; }
.video-wrap iframe { position: absolute; inset: 0; width: 100%; height: 100%; border: 0; }

/* ── Testimonials ── */
.testimonials-grid { display: grid; grid-template-columns: 1fr; gap: 14px; }
.testimonial-card { background: #fff; border: 1px solid var(--line); border-radius: var(--radius-lg); padding: 20px; }
.testi-stars { color: #f59e0b; font-size: .85rem; letter-spacing: 1px; margin-bottom: 6px; }
.testi-text { font-size: .88rem; color: #334155; line-height: 1.7; margin-bottom: 14px; }
.testi-author { display: flex; align-items: center; gap: 10px; padding-top: 12px; border-top: 1px solid var(--line); }
.testi-avatar { width: 38px; height: 38px; border-radius: 50%; background: var(--p-50); border: 2px solid var(--p-100); display: flex; align-items: center; justify-content: center; font-size: 1.05rem; flex-shrink: 0; }
.testi-name { font-weight: 800; font-size: .85rem; line-height: 1.3; }
.testi-role { font-size: .74rem; color: var(--muted); }
@media (min-width: 720px) { .testimonials-grid { grid-template-columns: repeat(3, 1fr); } }

/* ── Order form ── */
.order-container { background: #fff; border: 2px solid var(--p-600); border-radius: 24px; box-shadow: var(--shadow-md); overflow: hidden; }
.order-head { background: var(--p-800); color: #fff; text-align: center; padding: 22px 16px; }
.order-head h2 { font-size: clamp(1.15rem, 3.4vw, 1.6rem); font-weight: 900; }
.order-head p { font-size: .8rem; opacity: .9; margin-top: 4px; }
.order-body { padding: 20px 16px; }
.order-grid { display: grid; grid-template-columns: 1fr; gap: 18px; }
.order-col { background: var(--bg-alt); border: 1px solid var(--line); border-radius: var(--radius-lg); padding: 18px; }
.order-col h3 { font-size: .95rem; font-weight: 800; color: var(--p-700); margin: 0 0 1rem; padding-bottom: .6rem; border-bottom: 1px solid var(--line); }
form#orderForm { display: flex; flex-direction: column; }
.field-group { margin-bottom: 14px; }
label.field-label { font-size: .82rem; font-weight: 700; color: #334155; display: block; margin-bottom: .35rem; }
label.field-label .opt { font-weight: 400; color: #94a3b8; }
input, textarea, select { padding: .8rem 1rem; border: 1.5px solid var(--line); border-radius: var(--radius); font-size: .95rem; width: 100%; background: #fff; }
input:focus, textarea:focus, select:focus { outline: none; border-color: var(--p-500); box-shadow: 0 0 0 3px var(--p-50); }
textarea { resize: vertical; min-height: 68px; }
.field-row { display: grid; grid-template-columns: 1fr 1fr; gap: .8rem; }
.phone-note { font-size: .76rem; color: #b45309; font-weight: 600; margin-top: .35rem; }

.zone-grid { display: grid; grid-template-columns: 1fr 1fr; gap: .5rem; margin-top: .35rem; }
.zone-pill { border: 1.5px solid var(--line); border-radius: var(--radius); padding: .65rem .75rem; cursor: pointer; font-size: .8rem; background: #fff; transition: all .2s; }
.zone-pill input { display: none; }
.zone-pill.active { border-color: var(--p-600); background: var(--p-50); }
.zone-pill .zn { font-weight: 700; color: #334155; }
.zone-pill .zc { font-size: .72rem; color: var(--muted); margin-top: .1rem; }

.qty-box { display: flex; align-items: center; justify-content: space-between; background: #fff; border: 1.5px solid var(--line); border-radius: var(--radius); padding: .6rem .9rem; }
.qty-box span { font-weight: 700; font-size: .9rem; color: #334155; }
.qty-controls { display: flex; align-items: center; gap: .6rem; }
.qty-controls button { width: 34px; height: 34px; border-radius: 8px; border: none; background: var(--p-600); color: #fff; font-size: 1.1rem; font-weight: 800; cursor: pointer; line-height: 1; }
.qty-controls input { width: 44px; text-align: center; padding: .4rem; border: none; background: transparent; font-weight: 800; margin: 0; }

.total-lines { display: flex; flex-direction: column; gap: .45rem; font-size: .88rem; margin-top: 1rem; }
.total-lines .row2 { display: flex; justify-content: space-between; color: var(--muted); }
.total-lines .row2.grand { border-top: 1px dashed var(--p-100); margin-top: .3rem; padding-top: .65rem; font-weight: 800; color: var(--p-800); font-size: 1.1rem; }
.total-lines .amount { color: var(--p-700); font-weight: 800; }

button[type=submit] { width: 100%; padding: 1rem; background: var(--cta); color: #fff; border: none; border-radius: var(--radius-lg); font-weight: 800; font-size: 1.02rem; cursor: pointer; margin-top: 1rem; box-shadow: 0 8px 20px rgba(194,65,12,.25); transition: background .2s; }
button[type=submit]:hover { background: var(--cta-dark); }
button[type=submit]:disabled { opacity: .6; }
.cod-note { text-align: center; font-size: .78rem; color: var(--muted); margin-top: .6rem; }
.error { color: #dc2626; font-size: .85rem; margin-top: .5rem; }

.trust-strip { display: flex; justify-content: space-around; flex-wrap: wrap; gap: .5rem 1rem; padding: 14px; background: var(--bg-alt); border-top: 1px solid var(--line); }
.trust-strip .item { text-align: center; font-size: .76rem; font-weight: 700; color: var(--p-800); }
.trust-strip .emoji { font-size: 1.25rem; display: block; }

@media (min-width: 900px) {
  .order-body { padding: 32px; }
  .order-grid { grid-template-columns: 1.1fr .9fr; }
  .zone-grid { grid-template-columns: repeat(3, 1fr); }
}

/* ── FAQ ── */
.faq-list { display: flex; flex-direction: column; gap: 10px; max-width: 760px; margin: 0 auto; }
.faq-item { border: 1px solid var(--line); border-radius: var(--radius); background: #fff; overflow: hidden; }
.faq-item.open { border-color: var(--p-100); box-shadow: var(--shadow-sm); }
.faq-question { width: 100%; background: none; border: none; cursor: pointer; padding: 16px 18px; text-align: left; display: flex; align-items: center; justify-content: space-between; gap: 12px; font-size: .9rem; font-weight: 700; color: var(--ink); }
.faq-icon { width: 24px; height: 24px; background: var(--bg-alt); border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0; transition: all .3s var(--ease); color: var(--p-600); font-size: 1rem; font-weight: 700; }
.faq-item.open .faq-icon { background: var(--p-600); color: #fff; transform: rotate(45deg); }
.faq-answer { max-height: 0; overflow: hidden; transition: max-height .4s var(--ease); font-size: .86rem; color: var(--muted); line-height: 1.75; }
.faq-answer-inner { padding: 0 18px 16px; }
.faq-item.open .faq-answer { max-height: 320px; }

/* ── Footer ── */
.foot { background: #0f172a; color: #94a3b8; padding: 28px 16px 24px; text-align: center; font-size: .78rem; }
.foot-brand { color: #fff; font-size: 1.05rem; font-weight: 800; margin-bottom: 6px; }

/* ── Sticky order bar ── */
.sticky-cta-bar { position: fixed; left: 0; right: 0; bottom: 0; z-index: 300; background: rgba(255,255,255,.96); backdrop-filter: blur(12px); border-top: 1px solid var(--line); box-shadow: 0 -8px 24px rgba(15,23,42,.08); padding: .6rem .8rem; transition: opacity .25s var(--ease), transform .25s var(--ease); }
.sticky-inner { max-width: 520px; margin: 0 auto; display: flex; align-items: center; gap: .6rem; }
.sticky-cta-bar .info .p { font-weight: 900; color: var(--p-700); font-size: 1.1rem; line-height: 1.1; white-space: nowrap; }
.sticky-cta-bar .info .l { font-size: .64rem; color: #94a3b8; white-space: nowrap; }
.sticky-cta-bar .btn { flex: 1; background: var(--cta); color: #fff; border: none; border-radius: var(--radius); padding: .8rem 1rem; font-weight: 800; font-size: .92rem; cursor: pointer; }

/* ── WhatsApp floating ── */
.wa-float { position: fixed; bottom: 86px; right: 14px; z-index: 290; height: 48px; padding: 0 16px 0 12px; display: inline-flex; align-items: center; justify-content: center; gap: .5rem; background: #25d366; color: #fff; border-radius: 30px; box-shadow: var(--shadow-md); font-size: .85rem; font-weight: 800; white-space: nowrap; line-height: 1; font-variant-numeric: tabular-nums; }
.wa-float .wa-ico { width: 28px; height: 28px; flex-shrink: 0; fill: #fff; }
</style>
</head>
<body>

{{-- Shared WhatsApp logo (official glyph) — reused via <use href="#wa-icon"> --}}
<svg width="0" height="0" style="position:absolute" aria-hidden="true" focusable="false">
  <symbol id="wa-icon" viewBox="0 0 24 24">
    <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/>
  </symbol>
</svg>

<div class="topbar">🎁 ২ পিস কম্বো মাত্র ৳{{ number_format($price, 0) }} &nbsp;•&nbsp; 🌿 ১০০% প্রাকৃতিক মিনারেল বেসড &nbsp;•&nbsp; 💵 ক্যাশ অন ডেলিভারি</div>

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
          <div class="gallery-dots" id="galleryDots">
            @foreach($images as $i => $img)
              <button type="button" class="gallery-dot {{ $i === 0 ? 'active' : '' }}" onclick="galleryGoTo({{ $i }})" aria-label="ছবি {{ $i + 1 }}"></button>
            @endforeach
          </div>
        @endif
      </div>

      <div class="hero-info">
        <span class="hero-eyebrow">🎁 ২ পিস কম্বো প্যাক — ৳{{ number_format($price, 0) }}</span>
        <h1 class="hero-headline">LikeyShop Natural Multi-Purpose <em>Zero Body Mist</em></h1>
        <p class="hero-sub">ঘাম ও দুর্গন্ধের অস্বস্তি থেকে মুক্ত থাকুন সারাদিন।</p>
        <ul class="hero-points">
          <li>✅ <span><b>পটাশিয়াম অ্যালুম ও মিনারেল গার্ড:</b> ব্যাকটেরিয়া ও ঘামের গন্ধ কমাতে সহায়তা করে।</span></li>
          <li>✅ <span><b>জিরো অ্যালকোহল:</b> ত্বকে চুলকানি বা জ্বালাপোড়ার ঝুঁকি কম।</span></li>
          <li>✅ <span><b>বহুমুখী ব্যবহার:</b> আন্ডারআর্ম, শরীর, পায়ের পাতা এবং জুতার দুর্গন্ধে সহায়ক।</span></li>
        </ul>

        <div class="hero-badges">
          @if($productFreeShipping)
          <span class="hero-badge free-delivery">🚚 ফ্রি ডেলিভারি</span>
          @endif
          <span class="hero-badge">🧪 ল্যাব টেস্টেড</span>
          <span class="hero-badge">🚫 অ্যালকোহল-মুক্ত</span>
          <span class="hero-badge">✅ জেনুইন কোয়ালিটি</span>
        </div>

        <div class="price-card">
          <div class="combo-tag">🎁 ২ পিসের কম্বো প্যাক</div>
          <div class="price-row">
            <span class="price-now">৳{{ number_format($price, 0) }}</span>
            <span class="price-unit">/ ২ পিস</span>
            @if($original && $original > $price)
              <span class="price-old">৳{{ number_format($original, 0) }}</span>
              <span class="price-save">৳{{ number_format($original - $price, 0) }} টাকা নিশ্চিত সাশ্রয়</span>
            @endif
          </div>
          <div class="countdown" id="countdownCard">
            <span class="countdown-label">⏱ অফার শেষ হতে বাকি:</span>
            <div class="countdown-timer" id="countdownTimer">
              <div class="countdown-unit"><span id="cdDays">--</span><small>দিন</small></div>
              <span class="countdown-sep">:</span>
              <div class="countdown-unit"><span id="cdHours">--</span><small>ঘণ্টা</small></div>
              <span class="countdown-sep">:</span>
              <div class="countdown-unit"><span id="cdMinutes">--</span><small>মিনিট</small></div>
              <span class="countdown-sep">:</span>
              <div class="countdown-unit"><span id="cdSeconds">--</span><small>সেকেন্ড</small></div>
            </div>
          </div>
        </div>

        <div class="cta-wrap">
          <button type="button" class="cta-btn" onclick="scrollToOrder()">
            🛒 অর্ডার করতে ক্লিক করুন — ৳{{ number_format($price, 0) }}
            <small>২ পিসের কম্বো • @if($productFreeShipping)ফ্রি ডেলিভারি • @endif ক্যাশ অন ডেলিভারি • অগ্রিম টাকা লাগবে না</small>
          </button>
        </div>
      </div>

    </div>
  </div>
</section>

{{-- ══ KEY BENEFITS ══ --}}
<section class="section section-alt">
  <div class="container">
    <div class="section-head reveal">
      <span class="section-label">কেন এই মিস্টটি সবার সেরা?</span>
      <h2 class="section-title">১টি মিস্টেই প্রতিদিনের পূর্ণাঙ্গ ফ্রেশনেস সমাধান</h2>
      <p class="section-sub">সাধারণ বডি স্প্রে থেকে আলাদা — প্রাকৃতিক ও মিনারেল বেসড, আরামদায়ক ও নিরাপদ।</p>
    </div>
    <div class="benefits-grid reveal">
      <div class="benefit-card">
        <div class="benefit-icon">💧</div>
        <div class="benefit-title">ঘাম ও তীব্র দুর্গন্ধ দূরীকরণ</div>
        <div class="benefit-desc">প্রাকৃতিক পটাশিয়াম অ্যালুম ব্যাকটেরিয়া দমনে সহায়তা করে, সারাদিন ঘামের অস্বস্তিকর গন্ধ থেকে স্বস্তি দেয়।</div>
        <div class="benefit-foot">আত্মবিশ্বাসী ফ্রেশনেস →</div>
      </div>
      <div class="benefit-card">
        <div class="benefit-icon">🌿</div>
        <div class="benefit-title">অ্যালকোহল মুক্ত যত্ন</div>
        <div class="benefit-desc">কোনো অ্যালকোহল নেই। ত্বকে জ্বালাপোড়া বা শুষ্কতার ঝুঁকি কম, প্রতিদিনের ব্যবহারে আরামদায়ক।</div>
        <div class="benefit-foot">ছেলে ও মেয়ে উভয়ের জন্য উপযোগী →</div>
      </div>
      <div class="benefit-card">
        <div class="benefit-icon">🔄</div>
        <div class="benefit-title">মাল্টি-পারপাজ দৈনন্দিন ব্যবহার</div>
        <div class="benefit-desc">বগল, শরীর, জুতো ও পায়ে সহজে স্প্রে করুন। ধোয়ার ঝামেলা ছাড়াই দ্রুত শুকিয়ে যায়।</div>
        <div class="benefit-foot">সহজে ব্যাগে বহনযোগ্য →</div>
      </div>
    </div>
  </div>
</section>

{{-- ══ PROBLEM → SOLUTION ══ --}}
<section class="section">
  <div class="container">
    <div class="section-head reveal">
      <span class="section-label">পার্থক্য দেখুন</span>
      <h2 class="section-title">সাধারণ ডিওডোরেন্ট বনাম লাইকিশপ জিরো মিস্ট</h2>
    </div>
    <div class="ps-grid reveal">
      <div class="ps-card problem">
        <div class="ps-title">❌ সাধারণ স্প্রে ও ডিওডোরেন্ট</div>
        <ul class="ps-list">
          <li>❌ তীব্র অ্যালকোহল ত্বক শুষ্ক ও খসখসে করতে পারে</li>
          <li>❌ সংবেদনশীল ত্বকে জ্বালাপোড়া হতে পারে</li>
          <li>❌ ঘামের সাথে মিশে অস্বস্তিকর গন্ধ হতে পারে</li>
          <li>❌ পায়ে ব্যবহারের জন্য উপযোগী নয়</li>
        </ul>
      </div>
      <div class="ps-card solution">
        <div class="ps-title">✅ লাইকিশপ জিরো বডি মিস্ট</div>
        <ul class="ps-list">
          <li>✅ অ্যালকোহল-মুক্ত, কোমল অনুভূতি</li>
          <li>✅ পটাশিয়াম অ্যালুম দিয়ে ব্যাকটেরিয়া ও দুর্গন্ধ কমাতে সহায়ক</li>
          <li>✅ আন্ডারআর্ম, পা ও শরীরে ব্যবহারযোগ্য</li>
          <li>✅ শেভিংয়ের পরও ব্যবহারযোগ্য</li>
        </ul>
      </div>
    </div>
  </div>
</section>

{{-- ══ HOW TO USE ══ --}}
<section class="section section-alt">
  <div class="container">
    <div class="section-head reveal">
      <span class="section-label">সহজ ব্যবহার</span>
      <h2 class="section-title">ব্যবহারের ৪টি সহজ ধাপ</h2>
      <p class="section-sub">প্রতিদিন মাত্র কয়েক সেকেন্ডের রুটিনে থাকুন পরিপাটি ও সুরভিত।</p>
    </div>
    <div class="steps-grid reveal">
      <div class="step-card"><div class="step-no">০১</div><div class="step-title">ত্বক পরিষ্কার করুন</div><div class="step-desc">গোসল বা মুখ-হাত ধোয়ার পর ত্বক শুকনো করে নিন।</div></div>
      <div class="step-card"><div class="step-no">০২</div><div class="step-title">স্প্রে করুন</div><div class="step-desc">৫-৬ ইঞ্চি দূর থেকে বগল, পা বা শরীরে ২-৩ বার স্প্রে করুন।</div></div>
      <div class="step-card"><div class="step-no">০৩</div><div class="step-title">হালকা ম্যাসাজ</div><div class="step-desc">ত্বকের সাথে মিশে যায়, ধোয়ার কোনো প্রয়োজন নেই।</div></div>
      <div class="step-card"><div class="step-no">০৪</div><div class="step-title">সারাদিন ফ্রেশ থাকুন</div><div class="step-desc">ঘামের দুর্গন্ধের চিন্তা ছাড়াই থাকুন নিশ্চিন্ত ও ফ্রেশ।</div></div>
    </div>
  </div>
</section>

{{-- ══ VIDEO ══ --}}
<section class="section">
  <div class="container">
    <div class="section-head reveal">
      <span class="section-label">ভিডিওতে দেখুন</span>
      <h2 class="section-title">See It. Spray It. Feel Fresh.</h2>
    </div>
    <div class="video-wrap reveal">
      <iframe
        src="https://www.youtube.com/embed/wuzbRQJa0wU?si=c-b3zTJeuSHk40aW"
        title="Zero Body Mist Combo"
        loading="lazy"
        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
        allowfullscreen></iframe>
    </div>
    <div class="cta-wrap reveal" style="margin-top:24px;">
      <button type="button" class="cta-btn" onclick="scrollToOrder()">🛒 অর্ডার করুন — ৳{{ number_format($price, 0) }}</button>
    </div>
  </div>
</section>

{{-- ══ SOCIAL PROOF (dynamic) — hardcoded testimonials below show only until screenshots are uploaded ══ --}}
@if(($socialProof ?? collect())->isNotEmpty())
  @include('landing.partials.social-proof', ['items' => $socialProof])
@else
{{-- ══ TESTIMONIALS (fallback) ══ --}}
<section class="section section-alt">
  <div class="container">
    <div class="section-head reveal">
      <span class="section-label">প্রকৃত গ্রাহকের অভিজ্ঞতা</span>
      <h2 class="section-title">গ্রাহকরা কেন এটি ভালোবাসেন?</h2>
      <p class="section-sub">সারা দেশ থেকে ক্রেতাদের স্বতঃস্ফূর্ত প্রতিক্রিয়া</p>
    </div>
    <div class="testimonials-grid reveal">
      <div class="testimonial-card">
        <div class="testi-stars">★★★★★</div>
        <p class="testi-text">"আমি অফিসে সারাদিন ফরমাল সু পরে থাকি। বাসায় ফিরলে পায়ে প্রচণ্ড গন্ধ হতো। এই মিস্ট পায়ে স্প্রে করা শুরু করার পর প্রথম দিন থেকেই চমৎকার রেজাল্ট পেয়েছি।"</p>
        <div class="testi-author"><div class="testi-avatar">👨</div><div><div class="testi-name">তানভীর মাহমুদ</div><div class="testi-role">মিরপুর ১০, ঢাকা</div></div></div>
      </div>
      <div class="testimonial-card">
        <div class="testi-stars">★★★★★</div>
        <p class="testi-text">"সবচেয়ে ভালো বিষয় হলো এটি অ্যালকোহল ফ্রি। স্কিনে কোনো জ্বালা করে না আর কাপড়ও নষ্ট হয় না। প্যাকেজিং আর কম্বো অফার মূল্য সত্যিই সাশ্রয়ী।"</p>
        <div class="testi-author"><div class="testi-avatar">👩</div><div><div class="testi-name">সাদিয়া রহমান</div><div class="testi-role">ধানমন্ডি, ঢাকা</div></div></div>
      </div>
      <div class="testimonial-card">
        <div class="testi-stars">★★★★★</div>
        <p class="testi-text">"চট্টগ্রামে ২ দিনের ভেতর হোম ডেলিভারি পেয়েছি। ডেলিভারি ম্যানের সামনে খুলে দেখে টাকা দিয়েছি। লাইকিশপের সার্ভিস এক কথায় দারুণ!"</p>
        <div class="testi-author"><div class="testi-avatar">👨</div><div><div class="testi-name">কামরুল হাসান</div><div class="testi-role">জিইসি, চট্টগ্রাম</div></div></div>
      </div>
    </div>
  </div>
</section>

@endif

{{-- ══ ORDER FORM ══ --}}
<section class="section" id="order">
  <div class="container" style="max-width:960px;">
    <div class="order-container reveal">
      <div class="order-head">
        <h2>অর্ডার নিশ্চিত করতে নিচের তথ্যগুলো দিন</h2>
        <p>কোনো অগ্রিম টাকা দিতে হবে না। প্রোডাক্ট ডেলিভারিম্যান থেকে হাতে পেয়ে মূল্য পরিশোধ করবেন।</p>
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
                <label class="field-label">আপনার নাম <span style="color:var(--cta);">*</span></label>
                <input type="text" name="name" placeholder="যেমন: রহিম উদ্দিন" required>
              </div>

              @if($fieldPhoneVisible)
              <div class="field-group">
                <label class="field-label">মোবাইল নম্বর @if($fieldPhoneRequired)<span style="color:var(--cta);">*</span>@else<span class="opt">(ঐচ্ছিক)</span>@endif</label>
                <input type="tel" name="phone" placeholder="01XXXXXXXXX" @if($fieldPhoneRequired) required @endif pattern="[0-9+ ]{10,15}">
                <p class="phone-note">📞 অর্ডার নিশ্চিত করতে আমরা কল করব। সঠিক নম্বর দিন।</p>
              </div>
              @endif

              @if($fieldEmailVisible)
              <div class="field-group">
                <label class="field-label">ইমেইল @if($fieldEmailRequired)<span style="color:var(--cta);">*</span>@else<span class="opt">(ঐচ্ছিক)</span>@endif</label>
                <input type="email" name="email" placeholder="you@example.com" @if($fieldEmailRequired) required @endif>
              </div>
              @endif

              @if($fieldAddressVisible)
              <div class="field-group">
                <label class="field-label">বিস্তারিত ঠিকানা @if($fieldAddressRequired)<span style="color:var(--cta);">*</span>@else<span class="opt">(ঐচ্ছিক)</span>@endif</label>
                <textarea name="address" placeholder="বাড়ি নং, রোড, এলাকা...উপজেলা, জেলা" @if($fieldAddressRequired) required @endif></textarea>
              </div>
              @endif

              <div class="field-row">
                @if($fieldCityVisible)
                <div class="field-group">
                  <label class="field-label">জেলা @if($fieldCityRequired)<span style="color:var(--cta);">*</span>@else<span class="opt">(ঐচ্ছিক)</span>@endif</label>
                  <input type="text" name="city" placeholder="যেমনঃ ঢাকা" @if($fieldCityRequired) required @endif>
                </div>
                @endif
                @if($fieldPostalVisible)
                <div class="field-group">
                  <label class="field-label">থানা @if($fieldPostalRequired)<span style="color:var(--cta);">*</span>@else<span class="opt">(ঐচ্ছিক)</span>@endif</label>
                  <input type="text" name="thana" placeholder="যেমনঃ ধানমন্ডি" @if($fieldPostalRequired) required @endif>
                </div>
                @endif
              </div>

              @if($fieldZoneVisible && $zones->isNotEmpty())
              <div class="field-group">
                <label class="field-label">ডেলিভারি এলাকা @if($fieldZoneRequired)<span style="color:var(--cta);">*</span>@else<span class="opt">(ঐচ্ছিক)</span>@endif</label>
                <div class="zone-grid" id="zoneGrid">
                  @foreach($zones as $i => $zone)
                    <label class="zone-pill {{ $i === 0 ? 'active' : '' }}" data-zone-id="{{ $zone->id }}" onclick="selectZone(this)">
                      <input type="radio" name="shipping_zone_id" value="{{ $zone->id }}" data-base="{{ $zone->base_charge }}" data-perkg="{{ $zone->per_kg_charge }}" data-freeabove="{{ $zone->free_above ?? '' }}" {{ $i === 0 ? 'checked' : '' }}>
                      <div class="zn">{{ $zone->name }}</div>
                      <div class="zc" style="{{ $productFreeShipping ? 'color:var(--p-600);font-weight:700;' : '' }}">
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
                <span>পরিমাণ <small style="display:block; font-weight:600; font-size:.72rem; color:var(--muted);">১ কম্বো = ২ পিস</small></span>
                <div class="qty-controls">
                  <button type="button" onclick="changeQty(-1)">−</button>
                  <input type="number" name="quantity" id="qtyInput" value="1" min="1" readonly>
                  <button type="button" onclick="changeQty(1)">+</button>
                </div>
              </div>

              <div class="pcs-note">🎁 আপনি পাচ্ছেন: <span id="pcsCount">২</span> পিস</div>

              <div class="total-lines">
                <div class="row2"><span>সাব-টোটাল</span><span class="amount" id="subtotalAmount">৳{{ number_format($price, 0) }}</span></div>
                <div class="row2"><span>ডেলিভারি চার্জ</span><span class="amount" id="shippingAmount" style="{{ $productFreeShipping ? 'color:var(--cta-dark);font-weight:800;' : '' }}">৳0</span></div>
                <div class="row2 grand"><span>সর্বমোট</span><span class="amount" id="totalAmount">৳{{ number_format($price, 0) }}</span></div>
              </div>
              @if($productFreeShipping)
              <p style="font-size:.78rem; color:var(--cta-dark); font-weight:700; margin-top:8px; text-align:center;">🎉 আপনার জন্য ফ্রি ডেলিভারি প্রযোজ্য!</p>
              @endif

              <p class="error" id="errorMsg" style="display:none"></p>
              <button type="submit" id="submitBtn">অর্ডার কনফার্ম করুন</button>
              <p class="cod-note">✅ কোনো অগ্রিম পেমেন্ট নয় — পণ্য হাতে পেয়ে টাকা দিন</p>
            </div>
          </div>
        </form>
      </div>

      <div class="trust-strip">
        <div class="item"><span class="emoji">💵</span>ক্যাশ অন ডেলিভারি</div>
        <div class="item"><span class="emoji">🚚</span>সারা দেশে দ্রুত ডেলিভারি</div>
        <div class="item"><span class="emoji">🧪</span>ল্যাব টেস্টেড</div>
      </div>
    </div>
  </div>
</section>

{{-- ══ FAQ ══ --}}
<section class="section section-alt">
  <div class="container">
    <div class="section-head reveal">
      <span class="section-label">সাধারণ জিজ্ঞাসা (FAQ)</span>
      <h2 class="section-title">লাইকিশপ জিরো বডি মিস্ট নিয়ে সাধারণ প্রশ্ন</h2>
    </div>
    <div class="faq-list reveal">
      <div class="faq-item open">
        <button type="button" class="faq-question" onclick="toggleFaq(this)">এই মিস্টটি কি ছেলে ও মেয়ে উভয়ে ব্যবহার করতে পারবে?<span class="faq-icon">+</span></button>
        <div class="faq-answer"><div class="faq-answer-inner">হ্যাঁ, এটি জেন্ডার নিউট্রাল। এর মৃদু ফ্রেশ সুবাস ছেলে-মেয়ে উভয়ের ব্যবহারের উপযোগী।</div></div>
      </div>
      <div class="faq-item">
        <button type="button" class="faq-question" onclick="toggleFaq(this)">অ্যালকোহল না থাকায় এটি কি ত্বকের কোনো ক্ষতি করবে?<span class="faq-icon">+</span></button>
        <div class="faq-answer"><div class="faq-answer-inner">না, এটি অ্যালকোহল-মুক্ত ফর্মুলেশন এবং Bangladesh Science Lab কর্তৃক পরীক্ষিত। তবে sensitive skin হলে প্রথমবার ছোট জায়গায় patch test করুন।</div></div>
      </div>
      <div class="faq-item">
        <button type="button" class="faq-question" onclick="toggleFaq(this)">আমি কি পার্সেল খুলে দেখে মূল্য পরিশোধ করতে পারব?<span class="faq-icon">+</span></button>
        <div class="faq-answer"><div class="faq-answer-inner">ডেলিভারি ম্যানের উপস্থিতিতে পণ্য দেখে মূল্য পরিশোধ করতে পারবেন।</div></div>
      </div>
      <div class="faq-item">
        <button type="button" class="faq-question" onclick="toggleFaq(this)">কীভাবে ব্যবহার করব? জুতায় ব্যবহার করা যাবে?<span class="faq-icon">+</span></button>
        <div class="faq-answer"><div class="faq-answer-inner">পরিষ্কার ও শুকনো skin-এ প্রয়োজন অনুযায়ী spray করুন। Clean, dry shoes-এর ভেতরেও হালকা spray করা যায় — অতিরিক্ত ভেজাবেন না।</div></div>
      </div>
      <div class="faq-item">
        <button type="button" class="faq-question" onclick="toggleFaq(this)">এটি কি সব skin type-এর জন্য?<span class="faq-icon">+</span></button>
        <div class="faq-answer"><div class="faq-answer-inner">সাধারণ ব্যবহারের জন্য উপযোগী। তবে sensitive skin হলে প্রথমবার ছোট জায়গায় patch test করা ভালো। চোখে ব্যবহার করবেন না; চোখে গেলে পরিষ্কার পানিতে ভালোভাবে ধুয়ে নিন।</div></div>
      </div>
      <div class="faq-item">
        <button type="button" class="faq-question" onclick="toggleFaq(this)">এটি কি হালাল?<span class="faq-icon">+</span></button>
        <div class="faq-answer"><div class="faq-answer-inner">পণ্যটির কোনো ফরমাল হালাল সার্টিফিকেশন নেই, তবে এর ফর্মুলেশন হালাল-conscious উপাদান দিয়ে তৈরি।</div></div>
      </div>
      <div class="faq-item">
        <button type="button" class="faq-question" onclick="toggleFaq(this)">Cash on Delivery আছে?<span class="faq-icon">+</span></button>
        <div class="faq-answer"><div class="faq-answer-inner">হ্যাঁ, সারা বাংলাদেশে Cash on Delivery available। পণ্য হাতে পেয়ে টাকা দিন।</div></div>
      </div>
      <div class="faq-item">
        <button type="button" class="faq-question" onclick="toggleFaq(this)">কোথায় সংরক্ষণ করব?<span class="faq-icon">+</span></button>
        <div class="faq-answer"><div class="faq-answer-inner">Cool &amp; dry place-এ রাখুন। Direct sunlight ও excessive heat থেকে দূরে এবং শিশুদের নাগালের বাইরে রাখুন।</div></div>
      </div>
    </div>
  </div>
</section>

{{-- ══ FOOTER ══ --}}
<footer class="foot">
  <div class="foot-brand">{{ $storeName }}</div>
  <div>© {{ date('Y') }} {{ $storeName }} — সকল স্বত্ব সংরক্ষিত</div>
</footer>

{{-- ══ STICKY ORDER BAR ══ --}}
<div class="sticky-cta-bar" id="stickyBar" style="opacity:0; transform:translateY(100%); pointer-events:none;">
  <div class="sticky-inner">
    <div class="info">
      <div class="p">৳{{ number_format($price, 0) }}</div>
      <div class="l">২ পিস কম্বো প্যাক</div>
    </div>
    <button type="button" class="btn" onclick="scrollToOrder()">🛒 অর্ডার করুন</button>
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
window.addEventListener('scroll', () => navbar.classList.toggle('scrolled', window.scrollY > 40), { passive: true });

// ── Reveal on scroll ──
const revealObs = new IntersectionObserver(entries => {
  entries.forEach(e => { if (e.isIntersecting) { e.target.classList.add('visible'); revealObs.unobserve(e.target); } });
}, { threshold: 0.1, rootMargin: '0px 0px -40px 0px' });
document.querySelectorAll('.reveal').forEach(el => revealObs.observe(el));

// ── Countdown timer: fixed per visitor (localStorage), auto-renews with a
// fresh random 2–3 day window once the current one expires ──
(function () {
  const STORAGE_KEY = 'bodymist_countdown_deadline';
  const MIN_SECONDS = 2 * 24 * 60 * 60;
  const MAX_SECONDS = 3 * 24 * 60 * 60;

  function randomDeadline() {
    const seconds = MIN_SECONDS + Math.floor(Math.random() * (MAX_SECONDS - MIN_SECONDS + 1));
    return Date.now() + seconds * 1000;
  }

  function getDeadline() {
    let stored = NaN;
    try { stored = parseInt(localStorage.getItem(STORAGE_KEY), 10); } catch (e) {}
    if (!stored || isNaN(stored) || stored <= Date.now()) {
      stored = randomDeadline();
      try { localStorage.setItem(STORAGE_KEY, String(stored)); } catch (e) {}
    }
    return stored;
  }

  let deadline = getDeadline();

  const elDays = document.getElementById('cdDays');
  const elHours = document.getElementById('cdHours');
  const elMinutes = document.getElementById('cdMinutes');
  const elSeconds = document.getElementById('cdSeconds');

  function pad(n) { return String(n).padStart(2, '0'); }

  function tick() {
    let remaining = deadline - Date.now();

    if (remaining <= 0) {
      deadline = randomDeadline();
      try { localStorage.setItem(STORAGE_KEY, String(deadline)); } catch (e) {}
      remaining = deadline - Date.now();
    }

    const days = Math.floor(remaining / (24 * 60 * 60 * 1000));
    const hours = Math.floor((remaining / (60 * 60 * 1000)) % 24);
    const minutes = Math.floor((remaining / (60 * 1000)) % 60);
    const seconds = Math.floor((remaining / 1000) % 60);

    if (elDays) elDays.textContent = pad(days);
    if (elHours) elHours.textContent = pad(hours);
    if (elMinutes) elMinutes.textContent = pad(minutes);
    if (elSeconds) elSeconds.textContent = pad(seconds);
  }

  tick();
  setInterval(tick, 1000);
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

// ── Gallery carousel ──
const galleryTrack = document.getElementById('galleryTrack');
const galleryDots = document.querySelectorAll('.gallery-dot');
if (galleryTrack) {
  galleryTrack.addEventListener('scroll', () => {
    const idx = Math.round(galleryTrack.scrollLeft / galleryTrack.clientWidth);
    galleryDots.forEach((d, i) => d.classList.toggle('active', i === idx));
  }, { passive: true });
}
function galleryMove(dir) {
  if (!galleryTrack) return;
  galleryTrack.scrollBy({ left: dir * galleryTrack.clientWidth, behavior: 'smooth' });
}
function galleryGoTo(index) {
  if (!galleryTrack) return;
  galleryTrack.scrollTo({ left: index * galleryTrack.clientWidth, behavior: 'smooth' });
}

// ── Facebook Pixel: AddToCart (fires once, on "Order Now" CTA click) ──
// Fires BOTH the browser pixel and a server-side CAPI mirror, sharing one
// eventID so Meta dedupes them instead of counting AddToCart twice.
let addToCartFired = false;
function fireAddToCart() {
  if (addToCartFired) return;
  addToCartFired = true;

  const eventId = (self.crypto?.randomUUID) ? crypto.randomUUID() : (Date.now() + '-' + Math.random());

  if (typeof fbq !== 'undefined') {
    fbq('track', 'AddToCart', {
      content_ids: ['{{ $product->id }}'],
      content_type: 'product',
      value: unitPrice,
      currency: 'BDT'
    }, { eventID: eventId });
  }

  ttqTrack('AddToCart', { content_ids: ['{{ $product->id }}'], content_type: 'product', value: unitPrice, currency: 'BDT' }, eventId);

  fetch('{{ route('bodymist.add-to-cart') }}', {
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

// ── Facebook Pixel: InitiateCheckout (fires once, on first keystroke in the order form) ──
let initiateCheckoutFired = false;
function fireInitiateCheckout() {
  if (initiateCheckoutFired) return;
  initiateCheckoutFired = true;

  const eventId = (self.crypto?.randomUUID) ? crypto.randomUUID() : (Date.now() + '-' + Math.random());

  if (typeof fbq !== 'undefined') {
    fbq('track', 'InitiateCheckout', {
      content_ids: ['{{ $product->id }}'],
      content_type: 'product',
      value: unitPrice,
      currency: 'BDT'
    }, { eventID: eventId });
  }

  ttqTrack('InitiateCheckout', { content_ids: ['{{ $product->id }}'], content_type: 'product', value: unitPrice, currency: 'BDT' }, eventId);

  fetch('{{ route('bodymist.initiate-checkout') }}', {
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

// ── Facebook Pixel: Contact (WhatsApp clicks) ──
document.querySelectorAll('.wa-btn, .wa-float').forEach(el => {
  el.addEventListener('click', () => {
    ttqTrack('Contact', { content_name: 'WhatsApp — Zero Body Mist Combo' });
    if (typeof fbq !== 'undefined') {
      fbq('track', 'Contact', { content_name: 'WhatsApp — Zero Body Mist Combo' });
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
const unitPrice = {{ $price }};
const productFreeShipping = @json($productFreeShipping);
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
    if (pcsEl) pcsEl.textContent = (qty * 2).toLocaleString('bn-BD');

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

    const formData = new FormData(form);
    const payload  = Object.fromEntries(formData);

    fetch('{{ route('bodymist.autosave') }}', {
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

let currentEventId = null;

async function submitOrder(customerChoice) {
    const btn = document.getElementById('submitBtn');
    const errorMsg = document.getElementById('errorMsg');
    btn.disabled = true;
    btn.textContent = 'অপেক্ষা করুন...';
    errorMsg.innerHTML = '';
    errorMsg.style.display = 'none';

    if (!currentEventId) {
        currentEventId = (self.crypto?.randomUUID) ? crypto.randomUUID() : (Date.now() + '-' + Math.random());
    }

    const formData = new FormData(document.getElementById('orderForm'));
    const payload = Object.fromEntries(formData);
    payload.event_id = currentEventId;
    if (customerChoice) payload.customer_choice = customerChoice;

    try {
        const res = await fetch('{{ route('bodymist.order') }}', {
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
        <div style="background:var(--p-50); border:1px solid var(--p-100); border-radius:10px; padding:.85rem; margin-top:.4rem;">
            <p style="font-size:.85rem; color:#334155; margin-bottom:.6rem;">আপনার নম্বরের সাথে <strong>${maskedEmail}</strong> ইমেইলের একটি অ্যাকাউন্ট যুক্ত আছে। কীভাবে এগিয়ে যেতে চান?</p>
            <div style="display:flex; gap:.5rem; flex-wrap:wrap;">
                <button type="button" onclick="submitOrder('email')" style="flex:1; background:var(--p-600); color:#fff; border:none; border-radius:8px; padding:.6rem .8rem; font-weight:700; font-size:.8rem; cursor:pointer;">ঐ অ্যাকাউন্ট দিয়ে চালিয়ে যান</button>
                <button type="button" onclick="submitOrder('new')" style="flex:1; background:#fff; color:#334155; border:1.5px solid var(--line); border-radius:8px; padding:.6rem .8rem; font-weight:700; font-size:.8rem; cursor:pointer;">নতুন অ্যাকাউন্ট তৈরি করুন</button>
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
