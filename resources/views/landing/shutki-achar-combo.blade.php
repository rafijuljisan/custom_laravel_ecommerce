{{-- resources/views/landing/shutki-achar-combo.blade.php --}}
@php
    /*
    |--------------------------------------------------------------------------
    | IMAGE SLOTS
    |--------------------------------------------------------------------------
    | Every poster/photo on this page is a slot. Upload a file with the exact
    | name into  public/images/achar-combo/  and the placeholder is replaced
    | automatically (no code change). Until then the slot shows its filename,
    | pixel size and shooting note.
    */
    $assetDir = 'images/achar-combo';

    $img = function (string $file, int $w, int $h, string $note, string $alt, array $o = []) use ($assetDir) {
        $path  = public_path("{$assetDir}/{$file}");
        $fill  = ! empty($o['fill']);
        $cls   = 'frame' . ($fill ? ' frame-fill' : '');
        $style = $fill ? '' : " style=\"aspect-ratio:{$w}/{$h}\"";

        if (is_file($path)) {
            $src   = asset("{$assetDir}/{$file}") . '?v=' . filemtime($path);
            $load  = ! empty($o['eager']) ? 'fetchpriority="high"' : 'loading="lazy"';
            return '<div class="' . $cls . '"' . $style . '><img src="' . $src . '" alt="' . e($alt) . '" width="' . $w . '" height="' . $h . '" ' . $load . ' decoding="async"></div>';
        }

        return '<div class="' . $cls . '"' . $style . '><div class="ph" role="img" aria-label="' . e($alt) . '">'
            . '<b>' . e($file) . '</b><span class="ph-size">' . $w . ' × ' . $h . ' px</span><small>' . e($note) . '</small></div></div>';
    };

    $bn = fn ($v) => strtr((string) $v, ['0'=>'০','1'=>'১','2'=>'২','3'=>'৩','4'=>'৪','5'=>'৫','6'=>'৬','7'=>'৭','8'=>'৮','9'=>'৯']);
    $money = fn ($v) => '৳' . $bn(number_format((float) $v, 0));
    $todo  = fn (string $t) => preg_replace('/\[(.+?)\]/u', '<mark class="todo">[$1]</mark>', e($t));

    /* ── Store settings ── */
    $storeName      = \App\Models\Setting::get('store_name', 'Ocean Caravan');
    $storeLogoPath  = \App\Models\Setting::get('store_logo');
    $storeLogo      = $storeLogoPath ? \Illuminate\Support\Facades\Storage::disk('public')->url($storeLogoPath) : null;
    $storeFaviconPath = \App\Models\Setting::get('store_favicon');
    $storeFavicon   = $storeFaviconPath ? \Illuminate\Support\Facades\Storage::disk('public')->url($storeFaviconPath) : null;
    $whatsapp        = \App\Models\Setting::get('whatsapp');
    $whatsappDisplay = $whatsapp ? trim($whatsapp) : null;
    $whatsappDigits  = $whatsapp ? preg_replace('/[^0-9]/', '', $whatsapp) : null;
    if ($whatsappDigits && preg_match('/^01\d{9}$/', $whatsappDigits)) {
        $whatsappDigits = '88' . $whatsappDigits;
    }
    // YouTube video ID, auto-extracted from the product's "Campaign video" link (Admin → Product form)
    $campaignVideoId = (string) ($product->campaign_video_id ?? '');

    /* ── Price is LIVE from the product row ── */
    $price    = $product->effective_price;
    $original = $product->discount_price ? $product->base_price : null;
    $productFreeShipping = (bool) $product->is_free_shipping;

    /* ── Dynamic checkout field flags (from AcharComboLandingController) ── */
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

    /* ── OG image ── */
    $ogFile  = public_path("{$assetDir}/og.jpg");
    $ogImage = is_file($ogFile) ? asset("{$assetDir}/og.jpg") : ($images[0] ?? ($product->getFirstMediaUrl('images') ?: null));
    if ($ogImage && ! \Illuminate\Support\Str::startsWith($ogImage, ['http://', 'https://'])) {
        $ogImage = url($ogImage);
    }

    /* ── EDIT HERE: the three pickles. Set 'weight' once the real weight is final (null hides it). ── */
    $achars = [
        ['name' => 'ছুরি মাছের আচার',    'file' => 'achar-churi.jpg',     'weight' => null, 'desc' => 'ছুরি মাছের নিজস্ব স্বাদ ও মসলার সমন্বয়ে তৈরি মজাদার আচার।'],
        ['name' => 'লইট্টা মাছের আচার',   'file' => 'achar-loitta.jpg',    'weight' => null, 'desc' => 'লইট্টা মাছের পরিচিত স্বাদে তৈরি খাবারের জন্য দারুণ একটি আয়োজন।'],
        ['name' => 'রূপচাঁদা মাছের আচার', 'file' => 'achar-rupchanda.jpg', 'weight' => null, 'desc' => 'রূপচাঁদা মাছের স্বাদে আপনার খাবারের টেবিলে যোগ হবে ভিন্ন মাত্রা।'],
    ];

    /* ── EDIT HERE: gift delivery rules. Text in [square brackets] is highlighted so it cannot be missed. ── */
    $giftRules = [
        ['নগদ উপহার',       'বক্সের ভেতরেই সরাসরি নগদ টাকা থাকবে, অথবা স্বর্ণালংকার জয়ের ক্ষেত্রে একটি উপহার কার্ড থাকবে। যে বক্সে যে উপহার নির্ধারিত, সেই বক্সের ভেতরে সেটিই (টাকা বা কার্ড) থাকবে।'],
        ['ডায়মন্ড রিং',     'ডায়মন্ড রিং বক্সের ভেতরে কার্ড আকারে থাকবে। কার্ড পেলে বিজয়ী আমাদের সঙ্গে যোগাযোগ করবেন, যাচাই শেষে আমরা প্রকৃত ডায়মন্ড রিংটি বুঝিয়ে দেব।'],
        ['সোনার চেইন',     'সোনার চেইন বক্সের ভেতরে কার্ড আকারে থাকবে। কার্ড পেলে বিজয়ী আমাদের সঙ্গে যোগাযোগ করবেন, যাচাই শেষে আমরা প্রকৃত সোনার চেইনটি বুঝিয়ে দেব।'],
        ['উপহার নির্ধারণ',   'প্রতিটি বক্সে তালিকাভুক্ত উপহারের মধ্য থেকে নিশ্চিত যেকোন একটি নির্ধারিত উপহার থাকবে। সব উপহার একসঙ্গে একটি বক্সে দেওয়া হবে না।'],
        ['ডেলিভারির সময়',  'বক্স খোলার আগে মূল্য পরিশোধ করতে হবে। ক্যাশ অন ডেলিভারির সুবিধা রয়েছে, অর্থাৎ ডেলিভারিম্যানের হাতে বক্স পাওয়ার সময় টাকা দিলেই চলবে। ডেলিভারির সময় ও এলাকা সম্পর্কিত বিস্তারিত অর্ডার নিশ্চিত করার সময় জানানো হবে।'],
        ['সমস্যা হলে',      'ডেলিভারিম্যানের সামনেই বক্স ও পণ্য পরীক্ষা করে নিন। পণ্য ক্ষতিগ্রস্ত বা ভুল হলে সঙ্গে সঙ্গে ফেরত দিতে পারবেন, এতে কোনো অতিরিক্ত চার্জ লাগবে না, সম্পূর্ণ বিনামূল্যে।'],
    ];

    $zoneText = $productFreeShipping
        ? 'এই কম্বোতে ডেলিভারি চার্জ ফ্রি।'
        : ($zones->isNotEmpty() ? 'ডেলিভারি চার্জ: ' . $zones->map(fn ($z) => $z->name . ' ' . $money($z->base_charge + $z->per_kg_charge))->implode('; ') . '।' : '');

    $faqs = [
        ['এটি কি কোনো লটারি বা প্রাইজ ড্র?', 'না। এটি কোনো লটারি বা প্রাইজ ড্র ক্যাম্পেইন নয়। প্রতিটি Special Achar Combo বক্সের সঙ্গে নিশ্চিত উপহার দেওয়া হচ্ছে।'],
        ['প্রতিটি বক্সেই কি উপহার থাকবে?', 'হ্যাঁ। প্রতিটি বক্সের সঙ্গে অন্তত ৳১০০ মূল্যের একটি নিশ্চিত উপহার থাকবে।'],
        ['সর্বোচ্চ কত টাকার উপহার রয়েছে?', 'এই ক্যাম্পেইনে নগদ ৳৩,০০,০০০ পর্যন্ত উপহার রয়েছে। এছাড়াও ডায়মন্ড রিং ও সোনার চেইনের মতো বিশেষ উপহার রয়েছে।'],
        ['কী কী উপহার পাওয়া যাবে?', 'নগদ ৳১০০, ৳৫০০, ৳১,০০০, ৳১০,০০০, ৳১,০০,০০০, ৳৩,০০,০০০ পর্যন্ত নগদ উপহার, ডায়মন্ড রিং কিংবা সোনার চেইন।'],
        ['কম্বোতে কী কী আচার রয়েছে?', 'এই কম্বোতে থাকছে ছুরি, লইট্টা ও রূপচাঁদা মাছের আচার।'],
        ['কীভাবে অর্ডার করব?', 'নিচের অর্ডার ফর্মে নাম, মোবাইল নম্বর ও সম্পূর্ণ ঠিকানা দিয়ে অর্ডার করুন। আমাদের টিম ফোনে যোগাযোগ করে নিশ্চিত করবে।'],
        ['পেমেন্ট কীভাবে করব?', 'ক্যাশ অন ডেলিভারিতে পণ্য গ্রহণের সময় মূল্য পরিশোধ করতে পারবেন।'],
        ['সারা বাংলাদেশে ডেলিভারি হয়?', trim('হ্যাঁ, সারা বাংলাদেশে ডেলিভারি করা হয়। ' . $zoneText)],
    ];
@endphp
<!DOCTYPE html>
<html lang="bn">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Ocean Caravan Special Achar Combo — প্রতিটি বক্সে নিশ্চিত উপহার</title>
<meta name="description" content="ছুরি, লইট্টা ও রূপচাঁদার সামুদ্রিক মাছের আচার। প্রতিটি বক্সের সঙ্গে নিশ্চিত উপহার—নগদ ৳১০০ থেকে ৳৩ লাখ পর্যন্ত, ডায়মন্ড রিং কিংবা সোনার চেইন। কোনো লটারি নয়।">
<meta property="og:title" content="এক বক্স আচার, সঙ্গে নিশ্চিত উপহার — Ocean Caravan">
<meta property="og:description" content="নগদ ৳৩ লাখ পর্যন্ত, ডায়মন্ড রিং কিংবা সোনার চেইন। কোনো লটারি নয়—প্রতিটি বক্সে উপহার।">
<meta property="og:type" content="product">
<meta property="og:url" content="{{ url()->current() }}">
<meta property="og:site_name" content="{{ $storeName }}">
@if($ogImage)
<meta property="og:image" content="{{ $ogImage }}">
<meta property="og:image:secure_url" content="{{ $ogImage }}">
<meta property="og:image:alt" content="{{ $product->name }}">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="এক বক্স আচার, সঙ্গে নিশ্চিত উপহার — Ocean Caravan">
<meta name="twitter:image" content="{{ $ogImage }}">
@endif
<meta name="robots" content="index, follow">
<link rel="icon" href="{{ $storeFavicon ?: '/favicon.ico' }}">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&family=Tiro+Bangla:ital@0;1&display=swap" rel="stylesheet">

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
  --sea: #0E2240; --sea-2: #1B3A66; --sea-3: #08152A;
  --foam: #EDF2F9; --white: #FBFCFE; --ice: #D9E6F6;
  --accent: #A9CBF5; --accent-d: #4C79B3;
  --cta: #D0401B; --cta-d: #9C2C0C;
  --ink: #0E1A2E; --muted: #5B677A; --line: #D0D9E6; --masala: #A3281C;
  --serif: 'Tiro Bangla', 'Noto Serif Bengali', serif;
  --sans: 'Anek Bangla', 'Noto Sans Bengali', system-ui, sans-serif;
  --wrap: 1180px;
}
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
html { scroll-behavior: smooth; -webkit-text-size-adjust: 100%; }
body { font-family: var(--sans); font-size: 1.0625rem; line-height: 1.75; color: var(--ink); background: var(--white); overflow-x: hidden; padding-bottom: 78px; -webkit-font-smoothing: antialiased; }
img { display: block; max-width: 100%; }
a { color: inherit; text-decoration: none; }
button, input, select, textarea { font: inherit; color: inherit; }
:focus-visible { outline: 3px solid var(--cta); outline-offset: 2px; }
h1, h2, h3 { font-family: var(--serif); font-weight: 400; line-height: 1.3; font-synthesis: none; }
.wrap, .container { max-width: var(--wrap); margin: 0 auto; padding: 0 20px; }
.section { padding: clamp(56px, 8vw, 112px) 0; }
.h-xl { font-size: clamp(2rem, 5.4vw, 3.7rem); line-height: 1.25; }
.lead { font-size: 1.12rem; max-width: 40rem; }
.cta-row { margin-top: 28px; }
.cta-row .btn { width: 100%; max-width: 440px; }

/* compat for landing.partials.social-proof */
.section-head { max-width: 640px; margin: 0 auto 32px; text-align: center; }
.section-title { font-family: var(--serif); font-weight: 400; font-size: clamp(1.6rem, 4vw, 2.5rem); }
.section-label, .section-sub { color: var(--muted); font-size: .95rem; }
.section-alt { background: var(--foam); }
.reveal { opacity: 1; }

/* ── Image slots ── */
.frame { position: relative; overflow: hidden; background: var(--sea-2); }
.frame-fill { position: absolute; inset: 0; }
.frame > img, .frame > .ph { position: absolute; inset: 0; width: 100%; height: 100%; }
.frame > img { object-fit: cover; }
.ph { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: .3rem; padding: 1.5rem 2rem; text-align: center; color: #C3CFE0; background: repeating-linear-gradient(135deg, var(--sea-2) 0 16px, #22477A 16px 32px); font-size: .9rem; line-height: 1.5; }
.ph::before, .ph::after { content: ""; position: absolute; width: 26px; height: 26px; border: 2px solid var(--accent); }
.ph::before { top: 12px; left: 12px; border-right: 0; border-bottom: 0; }
.ph::after { right: 12px; bottom: 12px; border-left: 0; border-top: 0; }
.ph b { color: #fff; font-size: 1rem; word-break: break-all; }
.ph-size { color: var(--accent); font-weight: 700; font-size: 1.15rem; }
.ph small { max-width: 32ch; opacity: .9; }
mark.todo { background: #FFE08A; color: var(--ink); padding: 0 .25em; border-radius: 2px; }

/* ── Buttons ── */
.btn { display: inline-flex; align-items: center; justify-content: center; gap: .6rem; min-height: 56px; padding: .8rem 1.8rem; background: var(--cta); color: #fff; font-weight: 700; font-size: 1.08rem; border: 0; border-radius: 3px; cursor: pointer; box-shadow: 0 4px 0 var(--cta-d); transition: transform .15s, box-shadow .15s; }
.btn:hover { background: #DA4A24; }
.btn:active { transform: translateY(3px); box-shadow: 0 1px 0 var(--cta-d); }
.btn:disabled { opacity: .6; cursor: wait; }
.btn-block { width: 100%; }
.btn-dark { background: var(--sea); color: #fff; box-shadow: 0 4px 0 var(--sea-3); }
.btn-dark:active { box-shadow: 0 1px 0 var(--sea-3); }

/* ── Header ── */
.top { background: var(--sea-3); color: #E6ECF5; text-align: center; font-size: .88rem; padding: .45rem 1rem; }
.nav { position: sticky; top: 0; z-index: 200; background: var(--white); border-bottom: 1px solid var(--line); }
.nav-in { display: flex; align-items: center; justify-content: space-between; gap: 1rem; min-height: 72px; padding-top: 6px; padding-bottom: 6px; }
.logo img { height: 52px; width: auto; max-width: 190px; object-fit: contain; }
.logo b { font-family: var(--serif); font-weight: 400; font-size: 1.35rem; color: var(--sea); }
.nav-r { display: flex; align-items: center; gap: 1rem; }
.wa { display: inline-flex; align-items: center; gap: .5rem; font-weight: 600; font-size: .92rem; color: var(--sea); }
.wa svg { width: 24px; height: 24px; fill: #1FA855; flex-shrink: 0; }
.nav .btn { min-height: 42px; padding: .35rem 1.1rem; font-size: .95rem; box-shadow: none; border: 0; }
@media (max-width: 520px) {
  .wa span { display: none; }
  .logo img { height: 44px; max-width: 150px; }
}

/* ── Hero ── */
.hero { background: var(--sea); color: #E6ECF5; padding: clamp(36px, 6vw, 84px) 0 clamp(52px, 7vw, 104px); overflow: hidden; }
.hero-grid { display: grid; gap: 30px; grid-template-areas: "head" "poster" "buy"; }
.hero-head { grid-area: head; }
.hero-poster { grid-area: poster; position: relative; margin: 0 14px 14px 0; }
.hero-buy { grid-area: buy; }
.hero-title { font-size: clamp(2.6rem, 8.4vw, 5rem); line-height: 1.18; color: #fff; }
.hero-lead { margin-top: 1.2rem; font-size: 1.16rem; max-width: 36rem; color: #F3F5F9; }
.hero-sub { margin-top: .9rem; max-width: 36rem; color: #9FB0C8; }
.hero-poster::before { content: ""; position: absolute; inset: 14px -14px -14px 14px; background: var(--accent-d); }
.hero-poster .frame { z-index: 1; }
.seal { position: absolute; z-index: 2; left: -8px; bottom: 28px; width: 118px; height: 118px; border-radius: 50%; background: var(--cta); color: #fff; border: 3px solid #fff; display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; line-height: 1.25; transform: rotate(-8deg); animation: stamp .55s .35s cubic-bezier(.2, .9, .3, 1.2) both; }
.seal small { font-size: .74rem; font-weight: 700; }
.seal strong { font-family: var(--serif); font-weight: 400; font-size: 1.12rem; }
@keyframes stamp { from { transform: scale(1.8) rotate(-24deg); opacity: 0; } to { transform: rotate(-8deg); opacity: 1; } }
.price { display: flex; align-items: baseline; flex-wrap: wrap; gap: .2rem 1rem; margin-bottom: 18px; }
.price-l { width: 100%; font-size: .92rem; color: #9FB0C8; }
.price-n { font-family: var(--serif); font-weight: 400; font-size: clamp(2.6rem, 7vw, 3.6rem); line-height: 1.1; color: #fff; }
.price-old { font-size: 1.2rem; color: #9FB0C8; }
.price-save { font-weight: 600; font-size: .92rem; color: var(--accent); }
.hero-buy .btn { max-width: 440px; }
.facts { list-style: none; display: grid; gap: .35rem; margin-top: 20px; font-size: .98rem; color: #E6ECF5; }
.facts li { display: flex; align-items: center; gap: .6rem; }
.facts svg { width: 18px; height: 18px; color: var(--accent); flex-shrink: 0; }
@media (min-width: 960px) {
  .hero-grid { grid-template-columns: 1.1fr .9fr; grid-template-rows: auto 1fr; grid-template-areas: "head poster" "buy poster"; gap: 28px 80px; align-items: start; }
  .hero-poster { margin: 0 14px 14px 0; }
  .seal { left: -44px; width: 132px; height: 132px; }
}

/* ── Guarantee ── */
.guar { background: var(--foam); }
.guar-grid { display: grid; gap: 40px; align-items: center; }
.guar-body { margin-top: 28px; display: grid; gap: 22px; max-width: 36rem; }
.guar-body p { padding-left: 18px; border-left: 4px solid var(--accent-d); }
.guar-body p:last-child { font-family: var(--serif); font-size: 1.35rem; line-height: 1.5; color: var(--sea); }
@media (min-width: 900px) { .guar-grid { grid-template-columns: 5fr 6fr; gap: 88px; } }

/* ── Gifts ── */
.gifts { background: var(--ice); color: var(--sea); }
.gifts .lead { margin-top: 14px; }
.posters { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-top: 44px; }
.posters figure:first-child { grid-column: 1 / -1; }
.posters figcaption { margin-top: .5rem; font-family: var(--serif); font-size: 1.25rem; }
@media (min-width: 760px) {
  .posters { grid-template-columns: repeat(3, 1fr); gap: 20px; }
  .posters figure:first-child { grid-column: auto; }
  .posters figure:nth-child(2) { margin-top: 44px; }
}
.tickets { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-top: 48px; list-style: none; }
@media (min-width: 760px) { .tickets { grid-template-columns: repeat(4, 1fr); gap: 14px; } }
.tk { display: flex; flex-direction: column; justify-content: center; min-height: 118px; padding: 1rem 1.5rem; background: var(--white); color: var(--sea);
  -webkit-mask: radial-gradient(circle 10px at 0 50%, #0000 97%, #000) 0 0 / 51% 100% no-repeat, radial-gradient(circle 10px at 100% 50%, #0000 97%, #000) 100% 0 / 51% 100% no-repeat;
          mask: radial-gradient(circle 10px at 0 50%, #0000 97%, #000) 0 0 / 51% 100% no-repeat, radial-gradient(circle 10px at 100% 50%, #0000 97%, #000) 100% 0 / 51% 100% no-repeat; }
.tk-l { font-size: .88rem; color: var(--muted); }
.tk-a { font-family: var(--serif); font-size: clamp(1.5rem, 3.4vw, 2.2rem); line-height: 1.25; }
.tk-dark { background: var(--sea); color: #fff; }
.tk-dark .tk-l { color: #9FB0C8; }
.tk-dark .tk-a { color: var(--accent); }
.gifts-note { margin-top: 36px; max-width: 44rem; display: grid; gap: .6rem; }
.gifts-note strong { font-family: var(--serif); font-weight: 400; font-size: 1.35rem; line-height: 1.5; }
.gifts .btn { margin-top: 26px; }

/* ── Product ── */
.items { display: grid; grid-auto-flow: column; grid-auto-columns: 76%; gap: 16px; margin-top: 40px; overflow-x: auto; scroll-snap-type: x mandatory; padding-bottom: 6px; scrollbar-width: none; }
.items::-webkit-scrollbar { display: none; }
.items > * { scroll-snap-align: start; }
.item h3 { font-size: 1.6rem; margin-top: 14px; }
.item p { margin-top: 4px; color: var(--muted); }
.item .wt { display: inline-block; margin-top: 6px; font-weight: 600; color: var(--sea-2); }
@media (min-width: 820px) { .items { grid-auto-flow: row; grid-auto-columns: auto; grid-template-columns: repeat(3, 1fr); gap: 24px; overflow: visible; } }
.combo { display: grid; gap: 28px; align-items: center; margin-top: clamp(48px, 7vw, 88px); background: var(--sea); color: #E6ECF5; }
.combo-info { padding: 8px 20px 32px; }
.combo-info h3 { font-size: clamp(1.6rem, 3.6vw, 2.3rem); color: #fff; }
.combo-list { list-style: none; margin: 18px 0 22px; }
.combo-list li { display: flex; justify-content: space-between; gap: 1rem; padding: .6rem 0; border-bottom: 1px dashed #3A5A8C; }
.combo-list span:last-child { color: var(--accent); font-weight: 600; }
.combo-price { display: flex; align-items: baseline; gap: .8rem; margin-bottom: 16px; }
.combo-price b { font-family: var(--serif); font-weight: 400; font-size: 2.4rem; color: #fff; }
.combo-price span { color: #9FB0C8; font-size: .92rem; }
@media (min-width: 900px) { .combo { grid-template-columns: 1.15fr .85fr; gap: 0; } .combo-info { padding: 40px 44px; } }

/* ── Taste band ── */
.taste { position: relative; min-height: min(78vh, 660px); display: flex; align-items: flex-end; color: #fff; background: var(--sea-3); overflow: hidden; }
.taste::after { content: ""; position: absolute; inset: 0; background: linear-gradient(to top, rgba(8,21,42,.92) 0%, rgba(8,21,42,.55) 45%, rgba(8,21,42,0) 80%); z-index: 1; }
.taste .wrap { position: relative; z-index: 2; padding-top: 120px; padding-bottom: clamp(36px, 6vw, 72px); }
.taste h2 { font-size: clamp(1.9rem, 5vw, 3.4rem); max-width: 22ch; }
.taste p { margin-top: 14px; max-width: 38rem; color: #E6ECF5; }

/* ── Video ── */
.vid { background: var(--sea); color: #E6ECF5; }
.vid-grid { display: grid; gap: 32px; align-items: center; }
.vid h2 { color: #fff; }
.vid p { margin-top: 14px; }
.video { position: relative; aspect-ratio: 1 / 1; width: 100%; max-width: 560px; margin: 0 auto; background: #000; }
.video iframe { position: absolute; inset: 0; width: 100%; height: 100%; border: 0; z-index: 3; }
.video-play { position: absolute; z-index: 2; inset: 0; margin: auto; width: 84px; height: 84px; border-radius: 50%; border: 0; background: var(--cta); color: #fff; cursor: pointer; display: flex; align-items: center; justify-content: center; box-shadow: 0 0 0 10px rgba(208,64,27,.35); }
.video-play svg { width: 34px; height: 34px; margin-left: 4px; }
@media (min-width: 960px) { .vid-grid { grid-template-columns: 1fr 1fr; gap: 64px; } .video { margin: 0 0 0 auto; } }

/* ── Steps ── */
.steps { background: var(--foam); }
.steps-grid { display: grid; gap: 28px; margin-top: 40px; list-style: none; }
.step { border-top: 3px solid var(--sea); padding-top: 14px; }
.step-n { font-family: var(--serif); font-size: 3rem; line-height: 1; color: var(--sea-2); }
.step h3 { font-size: 1.3rem; margin-top: 10px; }
.step p { color: var(--muted); margin-top: 4px; }
@media (min-width: 760px) { .steps-grid { grid-template-columns: repeat(4, 1fr); gap: 24px; } }

/* ── Rules ── */
.rules-grid { display: grid; gap: 44px; }
.rules dl { margin-top: 28px; }
.rules dl > div { display: grid; gap: 2px; padding: 16px 0; border-bottom: 1px solid var(--line); }
.rules dt { font-weight: 700; color: var(--sea); }
.rules dd { color: #2B3A52; }
.rules-pics { display: grid; gap: 16px; align-content: start; }
@media (min-width: 900px) { .rules-grid { grid-template-columns: 6fr 5fr; gap: 80px; } .rules-pics .frame:last-child { margin-left: 14%; } }

/* ── FAQ ── */
.faq { background: var(--foam); }
.faq-grid { display: grid; gap: 28px; }
.faq-list details { border-bottom: 1px solid var(--line); }
.faq-list summary { list-style: none; cursor: pointer; display: flex; justify-content: space-between; align-items: center; gap: 1rem; padding: 1.15rem 0; font-weight: 600; }
.faq-list summary::-webkit-details-marker { display: none; }
.faq-list summary::after { content: "+"; font-size: 1.6rem; line-height: 1; color: var(--sea-2); transition: transform .2s; flex-shrink: 0; }
.faq-list details[open] summary::after { transform: rotate(45deg); }
.faq-list details p { padding: 0 0 1.2rem; color: #2B3A52; max-width: 42rem; }
@media (min-width: 900px) { .faq-grid { grid-template-columns: 4fr 7fr; gap: 80px; } .faq-grid > div:first-child { position: sticky; top: 96px; align-self: start; } }

/* ── Order ── */
.order { background: var(--sea); color: #E6ECF5; }
.order h2 { color: #fff; }
.order .lead { margin-top: 14px; }
.order-banner { margin-top: 36px; }
.order-panel { display: grid; margin-top: 28px; background: var(--white); color: var(--ink); }
.form-col { padding: 26px 20px; }
.sum-col { padding: 26px 20px; background: var(--foam); }
.form-col h3, .sum-col h3 { font-size: 1.5rem; margin-bottom: 18px; color: var(--sea); }
@media (min-width: 900px) { .order-panel { grid-template-columns: 1.25fr .75fr; } .form-col, .sum-col { padding: 44px; } .sum-col { position: relative; } .sum-in { position: sticky; top: 96px; } }
.fields { display: grid; gap: 16px; grid-template-columns: 1fr; }
@media (min-width: 560px) { .fields { grid-template-columns: 1fr 1fr; } }
.fld.wide { grid-column: 1 / -1; }
.fld label { display: block; font-weight: 600; font-size: .94rem; margin-bottom: .3rem; }
.req { color: var(--masala); font-style: normal; margin-left: .15rem; }
.opt { color: var(--muted); font-weight: 400; font-style: normal; font-size: .82rem; margin-left: .3rem; }
input, select, textarea { width: 100%; padding: .8rem .95rem; background: #fff; border: 1.5px solid var(--line); border-radius: 3px; font-size: 1rem; }
textarea { resize: vertical; min-height: 84px; }
input:focus, select:focus, textarea:focus { outline: none; border-color: var(--sea-2); box-shadow: 0 0 0 3px rgba(76,121,179,.35); }
.note { font-size: .86rem; color: var(--masala); font-weight: 600; margin-top: 10px; }
.zone-box { margin-top: 20px; }
.zone-box > label { display: block; font-weight: 600; font-size: .94rem; margin-bottom: .4rem; }
.zones { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 10px; }
.zone { position: relative; cursor: pointer; }
.zone input { position: absolute; inset: 0; width: 100%; height: 100%; opacity: 0; cursor: pointer; }
.zone-b { display: block; padding: .7rem .9rem; border: 1.5px solid var(--line); border-radius: 3px; background: #fff; }
.zone-b b { display: block; font-weight: 600; }
.zone-b small { color: var(--muted); font-size: .84rem; }
.zone input:checked + .zone-b { border-color: var(--sea); background: var(--foam); box-shadow: inset 0 0 0 1px var(--sea); }
.zone input:focus-visible + .zone-b { outline: 3px solid var(--cta); outline-offset: 2px; }
.more { margin-top: 20px; }
.more summary { cursor: pointer; font-weight: 600; color: var(--sea-2); margin-bottom: 14px; }
.sum-name { font-weight: 600; }
.sum-gift { margin: 12px 0 16px; padding: .7rem .9rem; background: var(--sea); color: #fff; border-radius: 3px; }
.sum-gift b { color: var(--accent); font-family: var(--serif); font-weight: 400; font-size: 1.2rem; }
.sum-row { display: flex; justify-content: space-between; padding: .55rem 0; border-bottom: 1px dashed #B9C3D3; }
.sum-row.grand { border: 0; padding-top: 1rem; font-family: var(--serif); font-size: 1.6rem; color: var(--sea); }
.sum-col .btn { margin-top: 18px; }
.coupon { margin-bottom: 12px; background: #fff; border: 1.5px solid var(--line); border-radius: 3px; }
.coupon summary { list-style: none; cursor: pointer; display: flex; justify-content: space-between; align-items: center; gap: 1rem; min-height: 48px; padding: .6rem .9rem; font-weight: 600; font-size: .94rem; }
.coupon summary::-webkit-details-marker { display: none; }
.coupon summary::after { content: ""; width: 9px; height: 9px; margin-right: 4px; border-right: 2px solid var(--sea-2); border-bottom: 2px solid var(--sea-2); transform: rotate(45deg); transition: transform .2s; flex-shrink: 0; }
.coupon[open] summary::after { transform: rotate(225deg); }
.coupon-body { padding: 0 .9rem .9rem; }
.coupon-row { display: flex; gap: 8px; }
.coupon-row input { flex: 1; min-width: 0; text-transform: uppercase; }
.coupon-btn { padding: 0 1.1rem; border: 0; border-radius: 3px; background: var(--sea); color: #fff; font-weight: 600; cursor: pointer; }
.coupon-btn:disabled { opacity: .6; cursor: wait; }
.coupon-msg { font-size: .88rem; font-weight: 600; color: var(--masala); margin-top: 6px; }
.coupon-msg.ok { color: #157A3C; }
.cod { text-align: center; font-size: .9rem; color: var(--muted); margin-top: 12px; }
.err { color: var(--masala); font-weight: 600; margin-top: 14px; }
.conflict { margin-top: 12px; padding: 1rem; background: #fff; border: 1.5px solid var(--sea); color: var(--ink); font-weight: 400; }
.conflict p { font-size: .94rem; margin-bottom: .7rem; }
.conflict div { display: flex; gap: .5rem; flex-wrap: wrap; }
.conflict button { flex: 1; min-width: 150px; padding: .65rem .8rem; border-radius: 3px; border: 1.5px solid var(--sea); background: var(--sea); color: #fff; font-weight: 600; cursor: pointer; }
.conflict button.alt { background: #fff; color: var(--sea); }
.order-end { margin-top: 30px; text-align: center; font-family: var(--serif); font-size: 1.4rem; color: var(--accent); }

/* ── Footer, sticky bar, WhatsApp ── */
.foot { background: var(--sea-3); color: #9FB0C8; text-align: center; font-size: .88rem; padding: 32px 20px; }
.foot b { display: block; color: #fff; font-family: var(--serif); font-weight: 400; font-size: 1.3rem; margin-bottom: 4px; }
.sticky { position: fixed; left: 0; right: 0; bottom: 0; z-index: 300; background: var(--sea); border-top: 2px solid var(--accent-d); padding: .6rem .9rem; transform: translateY(105%); transition: transform .25s ease; pointer-events: none; }
.sticky.on { transform: none; pointer-events: auto; }
.sticky-in { max-width: 520px; margin: 0 auto; display: flex; align-items: center; gap: .8rem; }
.sticky-p { font-family: var(--serif); font-size: 1.6rem; color: var(--accent); line-height: 1.1; white-space: nowrap; }
.sticky-p small { display: block; font-family: var(--sans); font-size: .72rem; color: #9FB0C8; }
.sticky .btn { flex: 1; min-height: 48px; padding: .5rem 1rem; font-size: 1rem; }
.wa-float { position: fixed; right: 14px; bottom: 90px; z-index: 290; width: 52px; height: 52px; border-radius: 50%; background: #1FA855; display: flex; align-items: center; justify-content: center; box-shadow: 0 6px 18px rgba(8,21,42,.3); }
.wa-float svg { width: 30px; height: 30px; fill: #fff; }
@media (min-width: 960px) { body { padding-bottom: 0; } .sticky { display: none; } .wa-float { bottom: 24px; } }
@media (prefers-reduced-motion: reduce) { html { scroll-behavior: auto; } .seal { animation: none; } .sticky { transition: none; } }
</style>
</head>
<body>

<svg width="0" height="0" style="position:absolute" aria-hidden="true" focusable="false">
  <symbol id="wa-icon" viewBox="0 0 24 24">
    <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/>
  </symbol>
  <symbol id="i-check" viewBox="0 0 20 20"><path d="M4 10.5l4 4 8-9" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></symbol>
  <symbol id="i-play" viewBox="0 0 24 24"><path d="M6 3.5v17l14-8.5z" fill="currentColor"/></symbol>
</svg>

<div class="top">প্রতিটি বক্সে নিশ্চিত উপহার—কোনো লটারি নয়, কোনো প্রাইজ ড্র নয়</div>

<header class="nav">
  <div class="wrap nav-in">
    <a href="/" class="logo">
      @if($storeLogo)<img src="{{ $storeLogo }}" alt="{{ $storeName }}">@else<b>{{ $storeName }}</b>@endif
    </a>
    <div class="nav-r">
      @if($whatsappDigits)
      <a href="https://wa.me/{{ $whatsappDigits }}" target="_blank" rel="noopener" class="wa" aria-label="WhatsApp: {{ $whatsappDisplay }}">
        <svg aria-hidden="true"><use href="#wa-icon"/></svg><span>{{ $whatsappDisplay }}</span>
      </a>
      @endif
      <button type="button" class="btn" data-order>অর্ডার করুন</button>
    </div>
  </div>
</header>

{{-- ══ HERO ══ --}}
<section class="hero">
  <div class="wrap hero-grid">
    <div class="hero-head">
      <h1 class="hero-title">এক বক্স আচার,<br>সঙ্গে নিশ্চিত উপহার</h1>
      <p class="hero-lead">কোনো লটারি নয়—প্রতিটি বক্সের সঙ্গে থাকছে একটি নিশ্চিত উপহার। নগদ ১০০ থেকে ৩ লাখ টাকা পর্যন্ত, ডায়মন্ড রিং কিংবা সোনার চেইন। </p>
      <p class="hero-sub">Ocean Caravan Special Achar Combo: ছুরি, লইট্টা ও রূপচাঁদার সুস্বাদু সামুদ্রিক মাছের আচার।</p>
    </div>

    <figure class="hero-poster">
      {!! $img('hero-poster.jpg', 1200, 1500, 'Poster: closed combo box in the centre, real cash bundles, diamond ring and gold chain fanned around it. Keep the bottom-left corner clean — the seal sits there.', $product->name . ' ও উপহারের পোস্টার', ['eager' => true]) !!}
      <div class="seal" aria-hidden="true"><small>কোনো লটারি নয়</small><strong>প্রতিটি বক্সে<br>উপহার</strong></div>
    </figure>

    <div class="hero-buy">
      <div class="price">
        <span class="price-l">কম্বো মূল্য</span>
        <strong class="price-n">{{ $money($price) }}</strong>
        @if($original && $original > $price)
          <s class="price-old">{{ $money($original) }}</s>
          <span class="price-save">{{ $money($original - $price) }} সাশ্রয়</span>
        @endif
      </div>
      <button type="button" class="btn btn-block" data-order>উপহারসহ কম্বো অর্ডার করুন</button>
      <ul class="facts">
        <li><svg aria-hidden="true"><use href="#i-check"/></svg>ক্যাশ অন ডেলিভারি, অগ্রিম টাকা লাগবে না</li>
        <li><svg aria-hidden="true"><use href="#i-check"/></svg>সারা বাংলাদেশে ডেলিভারি</li>
        @if($productFreeShipping)<li><svg aria-hidden="true"><use href="#i-check"/></svg>ডেলিভারি চার্জ ফ্রি</li>@endif
      </ul>
    </div>
  </div>
</section>

{{-- ══ GUARANTEED GIFT ══ --}}
<section class="section guar">
  <div class="wrap guar-grid">
    {!! $img('unboxing.jpg', 1000, 1250, 'Hands opening the combo box, a gift envelope visible inside next to the jars. Natural window light, no studio gloss.', 'বক্স খুলছেন একজন গ্রাহক') !!}
    <div>
      <h2 class="h-xl">কোনো লটারি নয়, কোনো অপেক্ষা নয়—প্রতিটি বক্সেই নিশ্চিত উপহার!</h2>
      <div class="guar-body">
        <p>সাধারণত উপহার পাওয়ার জন্য থাকে লটারি কিংবা প্রাইজ ড্রয়ের অপেক্ষা। কিন্তু Ocean Caravan-এর এই ক্যাম্পেইনে তেমন কিছুই নেই।</p>
        <p>আপনি একটি Special Achar Combo অর্ডার করলেই আপনার বক্সের সঙ্গে থাকছে একটি নিশ্চিত উপহার। প্রতিটি বক্সে থাকছে অন্তত ৳১০০ মূল্যের উপহার।</p>
        <p>বক্স খুললেই দেখতে পাবেন আপনার জন্য কী উপহার রাখা হয়েছে! আচারও থাকছে, উপহারও থাকছে—একসঙ্গেই!</p>
      </div>
      <div class="cta-row">
        <button type="button" class="btn" data-order>উপহারসহ কম্বো অর্ডার করুন</button>
      </div>
    </div>
  </div>
</section>

{{-- ══ GIFT SHOWCASE ══ --}}
<section class="section gifts">
  <div class="wrap">
    <h2 class="h-xl">আপনার বক্সে কী উপহার থাকছে?</h2>
    <p class="lead">নগদ অর্থ থেকে শুরু করে আকর্ষণীয় গহনা—এই ক্যাম্পেইনের উপহারের তালিকা:</p>

    <div class="posters">
      <figure>
        {!! $img('gift-cash.jpg', 1000, 1250, 'Real Bangladeshi taka: stacked bundles of ৳500 and ৳1000 notes, a banded ৳1,00,000 bundle in front. No stock or foreign currency.', 'নগদ টাকার উপহার') !!}
        <figcaption>নগদ ৳১০০ থেকে ৳৩,০০,০০০ পর্যন্ত</figcaption>
      </figure>
      <figure>
        {!! $img('gift-ring.jpg', 1000, 1250, 'The actual diamond ring on dark velvet, certificate card beside it if available. Macro, sharp stone.', 'ডায়মন্ড রিং') !!}
        <figcaption>ডায়মন্ড রিং</figcaption>
      </figure>
      <figure>
        {!! $img('gift-chain.jpg', 1000, 1250, 'The actual gold chain, coiled on dark fabric. Show the hallmark or weight tag in frame.', 'সোনার চেইন') !!}
        <figcaption>সোনার চেইন</figcaption>
      </figure>
    </div>

    <ul class="tickets">
      <li class="tk"><span class="tk-l">নগদ</span><span class="tk-a">৳১০০</span></li>
      <li class="tk"><span class="tk-l">নগদ</span><span class="tk-a">৳৫০০</span></li>
      <li class="tk"><span class="tk-l">নগদ</span><span class="tk-a">৳১,০০০</span></li>
      <li class="tk"><span class="tk-l">নগদ</span><span class="tk-a">৳১০,০০০</span></li>
      <li class="tk"><span class="tk-l">নগদ</span><span class="tk-a">৳১,০০,০০০</span></li>
      <li class="tk tk-dark"><span class="tk-l">নগদ, সর্বোচ্চ</span><span class="tk-a">৳৩,০০,০০০</span></li>
      <li class="tk tk-dark"><span class="tk-l">বিশেষ উপহার</span><span class="tk-a">ডায়মন্ড রিং</span></li>
      <li class="tk tk-dark"><span class="tk-l">বিশেষ উপহার</span><span class="tk-a">সোনার চেইন</span></li>
    </ul>

    <div class="gifts-note">
      <p>প্রতিটি কম্বো বক্সের সঙ্গে থাকবে তালিকাভুক্ত উপহারগুলোর মধ্য থেকে একটি নির্ধারিত উপহার। সব উপহার একসঙ্গে একটি বক্সে দেওয়া হবে না।</p>
      <strong>আপনার বক্সে কোন উপহারটি থাকছে, তা জানতে অর্ডার করুন এবং বক্সটি খুলে দেখুন!</strong>
    </div>
    <button type="button" class="btn" data-order>উপহারসহ কম্বো অর্ডার করুন</button>
  </div>
</section>

{{-- ══ PRODUCT ══ --}}
<section class="section">
  <div class="wrap">
    <h2 class="h-xl" style="max-width:20ch">উপহারের চমক তো থাকছেই, এবার আসি আসল স্বাদের কথায়!</h2>
    <p class="lead" style="margin-top:14px">Ocean Caravan Special Achar Combo-তে থাকছে সামুদ্রিক মাছের তিনটি জনপ্রিয় আচার।</p>

    <div class="items">
      @foreach($achars as $a)
      <article class="item">
        {!! $img($a['file'], 1000, 1250, 'Open jar, fish pieces glistening in mustard oil, label facing the camera and readable. Dark teal or wood backdrop.', $a['name']) !!}
        <h3>{{ $a['name'] }}</h3>
        <p>{{ $a['desc'] }}</p>
        @if($a['weight'])<span class="wt">{{ $a['weight'] }}</span>@endif
      </article>
      @endforeach
    </div>

    <div class="combo">
      {!! $img('combo-box.jpg', 1600, 1000, 'Top-down flat lay: the closed gift box with the three jars laid out around it. Even light, clean surface.', 'Special Achar Combo বক্স ও তিনটি আচারের বোতল') !!}
      <div class="combo-info">
        <h3>এক কম্বোতে তিন ধরনের সামুদ্রিক মাছের আচার!</h3>
        <ul class="combo-list">
          @foreach($achars as $a)
            <li><span>{{ $a['name'] }}</span>@if($a['weight'])<span>{{ $a['weight'] }}</span>@endif</li>
          @endforeach
        </ul>
        <div class="combo-price"><b>{{ $money($price) }}</b><span>কম্বো মূল্য</span></div>
        <button type="button" class="btn btn-block" data-order>এখনই অর্ডার করুন</button>
      </div>
    </div>
  </div>
</section>

{{-- ══ TASTE BAND ══ --}}
<section class="taste">
  {!! $img('taste.jpg', 1920, 1080, 'Steaming plate of rice with a spoon of achar on the side. Subject sits in the right half; keep the left half darker and calm for the text.', 'গরম ভাতের সঙ্গে সামুদ্রিক মাছের আচার', ['fill' => true]) !!}
  <div class="wrap">
    <h2>গরম ভাতের সঙ্গে সামুদ্রিক মাছের আচার—স্বাদটা একবার ভেবেই দেখুন!</h2>
    <p>বাছাই করা সামুদ্রিক মাছ, ঘানি-ভাঙা সরিষার তেল ও মসলার সমন্বয়ে যত্ন করে তৈরি Ocean Caravan-এর আচার। দুপুরের গরম ভাত, রাতের খাবার কিংবা পরিবারের সঙ্গে একসঙ্গে খাওয়ার আয়োজন—তিন ধরনের আচার, তিন রকমের স্বাদ, সবই এক কম্বোতে।</p>
  </div>
</section>

{{-- ══ CAMPAIGN VIDEO ══ --}}
<section class="section vid">
  <div class="wrap vid-grid">
    <div>
      <h2 class="h-xl">আচার কিনে ৩ লাখ টাকা! ব্যাপারটা কী?</h2>
      <p>তিনি নিজেই খুলে দেখেছেন Ocean Caravan Special Achar Combo-এর বক্স। বক্সের ভেতরে কী আছে? কী ধরনের উপহার থাকছে? আর এই কম্বোর বিশেষত্বই বা কী?</p>
      <p>দেখুন পুরো ভিডিওটি এবং জেনে নিন ক্যাম্পেইনের বিস্তারিত।</p>
      <div class="cta-row">
        <button type="button" class="btn" data-order>এখনই অর্ডার করুন</button>
      </div>
    </div>
    <div class="video" id="video" data-id="{{ $campaignVideoId }}">
      {!! $img('video-poster.jpg', 1000, 1000, 'Square frame from the campaign video: Afzal Sharif opening the box. Subject centred.', 'আফজাল শরীফের ক্যাম্পেইন ভিডিও', ['fill' => true]) !!}
      @if($campaignVideoId)
        <button type="button" class="video-play" aria-label="ভিডিও চালু করুন"><svg aria-hidden="true"><use href="#i-play"/></svg></button>
      @endif
    </div>
  </div>
</section>

{{-- ══ HOW IT WORKS ══ --}}
<section class="section steps">
  <div class="wrap">
    <h2 class="h-xl" style="max-width:20ch">অর্ডার থেকে উপহার পাওয়া—পুরো প্রক্রিয়াটি খুব সহজ!</h2>
    <ol class="steps-grid">
      <li class="step"><div class="step-n">১</div><h3>অর্ডার করুন</h3><p>নিচের অর্ডার ফর্মে আপনার নাম, মোবাইল নম্বর ও ডেলিভারি ঠিকানা দিন।</p></li>
      <li class="step"><div class="step-n">২</div><h3>অর্ডার নিশ্চিত করুন</h3><p>আমাদের টিম ফোন করে আপনার অর্ডার ও ডেলিভারির তথ্য নিশ্চিত করবে।</p></li>
      <li class="step"><div class="step-n">৩</div><h3>বক্স গ্রহণ করুন</h3><p>আপনার ঠিকানায় পৌঁছে যাবে Ocean Caravan Special Achar Combo।</p></li>
      <li class="step"><div class="step-n">৪</div><h3>উপহার খুলে দেখুন</h3><p>প্রতিটি বক্সের সঙ্গে থাকা নিশ্চিত উপহারটি গ্রহণ করুন।</p></li>
    </ol>
  </div>
</section>

{{-- ══ GIFT RULES / PROOF ══ --}}
<section class="section rules">
  <div class="wrap rules-grid">
    <div>
      <h2 class="h-xl">উপহার কীভাবে আপনার হাতে পৌঁছাবে?</h2>
      <dl>
        @foreach($giftRules as [$term, $text])
          <div><dt>{{ $term }}</dt><dd>{!! $todo($text) !!}</dd></div>
        @endforeach
      </dl>
      <div class="cta-row">
        <button type="button" class="btn" data-order>উপহারসহ কম্বো অর্ডার করুন</button>
      </div>
    </div>
    <div class="rules-pics">
      {!! $img('proof-certificate.jpg', 1200, 900, 'Photo of the real diamond certificate next to the ring. Text on the certificate must be legible.', 'ডায়মন্ড রিংয়ের প্রমাণপত্র') !!}
      {!! $img('proof-gold.jpg', 1200, 900, 'The real gold chain on a jeweller scale showing the weight, hallmark visible.', 'সোনার চেইনের ওজন') !!}
    </div>
  </div>
</section>

{{-- ══ SOCIAL PROOF (dynamic, only when screenshots are uploaded in admin) ══ --}}
@if(($socialProof ?? collect())->isNotEmpty())
  @include('landing.partials.social-proof', ['items' => $socialProof])
@endif

{{-- ══ ORDER ══ --}}
<section class="section order" id="order">
  <div class="wrap">
    <h2 class="h-xl" style="max-width:20ch">আচারও খাবেন, নিশ্চিত উপহারের চমকও পাবেন!</h2>
    <p class="lead">ছুরি, লইট্টা ও রূপচাঁদার সুস্বাদু আচার—সঙ্গে নগদ ৳১০০ থেকে ৳৩ লাখ পর্যন্ত উপহার, ডায়মন্ড রিং কিংবা সোনার চেইন। কোনো প্রাইজ ড্র নয়, প্রতিটি বক্সেই নিশ্চিত উপহার।</p>

    <div class="order-banner">
      {!! $img('order-banner.jpg', 1600, 560, 'Wide banner: the three jars with all gifts (cash, ring, chain) in one line. Keep the key subject in the centre 60% — mobile crops the sides.', 'আচারের কম্বো ও সব উপহার') !!}
    </div>

    <form id="orderForm" novalidate>
      <div style="position:absolute;left:-9999px" aria-hidden="true"><input type="text" name="hp_website" tabindex="-1" autocomplete="off"></div>

      @php
          $f = function (string $name, string $label, string $type, string $ph, bool $required, bool $wide = false, string $attrs = '') {
              $mark = $required ? '<i class="req">*</i>' : '<i class="opt">(ঐচ্ছিক)</i>';
              $req  = $required ? ' required' : '';
              $control = $type === 'textarea'
                  ? '<textarea id="f-' . $name . '" name="' . $name . '" rows="3" placeholder="' . e($ph) . '"' . $req . ' ' . $attrs . '></textarea>'
                  : '<input id="f-' . $name . '" type="' . $type . '" name="' . $name . '" placeholder="' . e($ph) . '"' . $req . ' ' . $attrs . '>';
              return '<div class="fld' . ($wide ? ' wide' : '') . '"><label for="f-' . $name . '">' . $label . ' ' . $mark . '</label>' . $control . '</div>';
          };
          $main = '';
          $more = '';
          $place = function (bool $required, string $html) use (&$main, &$more) {
              if ($required) { $main .= $html; } else { $more .= $html; }
          };
          $phoneInMain = $fieldPhoneVisible && $fieldPhoneRequired;

          $place(true, $f('name', 'আপনার নাম', 'text', 'যেমন: রহিম উদ্দিন', true, ! $phoneInMain, 'autocomplete="name"'));
          if ($fieldPhoneVisible)   $place($fieldPhoneRequired,   $f('phone', 'মোবাইল নম্বর', 'tel', '01XXXXXXXXX', $fieldPhoneRequired, false, 'inputmode="tel" autocomplete="tel" pattern="[0-9+ ]{10,15}"'));
          if ($fieldAddressVisible) $place($fieldAddressRequired, $f('address', 'সম্পূর্ণ ডেলিভারি ঠিকানা', 'textarea', 'বাসা/গ্রাম, এলাকা, উপজেলা', $fieldAddressRequired, true));
          if ($fieldCityVisible)    $place($fieldCityRequired,    $f('city', 'জেলা', 'text', 'যেমন: ঢাকা', $fieldCityRequired, false, 'autocomplete="address-level2"'));
          if ($fieldPostalVisible)  $place($fieldPostalRequired,  $f('thana', 'থানা', 'text', 'যেমন: ধানমন্ডি', $fieldPostalRequired));
          if ($fieldEmailVisible)   $place($fieldEmailRequired,   $f('email', 'ইমেইল', 'email', 'you@example.com', $fieldEmailRequired, true, 'autocomplete="email"'));
          if ($fieldNotesVisible)   $more .= $f('notes', 'বিশেষ নির্দেশনা', 'textarea', 'ডেলিভারি নিয়ে কিছু জানানোর থাকলে লিখুন', false, true);
      @endphp

      <div class="order-panel">
        <div class="form-col">
          <h3>আপনার অর্ডারের তথ্য দিন</h3>
          <div class="fields">{!! $main !!}</div>
          @if($fieldPhoneVisible)<p class="note">অর্ডার নিশ্চিত করতে আমরা ফোন করব। সঠিক নম্বর দিন।</p>@endif

          @if($fieldZoneVisible && $zones->isNotEmpty())
          <div class="zone-box">
            <label>ডেলিভারি এলাকা @if($fieldZoneRequired)<i class="req">*</i>@else<i class="opt">(ঐচ্ছিক)</i>@endif</label>
            <div class="zones">
              @foreach($zones as $i => $zone)
                <label class="zone">
                  <input type="radio" name="shipping_zone_id" value="{{ $zone->id }}" data-base="{{ $zone->base_charge }}" data-perkg="{{ $zone->per_kg_charge }}" data-freeabove="{{ $zone->free_above ?? '' }}" {{ $i === 0 ? 'checked' : '' }}>
                  <span class="zone-b"><b>{{ $zone->name }}</b><small>{{ $productFreeShipping ? 'ফ্রি ডেলিভারি' : $money($zone->base_charge + $zone->per_kg_charge) }}</small></span>
                </label>
              @endforeach
            </div>
          </div>
          @endif

          @if($more !== '')
          <details class="more"><summary>আরও তথ্য দিতে চান? (ঐচ্ছিক)</summary><div class="fields">{!! $more !!}</div></details>
          @endif
        </div>

        <div class="sum-col"><div class="sum-in">
          <h3>অর্ডার সামারি</h3>
          <div class="fld">
            <label for="qty">কম্বোর পরিমাণ</label>
            <select name="quantity" id="qty">
              @for($q = 1; $q <= 5; $q++)
                <option value="{{ $q }}">{{ $bn($q) }} কম্বো — {{ $money($price * $q) }}</option>
              @endfor
            </select>
          </div>
          <p class="sum-gift">আপনি পাচ্ছেন <b id="giftCount">১</b>টি নিশ্চিত উপহার</p>
          <details class="coupon" id="couponBox">
            <summary><span>কুপন কোড যদি থাকে <i class="opt">(ঐচ্ছিক)</i></span></summary>
            <div class="coupon-body">
              <div class="coupon-row">
                <input type="text" id="couponCode" name="coupon_code" maxlength="50" autocomplete="off" placeholder="কুপন কোড লিখুন" aria-label="কুপন কোড">
                <button type="button" id="couponBtn" class="coupon-btn">প্রয়োগ</button>
              </div>
              <p id="couponMsg" class="coupon-msg" role="status"></p>
            </div>
          </details>
          <div class="sum-row"><span>পণ্যের মূল্য</span><span id="subtotalAmount">{{ $money($price) }}</span></div>
          <div class="sum-row" id="discountRow" style="display:none"><span>ছাড়</span><span id="discountAmount"></span></div>
          <div class="sum-row"><span>ডেলিভারি চার্জ</span><span id="shippingAmount">{{ $productFreeShipping ? 'ফ্রি' : '—' }}</span></div>
          <div class="sum-row grand"><span>সর্বমোট</span><span id="totalAmount">{{ $money($price) }}</span></div>

          <div id="errorMsg" class="err" style="display:none" role="alert"></div>
          <button type="submit" id="submitBtn" class="btn btn-block">অর্ডার কনফার্ম করুন</button>
          <p class="cod">ক্যাশ অন ডেলিভারি। অর্ডার ফোনে নিশ্চিত করা হবে।</p>
        </div></div>
      </div>
    </form>

    <p class="order-end">আপনার বক্সে কী উপহার থাকছে, এবার সেটি আপনিই দেখুন!</p>
  </div>
</section>

{{-- ══ FAQ ══ --}}
<section class="section faq">
  <div class="wrap faq-grid">
    <div><h2 class="h-xl">সাধারণ জিজ্ঞাসা</h2></div>
    <div class="faq-list">
      @foreach($faqs as $i => [$q, $a])
        <details @if($i === 0) open @endif><summary>{{ $q }}</summary><p>{{ $a }}</p></details>
      @endforeach
      <div class="cta-row">
        <button type="button" class="btn" data-order>অর্ডার করুন</button>
      </div>
    </div>
  </div>
</section>

<footer class="foot">
  <b>{{ $storeName }}</b>
  <div>© {{ date('Y') }} {{ $storeName }} — সকল স্বত্ব সংরক্ষিত</div>
</footer>

{{-- Mobile sticky order bar --}}
<div class="sticky" id="stickyBar">
  <div class="sticky-in">
    <div class="sticky-p">{{ $money($price) }}<small>Special Achar Combo</small></div>
    <button type="button" class="btn" data-order>উপহারসহ অর্ডার করুন</button>
  </div>
</div>

@if($whatsappDigits)
<a href="https://wa.me/{{ $whatsappDigits }}" target="_blank" rel="noopener" class="wa-float" aria-label="WhatsApp: {{ $whatsappDisplay }}">
  <svg aria-hidden="true"><use href="#wa-icon"/></svg>
</a>
@endif

<script>
const unitPrice = {{ $price }};
const productFreeShipping = @json($productFreeShipping);
const $  = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
const bn = n => Math.round(n).toLocaleString('bn-BD');
const money = n => '৳' + bn(n);
const newEventId = () => (self.crypto && crypto.randomUUID) ? crypto.randomUUID() : (Date.now() + '-' + Math.random());
const tt = (...a) => { if (typeof ttqTrack === 'function') ttqTrack(...a); };
const csrf = '{{ csrf_token() }}';
const postJson = (url, body) => fetch(url, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
    body: JSON.stringify(body)
});

// ── Campaign video: load the iframe only on click ──
const videoBox = $('#video');
const videoBtn = videoBox && $('.video-play', videoBox);
if (videoBtn) {
    videoBtn.addEventListener('click', () => {
        const f = document.createElement('iframe');
        f.src = 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent(videoBox.dataset.id) + '?autoplay=1&rel=0';
        f.title = 'Ocean Caravan Special Achar Combo ক্যাম্পেইন ভিডিও';
        f.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
        f.allowFullscreen = true;
        videoBox.replaceChildren(f);
    });
}

// ── Sticky bar: hidden while the order section is on screen ──
const stickyBar = $('#stickyBar');
const orderSection = $('#order');
function checkSticky() {
    const r = orderSection.getBoundingClientRect();
    const nearForm = r.top < window.innerHeight * 0.7 && r.bottom > 0;
    stickyBar.classList.toggle('on', window.scrollY > 300 && !nearForm);
}
window.addEventListener('scroll', checkSticky, { passive: true });
checkSticky();

// ── AddToCart: browser pixel + CAPI mirror, one shared event id ──
let addToCartFired = false;
function fireAddToCart() {
    if (addToCartFired) return;
    addToCartFired = true;
    const eventId = newEventId();
    const data = { content_ids: ['{{ $product->id }}'], content_type: 'product', value: unitPrice, currency: 'BDT' };
    if (typeof fbq !== 'undefined') fbq('track', 'AddToCart', data, { eventID: eventId });
    tt('AddToCart', data, eventId);
    postJson('{{ route('achar.add-to-cart') }}', { event_id: eventId }).catch(() => {});
}

function scrollToOrder() {
    orderSection.scrollIntoView({ behavior: 'smooth' });
    setTimeout(() => $('input[name=name]')?.focus({ preventScroll: true }), 500);
    fireAddToCart();
}
$$('[data-order]').forEach(el => el.addEventListener('click', scrollToOrder));

// ── InitiateCheckout: first keystroke in the form ──
let initiateCheckoutFired = false;
function fireInitiateCheckout() {
    if (initiateCheckoutFired) return;
    initiateCheckoutFired = true;
    const eventId = newEventId();
    const data = { content_ids: ['{{ $product->id }}'], content_type: 'product', value: unitPrice, currency: 'BDT' };
    if (typeof fbq !== 'undefined') fbq('track', 'InitiateCheckout', data, { eventID: eventId });
    tt('InitiateCheckout', data, eventId);
    postJson('{{ route('achar.initiate-checkout') }}', { event_id: eventId }).catch(() => {});
}
$('#orderForm').addEventListener('input', fireInitiateCheckout, { once: true });

// ── WhatsApp contact event ──
$$('.wa, .wa-float').forEach(el => el.addEventListener('click', () => {
    tt('Contact', { content_name: 'WhatsApp — Ocean Caravan Achar Combo' });
    if (typeof fbq !== 'undefined') fbq('track', 'Contact', { content_name: 'WhatsApp — Ocean Caravan Achar Combo' });
}));

// ── Price / shipping ──
const qtyEl = $('#qty');
let appliedCoupon = '';
let couponDiscount = 0;
const moneyExact = n => '৳' + n.toLocaleString('bn-BD', { maximumFractionDigits: 2 });
function selectedZone() {
    const c = $('input[name=shipping_zone_id]:checked');
    if (!c) return { base: 0, perkg: 0, freeAbove: null };
    return {
        base: parseFloat(c.dataset.base) || 0,
        perkg: parseFloat(c.dataset.perkg) || 0,
        freeAbove: c.dataset.freeabove !== '' ? parseFloat(c.dataset.freeabove) : null,
    };
}
function recalc() {
    const qty = parseInt(qtyEl.value, 10) || 1;
    const subtotal = unitPrice * qty;
    const z = selectedZone();
    let shipping = 0;
    if (!productFreeShipping) {
        shipping = z.base + z.perkg; // weight fixed at 1kg, same as the controller
        if (z.freeAbove !== null && subtotal >= z.freeAbove) shipping = 0;
    }
    $('#giftCount').textContent = bn(qty);
    $('#subtotalAmount').textContent = money(subtotal);
    $('#shippingAmount').textContent = shipping === 0 ? 'ফ্রি' : money(shipping);
    $('#discountRow').style.display = couponDiscount > 0 ? 'flex' : 'none';
    $('#discountAmount').textContent = '−' + moneyExact(couponDiscount);
    $('#totalAmount').textContent = moneyExact(Math.max(0, subtotal - couponDiscount + shipping));
}
qtyEl.addEventListener('change', recalc);
$$('input[name=shipping_zone_id]').forEach(i => i.addEventListener('change', recalc));
recalc();

// ── Coupon ──
const couponInput = $('#couponCode');
const couponBtn = $('#couponBtn');
const couponMsg = $('#couponMsg');
let couponRequest = 0;

function setCouponState(code, discount, message) {
    appliedCoupon = code;
    couponDiscount = discount;
    couponMsg.textContent = message;
    couponMsg.classList.toggle('ok', code !== '');
    // Open the dropdown on errors so the message is never hidden
    if (message && !code) $('#couponBox').open = true;
    recalc();
}

function clearCoupon() {
    couponRequest++; // ignore any reply still on its way
    couponBtn.disabled = false;
    setCouponState('', 0, '');
}

async function applyCoupon() {
    clearCoupon();
    const code = couponInput.value.trim();
    if (!code) return true;

    const requestId = couponRequest;
    couponBtn.disabled = true;

    try {
        const res = await postJson('{{ route('achar.coupon') }}', {
            coupon_code: code,
            quantity: parseInt(qtyEl.value, 10) || 1,
        });
        const data = await res.json();
        if (requestId !== couponRequest) return false;

        if (!res.ok || !data.ok) {
            setCouponState('', 0, data.message || 'কুপনটি প্রয়োগ করা যায়নি।');
            return false;
        }

        couponInput.value = data.code;
        setCouponState(data.code, data.discount, '✓ কুপন প্রয়োগ হয়েছে');
        return true;
    } catch (e) {
        if (requestId === couponRequest) setCouponState('', 0, 'কুপনটি যাচাই করা যায়নি, আবার চেষ্টা করুন।');
        return false;
    } finally {
        if (requestId === couponRequest) couponBtn.disabled = false;
    }
}

couponBtn.addEventListener('click', applyCoupon);
couponInput.addEventListener('input', clearCoupon);
couponInput.addEventListener('keydown', e => {
    if (e.key === 'Enter') { e.preventDefault(); applyCoupon(); }
});
qtyEl.addEventListener('change', applyCoupon);

// ── Incomplete-order autosave (debounced; needs name + phone) ──
let autosaveTimer = null;
function sendAutosave() {
    const form = $('#orderForm');
    const name = form.querySelector('[name=name]')?.value?.trim();
    const phone = form.querySelector('[name=phone]')?.value?.trim();
    if (!name || !phone) return;
    postJson('{{ route('achar.autosave') }}', Object.fromEntries(new FormData(form))).catch(() => {});
}
$('#orderForm').addEventListener('input', () => { clearTimeout(autosaveTimer); autosaveTimer = setTimeout(sendAutosave, 1500); });

// ── Submit ──
let currentEventId = null;
const submitBtn = $('#submitBtn');
const errorMsg = $('#errorMsg');

async function submitOrder(customerChoice) {
    submitBtn.disabled = true;
    submitBtn.textContent = 'অপেক্ষা করুন...';
    errorMsg.replaceChildren();
    errorMsg.style.display = 'none';

    // A code typed but not applied is checked first, so the customer is never charged unexpectedly.
    if (couponInput.value.trim() && !appliedCoupon && !(await applyCoupon())) {
        errorMsg.textContent = 'কুপন কোডটি ঠিক করুন অথবা মুছে দিয়ে অর্ডার করুন।';
        errorMsg.style.display = 'block';
        resetSubmit();
        return;
    }

    if (!currentEventId) currentEventId = newEventId();

    const payload = Object.fromEntries(new FormData($('#orderForm')));
    payload.event_id = currentEventId;
    if (customerChoice) payload.customer_choice = customerChoice;

    try {
        const res = await postJson('{{ route('achar.order') }}', payload);

        if (res.status === 409) {
            const data = await res.json();
            showConflict(data.masked_email);
            return;
        }
        if (!res.ok) {
            const err = await res.json();
            if (err.coupon_error) setCouponState('', 0, err.message);
            throw new Error(err.message || 'Something went wrong');
        }
        const data = await res.json();
        // Purchase is NOT fired here; the server sends it (CAPI) when an admin confirms the order.
        window.location = data.redirect;
    } catch (err) {
        errorMsg.textContent = err.message || 'অর্ডার সম্পন্ন করা যায়নি, আবার চেষ্টা করুন।';
        errorMsg.style.display = 'block';
        resetSubmit();
    }
}

function resetSubmit() {
    submitBtn.disabled = false;
    submitBtn.textContent = 'অর্ডার কনফার্ম করুন';
}

function showConflict(maskedEmail) {
    resetSubmit();
    const box = document.createElement('div');
    box.className = 'conflict';
    const p = document.createElement('p');
    p.append('আপনার নম্বরের সাথে ');
    const strong = document.createElement('strong');
    strong.textContent = maskedEmail;
    p.append(strong, ' ইমেইলের একটি অ্যাকাউন্ট যুক্ত আছে। কীভাবে এগিয়ে যেতে চান?');
    const row = document.createElement('div');
    [['email', 'ঐ অ্যাকাউন্ট দিয়ে চালিয়ে যান', ''], ['new', 'নতুন অ্যাকাউন্ট তৈরি করুন', 'alt']].forEach(([choice, label, cls]) => {
        const b = document.createElement('button');
        b.type = 'button';
        b.className = cls;
        b.textContent = label;
        b.addEventListener('click', () => submitOrder(choice));
        row.append(b);
    });
    box.append(p, row);
    errorMsg.replaceChildren(box);
    errorMsg.style.display = 'block';
}

$('#orderForm').addEventListener('submit', e => { e.preventDefault(); submitOrder(null); });
</script>

{{-- Visitor activity tracking (same component the main shop layout uses) --}}
<x-visitor-tracker />
@include('landing.partials.repeat-order-popup')
</body>
</html>
