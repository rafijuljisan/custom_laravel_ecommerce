{{-- resources/views/landing/ocean-buy-win.blade.php --}}
@php
    /*
    |--------------------------------------------------------------------------
    | CAMPAIGN CONTENT — edit everything campaign-related right here.
    |--------------------------------------------------------------------------
    | The page reads prizes, rules, dates and contact details from this array,
    | so you never have to hunt through the markup.
    */
    $campaign = [
        'name'     => 'Ocean Buy & Win',
        // Real end date (Asia/Dhaka). null = no countdown is shown at all.
        // Example: '2027-01-31 23:59:59'
        'ends_at'  => null,
        // Free-text campaign period shown under the prizes. null = hidden.
        // Example: '১ ডিসেম্বর ২০২৬ – ৩১ জানুয়ারি ২০২৭'
        'period'   => null,

        'prizes' => [
            ['icon' => 'bike',  'tag' => 'গ্র্যান্ড পুরস্কার', 'title' => 'Suzuki Gixxer FI ABS', 'detail' => '১টি মোটরসাইকেল'],
            ['icon' => 'phone', 'tag' => 'গ্র্যান্ড পুরস্কার', 'title' => 'iPhone 18 Pro Max',     'detail' => '১টি স্মার্টফোন'],
            ['icon' => 'plane', 'tag' => 'প্রতি সপ্তাহে',       'title' => 'কক্সবাজার ভ্রমণের এয়ার টিকিট', 'detail' => 'ঢাকা–কক্সবাজার–ঢাকা রিটার্ন · এক জোড়া (২ জন)'],
        ],

        'rules' => [
            'অংশগ্রহণের যোগ্যতা: Ocean Body Mist কম্বো প্যাকের একটি সফল অর্ডার (ডেলিভারি সম্পন্ন ও মূল্য পরিশোধিত)। প্রতিটি সফল অর্ডার একটি এন্ট্রি হিসেবে গণ্য হবে।',
            'অংশগ্রহণের জন্য পণ্যের নির্ধারিত বিক্রয়মূল্যের বাইরে কোনো ফি বা অতিরিক্ত চার্জ নেই।',
            'বাতিল, ফেরত দেওয়া বা ভুল/ভুয়া তথ্যে করা অর্ডার ক্যাম্পেইনের আওতায় আসবে না।',
            'অংশগ্রহণকারীর বয়স কমপক্ষে ১৮ বছর হতে হবে এবং বাংলাদেশের ঠিকানায় পণ্য ডেলিভারি নিতে হবে।',
            'সাপ্তাহিক এয়ার টিকিট: প্রতি সপ্তাহের যোগ্য অর্ডারগুলো থেকে একজন বিজয়ী নির্বাচিত হবেন।',
            'বিজয়ী নির্বাচনের ফলাফল Likey Shop-এর অফিসিয়াল ফেসবুক পেজে প্রকাশ করা হবে এবং বিজয়ীর সঙ্গে অর্ডারের মোবাইল নম্বরে যোগাযোগ করা হবে।',
            'যোগাযোগের ৭ দিনের মধ্যে সাড়া না পেলে অন্য একজন বিজয়ী নির্বাচন করা হতে পারে।',
            'পুরস্কার নগদ অর্থে রূপান্তরযোগ্য নয়।',
            'ক্যাম্পেইনের নিয়মে কোনো পরিবর্তন হলে তা ফেসবুক পেজে জানানো হবে।',
            'এই ক্যাম্পেইন Meta, Facebook বা Instagram দ্বারা স্পনসর্ড, অনুমোদিত বা পরিচালিত নয় এবং এগুলোর সঙ্গে সংশ্লিষ্ট নয়।',
            'প্রদর্শিত পুরস্কারের ব্র্যান্ড ও মডেলের নাম সংশ্লিষ্ট প্রতিষ্ঠানের নিজস্ব ট্রেডমার্ক; ওই প্রতিষ্ঠানগুলো এই ক্যাম্পেইনের স্পনসর বা অংশীদার নয়।',
        ],
    ];

    // Public business details (same as the shop footer) — shown for trust.
    $contact = [
        'phone'    => '+8809696490475',
        'address'  => '11 B/B, 2nd Colony, Majar Road, Mirpur-1, Dhaka-1216',
        'facebook' => 'https://facebook.com/likeyshopbd',
    ];

    // Real countdown only if an end date is configured AND still in the future.
    $campaignEndsAt = null;
    if (! empty($campaign['ends_at'])) {
        try {
            $parsedEnd = \Carbon\Carbon::parse($campaign['ends_at'], 'Asia/Dhaka');
            if ($parsedEnd->isFuture()) {
                $campaignEndsAt = $parsedEnd;
            }
        } catch (\Throwable $e) {
            $campaignEndsAt = null;
        }
    }

    // Social share image = first gallery image (absolute URL required by crawlers)
    $ogImage = $images[0] ?? ($product->getFirstMediaUrl('images') ?: null);
    if ($ogImage && ! \Illuminate\Support\Str::startsWith($ogImage, ['http://', 'https://'])) {
        $ogImage = url($ogImage);
    }

    $storeFaviconPath = \App\Models\Setting::get('store_favicon');
    $storeFavicon     = $storeFaviconPath ? \Illuminate\Support\Facades\Storage::disk('public')->url($storeFaviconPath) : null;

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

    // ── Dynamic checkout field flags (from OceanCampaignLandingController) ──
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

    $prizeTitles = collect($campaign['prizes'])->pluck('title')->all();
@endphp
<!DOCTYPE html>
<html lang="bn">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Ocean Body Mist কম্বো — Buy &amp; Win ক্যাম্পেইন | {{ $storeName }}</title>
<meta name="description" content="Ocean Body Mist — পটাশিয়াম অ্যালাম মিনারেল বেসে তৈরি বডি মিস্ট কম্বো। Buy &amp; Win ক্যাম্পেইনে অংশ নিন। সারা বাংলাদেশে ক্যাশ অন ডেলিভারি।">
<meta property="og:title" content="Ocean Body Mist — Buy &amp; Win ক্যাম্পেইন">
<meta property="og:description" content="Blue Breeze ও Pink Blossom কম্বো মাত্র ৳{{ number_format($price, 0) }} — ক্যাম্পেইনে পুরস্কারের সুযোগ। ক্যাশ অন ডেলিভারি।">
<meta property="og:type" content="product">
<meta property="og:url" content="{{ url()->current() }}">
<meta property="og:site_name" content="{{ $storeName }}">
@if($ogImage)
<meta property="og:image" content="{{ $ogImage }}">
<meta property="og:image:secure_url" content="{{ $ogImage }}">
<meta property="og:image:alt" content="{{ $product->name }}">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="Ocean Body Mist — Buy &amp; Win ক্যাম্পেইন">
<meta name="twitter:image" content="{{ $ogImage }}">
@endif
<meta name="robots" content="index, follow">
<link rel="icon" href="{{ $storeFavicon ?: '/favicon.ico' }}">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Marcellus&family=Noto+Sans+Bengali:wght@400;500;600;700;800&display=swap" rel="stylesheet">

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
/*
  Design tokens — taken from the Ocean Body Mist box and bottle labels:
  navy wordmark, ocean-blue leaf (Blue Breeze), blossom-pink leaf (Pink Blossom),
  and the thin gold line work that runs through the artwork.
*/
:root {
  --navy: #262878; --navy-deep: #17184f;
  --blue: #2d6cdf; --blue-tint: #e8f1ff;
  --pink: #c81e68; --pink-deep: #a3134f; --pink-tint: #fdeaf2;
  --gold: #b8893f; --gold-soft: #e6cf9c;
  --ink: #1c1d44; --muted: #5b5e86; --line: #e2e5f3; --bg-alt: #f6f8fe;

  /* Names the shared social-proof partial relies on */
  --p-50: #eef1ff; --p-100: #dfe4fb; --p-500: #4b52c9; --p-600: #383b9e; --p-700: #262878; --p-800: #17184f;
  --cta: var(--pink); --cta-dark: var(--pink-deep); --cta-light: #fff0f6; --cta-line: #f8cfe0;

  --radius: 12px; --radius-lg: 20px;
  --font: 'Noto Sans Bengali', sans-serif;
  --display: 'Marcellus', 'Noto Sans Bengali', serif;
  --ease: cubic-bezier(0.16, 1, 0.3, 1);
  --shadow-sm: 0 2px 8px rgba(23,24,79,.07);
  --shadow-md: 0 14px 34px rgba(23,24,79,.12);
}
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
html { scroll-behavior: smooth; }
body { background: #fff; color: var(--ink); font-family: var(--font); line-height: 1.7; overflow-x: hidden; -webkit-font-smoothing: antialiased; padding-bottom: 84px; }
img { max-width: 100%; display: block; }
a { color: inherit; text-decoration: none; }
button, input, select, textarea { font-family: inherit; }
:focus-visible { outline: 3px solid var(--blue); outline-offset: 2px; }
.container { max-width: 1080px; margin: 0 auto; padding: 0 16px; }

/* Kept so any shared partial that still uses .reveal can never stay hidden */
.reveal, .reveal.visible { opacity: 1; transform: none; }

/* Inline line icons (stroke follows currentColor) */
.ic { fill: none; stroke: currentColor; stroke-width: 1.6; stroke-linecap: round; stroke-linejoin: round; }

/* ── Announcement scroller (component ships Tailwind classes; this page has none) ── */
.lp-scroller .sc-marquee { background: var(--navy-deep); color: #fff; font-weight: 600; padding: .6rem 0; overflow: hidden; }

/* ── Nav ── */
.nav-wrapper { position: sticky; top: 0; z-index: 200; background: rgba(255,255,255,.95); backdrop-filter: blur(10px); border-bottom: 1px solid var(--line); }
.nav-wrapper.scrolled { box-shadow: var(--shadow-sm); }
.nav { max-width: 1080px; margin: 0 auto; padding: 10px 16px; display: flex; align-items: center; justify-content: space-between; gap: .75rem; }
.nav-logo img { height: 32px; max-width: 140px; width: auto; object-fit: contain; }
.nav-logo-text { font-weight: 800; font-size: 1.05rem; color: var(--navy); }
.nav-actions { display: flex; align-items: center; gap: .5rem; }
.wa-btn { display: inline-flex; align-items: center; gap: .45rem; font-size: .8rem; font-weight: 700; color: #047857; background: #ecfdf5; border: 1px solid #a7f3d0; padding: .45rem .85rem .45rem .5rem; border-radius: 30px; white-space: nowrap; line-height: 1; }
.wa-btn .wa-ico { width: 22px; height: 22px; flex-shrink: 0; fill: #25d366; }
.wa-btn span { font-variant-numeric: tabular-nums; }
.nav-order { font-size: .82rem; font-weight: 800; color: #fff; background: var(--cta); padding: .55rem 1rem; border-radius: var(--radius); border: none; cursor: pointer; white-space: nowrap; }
@media (max-width: 520px) {
  .nav { gap: .4rem; padding: 10px; }
  .nav-actions { gap: .35rem; }
  .wa-btn { font-size: .72rem; padding: .4rem .6rem .4rem .4rem; gap: .3rem; }
  .wa-btn .wa-ico { width: 20px; height: 20px; }
  .nav-order { font-size: .76rem; padding: .5rem .7rem; }
  .nav-logo img { height: 28px; max-width: 90px; }
}

/* ── Hero: blue leaf on the left, pink leaf on the right, white centre — like the box ── */
.hero { position: relative; overflow: hidden; padding: 28px 0 44px; background: linear-gradient(90deg, var(--blue-tint) 0%, #fff 30%, #fff 70%, var(--pink-tint) 100%); }
.leaf { position: absolute; top: 0; width: clamp(40px, 11vw, 150px); height: auto; pointer-events: none; z-index: 0; }
.leaf-l { left: 0; }
.leaf-r { right: 0; transform: scaleX(-1); }
.hero-inner { position: relative; z-index: 1; max-width: 680px; margin: 0 auto; padding: 0 28px; display: flex; flex-direction: column; align-items: center; text-align: center; gap: 14px; }

.campaign-pill { display: inline-flex; align-items: center; gap: .5rem; font-size: .78rem; font-weight: 700; color: var(--navy); background: #fff; border: 1px solid var(--gold); padding: .3rem .95rem; border-radius: 30px; }
.campaign-pill::before { content: ""; width: 6px; height: 6px; border-radius: 50%; background: var(--gold); }
.brand-h1 { font-family: var(--display); font-weight: 400; font-size: clamp(2.1rem, 8.5vw, 3.5rem); line-height: 1.1; letter-spacing: .12em; color: var(--navy); }
.brand-desc { font-size: .95rem; font-weight: 700; color: var(--navy); margin-top: -4px; }
.brand-tag { display: flex; align-items: center; gap: .9rem; font-family: var(--display); font-size: .98rem; letter-spacing: .18em; color: var(--navy); }
.brand-tag::before, .brand-tag::after { content: ""; width: clamp(24px, 8vw, 60px); height: 1px; background: var(--gold); }
.hero-sub { font-size: .92rem; color: var(--muted); font-weight: 500; max-width: 520px; }

.gallery-carousel { position: relative; width: 100%; max-width: 440px; margin: 4px auto 0; }
.gallery-track { display: flex; overflow-x: auto; scroll-snap-type: x mandatory; border-radius: var(--radius-lg); border: 1px solid var(--gold-soft); background: #fff; box-shadow: var(--shadow-md); scrollbar-width: none; -ms-overflow-style: none; }
.gallery-track::-webkit-scrollbar { display: none; }
.gallery-slide { flex: 0 0 100%; scroll-snap-align: start; aspect-ratio: 1/1; background: var(--bg-alt); }
.gallery-slide img { width: 100%; height: 100%; object-fit: cover; }
.badge-discount { position: absolute; top: 12px; left: 12px; background: var(--cta); color: #fff; font-size: .76rem; font-weight: 800; padding: .35rem .8rem; border-radius: 30px; z-index: 3; }
.gallery-nav { position: absolute; top: 50%; transform: translateY(-50%); width: 34px; height: 34px; border-radius: 50%; border: none; cursor: pointer; background: rgba(255,255,255,.92); color: var(--navy); font-size: 1.3rem; font-weight: 800; display: flex; align-items: center; justify-content: center; box-shadow: var(--shadow-sm); z-index: 3; }
.gallery-nav.prev { left: 8px; } .gallery-nav.next { right: 8px; }
.gallery-dots { display: flex; justify-content: center; gap: 6px; margin-top: 12px; }
.gallery-dot { width: 7px; height: 7px; border-radius: 50%; background: var(--line); cursor: pointer; transition: all .2s; border: none; padding: 0; }
.gallery-dot.active { background: var(--navy); width: 20px; border-radius: 4px; }

.label-icons { list-style: none; display: flex; justify-content: center; gap: clamp(14px, 5vw, 40px); flex-wrap: wrap; }
.label-icons li { display: flex; flex-direction: column; align-items: center; gap: .35rem; font-size: .74rem; font-weight: 600; color: var(--navy); max-width: 96px; line-height: 1.35; text-align: center; }
.label-icons .ring { width: 46px; height: 46px; border-radius: 50%; border: 1px solid var(--gold); display: flex; align-items: center; justify-content: center; background: #fff; }
.label-icons .ic { width: 22px; height: 22px; }
.label-note { font-size: .7rem; color: var(--muted); margin-top: -6px; }

.price-card { width: 100%; background: #fff; border: 1px solid var(--gold-soft); border-radius: var(--radius-lg); padding: 18px 16px; box-shadow: var(--shadow-sm); }
.price-row { display: flex; align-items: center; justify-content: center; gap: 12px; flex-wrap: wrap; }
.price-now { font-size: 2.3rem; font-weight: 900; color: var(--navy); line-height: 1; }
.price-old { font-size: 1.05rem; color: #8b8eaf; text-decoration: line-through; font-weight: 600; }
.price-save { font-size: .74rem; font-weight: 800; color: var(--pink-deep); background: var(--pink-tint); border: 1px solid var(--cta-line); padding: .25rem .7rem; border-radius: 30px; }
.combo-contents { display: flex; justify-content: center; align-items: center; flex-wrap: wrap; gap: .45rem; margin-top: 12px; font-size: .82rem; font-weight: 700; color: var(--muted); }
.scent-chip { font-size: .74rem; font-weight: 800; color: #fff; padding: .22rem .75rem; border-radius: 6px; }
.scent-chip.blue { background: var(--blue); }
.scent-chip.pink { background: var(--pink); }
.countdown { margin-top: 14px; padding-top: 14px; border-top: 1px dashed var(--line); display: flex; align-items: center; justify-content: center; gap: 10px; flex-wrap: wrap; }
.countdown-label { font-size: .78rem; font-weight: 800; color: var(--navy); }
.countdown-timer { display: flex; align-items: center; gap: 5px; }
.countdown-unit { background: var(--bg-alt); border: 1px solid var(--line); border-radius: 8px; padding: 4px 8px; min-width: 46px; display: flex; flex-direction: column; align-items: center; }
.countdown-unit span { color: var(--navy); font-weight: 800; font-size: 1rem; line-height: 1.2; font-variant-numeric: tabular-nums; }
.countdown-unit small { color: var(--muted); font-size: .6rem; font-weight: 600; }
.countdown-sep { color: var(--gold); font-weight: 800; }

.cta-btn { display: flex; flex-direction: column; align-items: center; justify-content: center; width: 100%; background: var(--cta); color: #fff; font-weight: 800; padding: .9rem 1.4rem; border-radius: var(--radius-lg); font-size: 1.02rem; border: none; cursor: pointer; box-shadow: 0 8px 20px rgba(200,30,104,.28); transition: background .2s, transform .2s; }
.cta-btn small { font-size: .72rem; font-weight: 500; opacity: .95; margin-top: 1px; }
.cta-btn:hover { background: var(--cta-dark); }
.cta-btn:active { transform: scale(.98); }
.cta-wrap { max-width: 420px; margin: 0 auto; width: 100%; }

/* ── Section commons (names shared with the social-proof partial) ── */
.section { padding: clamp(36px, 6vw, 64px) 0; }
.section-alt { background: var(--bg-alt); }
.section-head { text-align: center; max-width: 640px; margin: 0 auto 28px; }
.section-label { display: inline-block; font-size: .78rem; font-weight: 700; color: var(--navy); background: var(--p-50); border: 1px solid var(--p-100); padding: .25rem .8rem; border-radius: 30px; margin-bottom: 10px; }
.section-title { font-size: clamp(1.35rem, 3.6vw, 2rem); font-weight: 900; line-height: 1.35; color: var(--navy); }
.section-sub { font-size: .92rem; color: var(--muted); margin-top: 6px; }
.gold-rule { width: 64px; height: 1px; background: var(--gold); margin: 12px auto 0; }

/* ── Prizes (the one bold moment on the page) ── */
.prizes { background: var(--navy-deep); color: #fff; padding: clamp(44px, 7vw, 76px) 0; }
.prizes .section-title { color: #fff; }
.prizes .section-sub { color: #c9ccf0; }
.prize-grid { display: grid; grid-template-columns: 1fr; gap: 14px; max-width: 960px; margin: 0 auto; }
.prize-card { border: 1px solid rgba(230,207,156,.5); border-radius: var(--radius-lg); padding: 24px 20px; text-align: center; background: rgba(255,255,255,.04); }
.prize-ic { width: 46px; height: 46px; color: var(--gold-soft); margin: 0 auto 10px; display: block; }
.prize-tag { font-size: .8rem; font-weight: 700; color: var(--gold-soft); }
.prize-title { font-size: 1.25rem; font-weight: 800; color: #fff; line-height: 1.4; margin-top: 2px; }
.prize-detail { font-size: .86rem; color: #c9ccf0; margin-top: 4px; }
.prize-period { text-align: center; font-size: .86rem; font-weight: 700; color: var(--gold-soft); margin: 18px 0 0; }
.prizes .cta-wrap { margin-top: 26px; }
@media (min-width: 760px) { .prize-grid { grid-template-columns: repeat(3, 1fr); } }

/* ── How the campaign works (a true sequence → numbered) ── */
.flow { display: grid; grid-template-columns: 1fr; gap: 12px; max-width: 960px; margin: 0 auto; list-style: none; }
.flow-step { display: flex; gap: 14px; align-items: flex-start; padding: 16px 18px; border: 1px solid var(--line); border-radius: var(--radius-lg); background: #fff; }
.flow-no { flex: 0 0 38px; height: 38px; border-radius: 50%; border: 1px solid var(--gold); color: var(--navy); display: flex; align-items: center; justify-content: center; font-weight: 800; }
.flow-title { font-weight: 800; color: var(--navy); font-size: .98rem; line-height: 1.45; }
.flow-desc { font-size: .84rem; color: var(--muted); margin-top: 2px; line-height: 1.6; }
@media (min-width: 760px) { .flow { grid-template-columns: repeat(3, 1fr); } }

/* ── Fact list (definition-list rows with a gold rule) ── */
.facts { display: grid; grid-template-columns: 1fr; gap: 0 44px; max-width: 920px; margin: 0 auto; }
.fact { padding: 16px 0 16px 16px; border-bottom: 1px solid var(--line); border-left: 2px solid var(--gold-soft); }
.fact dt { font-weight: 800; color: var(--navy); }
.fact dd { font-size: .88rem; color: var(--muted); margin-top: 2px; }
@media (min-width: 760px) { .facts { grid-template-columns: 1fr 1fr; } }

/* ── Two scents ── */
.scents { display: grid; grid-template-columns: 1fr; gap: 14px; max-width: 920px; margin: 0 auto; }
.scent { border-radius: var(--radius-lg); padding: 24px 20px; text-align: center; }
.scent.blue { background: linear-gradient(160deg, #e8f1ff, #fff); border: 1px solid #cfe0ff; }
.scent.pink { background: linear-gradient(160deg, #ffeef5, #fff); border: 1px solid #f8cfe0; }
.scent-tag { display: inline-block; font-size: .85rem; font-weight: 800; color: #fff; padding: .3rem 1.1rem; border-radius: 6px; margin-bottom: 10px; }
.scent.blue .scent-tag { background: var(--blue); }
.scent.pink .scent-tag { background: var(--pink); }
.scent p { font-size: .9rem; color: var(--ink); }
@media (min-width: 760px) { .scents { grid-template-columns: 1fr 1fr; } }

/* ── Usage ── */
.use-places { display: flex; justify-content: center; flex-wrap: wrap; gap: .5rem; margin-bottom: 20px; }
.use-place { font-size: .84rem; font-weight: 700; color: var(--navy); background: #fff; border: 1px solid var(--gold-soft); padding: .35rem 1rem; border-radius: 30px; }
.use-steps { max-width: 640px; margin: 0 auto; list-style: none; counter-reset: u; display: flex; flex-direction: column; gap: 10px; }
.use-steps li { counter-increment: u; display: flex; gap: 12px; align-items: flex-start; font-size: .9rem; color: var(--ink); }
.use-steps li::before { content: counter(u, bengali); flex: 0 0 30px; height: 30px; border-radius: 50%; background: var(--p-50); border: 1px solid var(--p-100); color: var(--navy); font-weight: 800; display: flex; align-items: center; justify-content: center; font-size: .85rem; }
.caution { max-width: 640px; margin: 22px auto 0; border: 1px solid var(--cta-line); background: var(--cta-light); border-radius: var(--radius-lg); padding: 16px 18px; }
.caution h3 { font-size: .92rem; font-weight: 800; color: var(--pink-deep); margin-bottom: 6px; }
.caution ul { list-style: none; display: flex; flex-direction: column; gap: 4px; font-size: .84rem; color: var(--ink); }
.caution li { padding-left: 14px; position: relative; }
.caution li::before { content: ""; position: absolute; left: 0; top: .7em; width: 5px; height: 5px; border-radius: 50%; background: var(--pink); }

/* ── Trust / contact ── */
.contact-card { max-width: 920px; margin: 26px auto 0; border: 1px solid var(--gold-soft); border-radius: var(--radius-lg); padding: 18px 20px; background: #fff; display: grid; gap: 10px; font-size: .88rem; }
.contact-card b { color: var(--navy); }
.contact-card a { color: var(--blue); font-weight: 700; }
@media (min-width: 760px) { .contact-card { grid-template-columns: 1.4fr 1fr 1fr; } }

/* ── Rules ── */
.rules-box { max-width: 820px; margin: 0 auto; border: 1px solid var(--line); border-radius: var(--radius-lg); background: #fff; padding: 20px 22px; }
.rules-list { list-style: none; counter-reset: r; display: flex; flex-direction: column; gap: 10px; font-size: .86rem; color: var(--ink); }
.rules-list li { counter-increment: r; display: flex; gap: 10px; align-items: flex-start; line-height: 1.65; }
.rules-list li::before { content: counter(r, bengali) "."; flex: 0 0 26px; font-weight: 800; color: var(--navy); }

/* ── Order form ── */
.order-container { background: #fff; border: 2px solid var(--navy); border-radius: 24px; box-shadow: var(--shadow-md); overflow: hidden; }
.order-head { background: var(--navy-deep); color: #fff; text-align: center; padding: 22px 16px; border-bottom: 3px solid var(--gold); }
.order-head h2 { font-size: clamp(1.15rem, 3.4vw, 1.6rem); font-weight: 900; }
.order-head p { font-size: .82rem; opacity: .92; margin-top: 4px; }
.order-body { padding: 20px 16px; }
.order-grid { display: grid; grid-template-columns: 1fr; gap: 18px; }
.order-col { background: var(--bg-alt); border: 1px solid var(--line); border-radius: var(--radius-lg); padding: 18px; }
.order-col h3 { font-size: .95rem; font-weight: 800; color: var(--navy); margin: 0 0 1rem; padding-bottom: .6rem; border-bottom: 1px solid var(--line); }
form#orderForm { display: flex; flex-direction: column; }
.field-group { margin-bottom: 14px; }
label.field-label { font-size: .82rem; font-weight: 700; color: var(--ink); display: block; margin-bottom: .35rem; }
label.field-label .opt { font-weight: 400; color: #8b8eaf; }
.req { color: var(--pink); }
input, textarea, select { padding: .8rem 1rem; border: 1.5px solid var(--line); border-radius: var(--radius); font-size: .95rem; width: 100%; background: #fff; color: var(--ink); }
input:focus, textarea:focus, select:focus { outline: none; border-color: var(--blue); box-shadow: 0 0 0 3px var(--blue-tint); }
input.invalid, textarea.invalid { border-color: #dc2626; }
textarea { resize: vertical; min-height: 68px; }
.field-row { display: grid; grid-template-columns: 1fr 1fr; gap: .8rem; }
.phone-note { font-size: .76rem; color: #92400e; font-weight: 600; margin-top: .35rem; }

.zone-grid { display: grid; grid-template-columns: 1fr 1fr; gap: .5rem; margin-top: .35rem; }
.zone-pill { border: 1.5px solid var(--line); border-radius: var(--radius); padding: .65rem .75rem; cursor: pointer; font-size: .8rem; background: #fff; transition: all .2s; }
.zone-pill input { display: none; }
.zone-pill.active { border-color: var(--navy); background: var(--p-50); }
.zone-pill .zn { font-weight: 700; color: var(--ink); }
.zone-pill .zc { font-size: .72rem; color: var(--muted); margin-top: .1rem; }

.qty-box { display: flex; align-items: center; justify-content: space-between; background: #fff; border: 1.5px solid var(--line); border-radius: var(--radius); padding: .6rem .9rem; }
.qty-box span { font-weight: 700; font-size: .9rem; color: var(--ink); }
.qty-box small { display: block; font-weight: 600; font-size: .72rem; color: var(--muted); }
.qty-controls { display: flex; align-items: center; gap: .6rem; }
.qty-controls button { width: 34px; height: 34px; border-radius: 8px; border: none; background: var(--navy); color: #fff; font-size: 1.1rem; font-weight: 800; cursor: pointer; line-height: 1; }
.qty-controls input { width: 44px; text-align: center; padding: .4rem; border: none; background: transparent; font-weight: 800; margin: 0; }

.combo-note { margin-top: .6rem; text-align: center; font-size: .82rem; font-weight: 700; color: var(--navy); background: var(--p-50); border: 1px solid var(--p-100); border-radius: var(--radius); padding: .5rem; }
.total-lines { display: flex; flex-direction: column; gap: .45rem; font-size: .88rem; margin-top: 1rem; }
.total-lines .row2 { display: flex; justify-content: space-between; color: var(--muted); }
.total-lines .row2.grand { border-top: 1px dashed var(--gold-soft); margin-top: .3rem; padding-top: .65rem; font-weight: 800; color: var(--navy); font-size: 1.1rem; }
.total-lines .amount { color: var(--navy); font-weight: 800; }
.eligible-note { margin-top: .8rem; font-size: .8rem; font-weight: 700; color: var(--navy); background: #fff; border: 1px solid var(--gold-soft); border-radius: var(--radius); padding: .55rem .7rem; text-align: center; }

button[type=submit] { width: 100%; padding: 1rem; background: var(--cta); color: #fff; border: none; border-radius: var(--radius-lg); font-weight: 800; font-size: 1.02rem; cursor: pointer; margin-top: 1rem; box-shadow: 0 8px 20px rgba(200,30,104,.25); transition: background .2s; }
button[type=submit]:hover { background: var(--cta-dark); }
button[type=submit]:disabled { opacity: .6; cursor: not-allowed; }
.cod-note { text-align: center; font-size: .78rem; color: var(--muted); margin-top: .6rem; }
.terms-note { text-align: center; font-size: .74rem; color: var(--muted); margin-top: .4rem; }
.terms-note a { color: var(--blue); font-weight: 700; text-decoration: underline; }
.error { color: #dc2626; font-size: .85rem; margin-top: .5rem; }

.trust-strip { display: flex; justify-content: space-around; flex-wrap: wrap; gap: .5rem 1rem; padding: 14px; background: var(--bg-alt); border-top: 1px solid var(--line); }
.trust-strip .item { text-align: center; font-size: .78rem; font-weight: 700; color: var(--navy); }

@media (min-width: 900px) {
  .order-body { padding: 32px; }
  .order-grid { grid-template-columns: 1.1fr .9fr; }
  .zone-grid { grid-template-columns: repeat(3, 1fr); }
}

/* ── FAQ (native <details>) ── */
.faq-list { display: flex; flex-direction: column; gap: 10px; max-width: 780px; margin: 0 auto; }
.faq-item { border: 1px solid var(--line); border-radius: var(--radius); background: #fff; }
.faq-item[open] { border-color: var(--gold-soft); box-shadow: var(--shadow-sm); }
.faq-item summary { list-style: none; cursor: pointer; padding: 16px 18px; font-size: .92rem; font-weight: 700; color: var(--navy); display: flex; align-items: center; justify-content: space-between; gap: 12px; }
.faq-item summary::-webkit-details-marker { display: none; }
.faq-item summary::after { content: "+"; color: var(--pink); font-weight: 800; font-size: 1.3rem; line-height: 1; }
.faq-item[open] summary::after { content: "\2212"; }
.faq-item .faq-a { padding: 0 18px 16px; font-size: .88rem; color: var(--muted); line-height: 1.75; }
.faq-item .faq-a a { color: var(--blue); font-weight: 700; text-decoration: underline; }

/* ── Footer ── */
.foot .charity-note { max-width: 820px; margin: 0 auto 24px; text-align: center; font-size: .92rem; font-weight: 700; line-height: 1.7; color: var(--navy); background: #fff; border: 1px solid var(--gold-soft); border-radius: var(--radius); padding: 14px 16px; }
.foot { background: var(--navy-deep); color: #b6b9e0; padding: 28px 16px 24px; text-align: center; font-size: .8rem; }
.foot-brand { color: #fff; font-size: 1.05rem; font-weight: 800; margin-bottom: 8px; }
.foot-links { display: flex; justify-content: center; flex-wrap: wrap; gap: .4rem 1.1rem; margin-bottom: 10px; }
.foot-links a { color: #d9dbf5; text-decoration: underline; text-underline-offset: 3px; }

/* ── Sticky order bar ── */
.sticky-cta-bar { position: fixed; left: 0; right: 0; bottom: 0; z-index: 300; background: rgba(255,255,255,.96); backdrop-filter: blur(12px); border-top: 1px solid var(--line); box-shadow: 0 -8px 24px rgba(23,24,79,.08); padding: .6rem .8rem; transition: opacity .25s var(--ease), transform .25s var(--ease); }
.sticky-inner { max-width: 520px; margin: 0 auto; display: flex; align-items: center; gap: .6rem; }
.sticky-cta-bar .info .p { font-weight: 900; color: var(--navy); font-size: 1.1rem; line-height: 1.1; white-space: nowrap; }
.sticky-cta-bar .info .l { font-size: .64rem; color: var(--muted); white-space: nowrap; }
.sticky-cta-bar .btn { flex: 1; background: var(--cta); color: #fff; border: none; border-radius: var(--radius); padding: .8rem 1rem; font-weight: 800; font-size: .92rem; cursor: pointer; }

/* ── WhatsApp floating ── */
.wa-float { position: fixed; bottom: 86px; right: 14px; z-index: 290; height: 48px; padding: 0 16px 0 12px; display: inline-flex; align-items: center; justify-content: center; gap: .5rem; background: #25d366; color: #fff; border-radius: 30px; box-shadow: var(--shadow-md); font-size: .85rem; font-weight: 800; white-space: nowrap; line-height: 1; font-variant-numeric: tabular-nums; }
.wa-float .wa-ico { width: 28px; height: 28px; flex-shrink: 0; fill: #fff; }

@media (prefers-reduced-motion: reduce) {
  html { scroll-behavior: auto; }
  .sticky-cta-bar, .cta-btn { transition: none; }
}
</style>
</head>
<body>

{{-- Shared SVG symbols: WhatsApp glyph + line icons used on the page --}}
<svg width="0" height="0" style="position:absolute" aria-hidden="true" focusable="false">
  <symbol id="wa-icon" viewBox="0 0 24 24">
    <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/>
  </symbol>
  <symbol id="ic-bike" viewBox="0 0 24 24">
    <circle cx="6" cy="17" r="3.2"/><circle cx="18" cy="17" r="3.2"/>
    <path d="M6 17l3.5-6H14l4 6M14 11l1.5-3.5H18M9.5 11L11 9h2.5"/>
  </symbol>
  <symbol id="ic-phone" viewBox="0 0 24 24">
    <rect x="5" y="2" width="14" height="20" rx="2.5"/><line x1="12" y1="18" x2="12.01" y2="18"/>
  </symbol>
  <symbol id="ic-plane" viewBox="0 0 24 24">
    <line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/>
  </symbol>
  <symbol id="ic-clock" viewBox="0 0 24 24">
    <circle cx="12" cy="12" r="9.5"/><polyline points="12 6.5 12 12 15.5 14"/>
  </symbol>
  <symbol id="ic-drop" viewBox="0 0 24 24">
    <path d="M12 2.7l5.66 5.65a8 8 0 1 1-11.32 0z"/>
  </symbol>
  <symbol id="ic-shield" viewBox="0 0 24 24">
    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
  </symbol>
</svg>

{{-- Announcement scroller. Text, on/off and size are controlled from Admin → Settings. --}}
<div class="lp-scroller">
  <x-shop.scroller placement="landing" />
</div>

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

<main>

{{-- ══ HERO ══ --}}
<section class="hero">
  <svg class="leaf leaf-l" viewBox="0 0 160 520" aria-hidden="true" focusable="false">
    <defs><linearGradient id="lfB" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#7fa9f0"/><stop offset="1" stop-color="#e4eeff"/></linearGradient></defs>
    <path d="M0 0C70 30 120 110 96 210 80 280 40 330 0 372Z" fill="url(#lfB)" opacity=".85"/>
    <path d="M0 60C48 96 70 160 52 236 42 280 20 316 0 340Z" fill="#fff" opacity=".35"/>
    <path d="M0 150C60 190 118 250 132 360 140 420 120 470 92 520" fill="none" stroke="#b8893f" stroke-width="1.2" opacity=".8"/>
    <circle cx="104" cy="330" r="5" fill="none" stroke="#2d6cdf" opacity=".5"/>
    <circle cx="92" cy="362" r="3" fill="none" stroke="#2d6cdf" opacity=".5"/>
    <circle cx="112" cy="394" r="7" fill="none" stroke="#2d6cdf" opacity=".4"/>
  </svg>
  <svg class="leaf leaf-r" viewBox="0 0 160 520" aria-hidden="true" focusable="false">
    <defs><linearGradient id="lfP" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#e87fa8"/><stop offset="1" stop-color="#fde6ef"/></linearGradient></defs>
    <path d="M0 0C70 30 120 110 96 210 80 280 40 330 0 372Z" fill="url(#lfP)" opacity=".85"/>
    <path d="M0 60C48 96 70 160 52 236 42 280 20 316 0 340Z" fill="#fff" opacity=".35"/>
    <path d="M0 150C60 190 118 250 132 360 140 420 120 470 92 520" fill="none" stroke="#b8893f" stroke-width="1.2" opacity=".8"/>
  </svg>

  <div class="container">
    <div class="hero-inner">
      <span class="campaign-pill">Buy &amp; Win ক্যাম্পেইন চলছে</span>

      <h1 class="brand-h1">Ocean Body Mist</h1>
      <p class="brand-desc">মিনারেল বেসড বডি মিস্ট কম্বো</p>
      <p class="brand-tag">Fresh · Dry · Confident</p>
      <p class="hero-sub">পটাশিয়াম অ্যালাম মিনারেল বেসে তৈরি — ঘামজনিত দুর্গন্ধ নিয়ন্ত্রণে সহায়ক। বগল, পা ও শরীরে ব্যবহারযোগ্য, নারী-পুরুষ উভয়ের জন্য।</p>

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

      <ul class="label-icons">
        <li><span class="ring"><svg class="ic" aria-hidden="true"><use href="#ic-clock"/></svg></span>দীর্ঘস্থায়ী</li>
        <li><span class="ring"><svg class="ic" aria-hidden="true"><use href="#ic-drop"/></svg></span>স্কিন ফ্রেন্ডলি</li>
        <li><span class="ring"><svg class="ic" aria-hidden="true"><use href="#ic-shield"/></svg></span>প্রিমিয়াম সুবাস</li>
      </ul>
      <p class="label-note">প্রোডাক্ট লেবেলে উল্লেখিত বৈশিষ্ট্য</p>

      <div class="price-card">
        <div class="price-row">
          <span class="price-now">৳{{ number_format($price, 0) }}</span>
          @if($original && $original > $price)
            <span class="price-old">৳{{ number_format($original, 0) }}</span>
            <span class="price-save">৳{{ number_format($original - $price, 0) }} সাশ্রয়</span>
          @endif
        </div>
        <div class="combo-contents">
          <span>কম্বো প্যাকে থাকছে:</span>
          <span class="scent-chip blue">Blue Breeze</span>
          <span>+</span>
          <span class="scent-chip pink">Pink Blossom</span>
        </div>

        @if($campaignEndsAt)
        <div class="countdown" id="countdownCard">
          <span class="countdown-label">ক্যাম্পেইন শেষ হতে বাকি:</span>
          <div class="countdown-timer">
            <div class="countdown-unit"><span id="cdDays">--</span><small>দিন</small></div>
            <span class="countdown-sep">:</span>
            <div class="countdown-unit"><span id="cdHours">--</span><small>ঘণ্টা</small></div>
            <span class="countdown-sep">:</span>
            <div class="countdown-unit"><span id="cdMinutes">--</span><small>মিনিট</small></div>
            <span class="countdown-sep">:</span>
            <div class="countdown-unit"><span id="cdSeconds">--</span><small>সেকেন্ড</small></div>
          </div>
        </div>
        @endif
      </div>

      <div class="cta-wrap">
        <button type="button" class="cta-btn" onclick="scrollToOrder()">
          অর্ডার করুন — ৳{{ number_format($price, 0) }}
          <small>@if($productFreeShipping)ফ্রি ডেলিভারি • @endif ক্যাশ অন ডেলিভারি • অগ্রিম টাকা লাগবে না</small>
        </button>
      </div>
    </div>
  </div>
</section>

{{-- ══ CAMPAIGN PRIZES ══ --}}
<section class="prizes" id="prizes">
  <div class="container">
    <div class="section-head">
      <h2 class="section-title">{{ $campaign['name'] }} ক্যাম্পেইনের পুরস্কার</h2>
      <p class="section-sub">Ocean Body Mist কম্বো অর্ডার করুন। ডেলিভারি সম্পন্ন প্রতিটি অর্ডার ক্যাম্পেইনে অংশগ্রহণের যোগ্য।</p>
    </div>

    <div class="prize-grid">
      @foreach($campaign['prizes'] as $prize)
        <article class="prize-card">
          <svg class="ic prize-ic" aria-hidden="true"><use href="#ic-{{ $prize['icon'] }}"/></svg>
          <p class="prize-tag">{{ $prize['tag'] }}</p>
          <h3 class="prize-title">{{ $prize['title'] }}</h3>
          <p class="prize-detail">{{ $prize['detail'] }}</p>
        </article>
      @endforeach
    </div>

    @if(! empty($campaign['period']))
      <p class="prize-period">ক্যাম্পেইনের সময়কাল: {{ $campaign['period'] }}</p>
    @endif

    <div class="cta-wrap">
      <button type="button" class="cta-btn" onclick="scrollToOrder()">কম্বো অর্ডার করে অংশ নিন</button>
    </div>
  </div>
</section>

{{-- ══ HOW THE CAMPAIGN WORKS ══ --}}
<section class="section">
  <div class="container">
    <div class="section-head">
      <h2 class="section-title">ক্যাম্পেইনে অংশ নেওয়ার ৩টি ধাপ</h2>
      <div class="gold-rule"></div>
    </div>
    <ol class="flow">
      <li class="flow-step">
        <span class="flow-no">১</span>
        <div>
          <div class="flow-title">কম্বো অর্ডার করুন</div>
          <p class="flow-desc">নিচের ফর্ম পূরণ করে ক্যাশ অন ডেলিভারিতে অর্ডার কনফার্ম করুন।</p>
        </div>
      </li>
      <li class="flow-step">
        <span class="flow-no">২</span>
        <div>
          <div class="flow-title">পণ্য হাতে পেয়ে মূল্য দিন</div>
          <p class="flow-desc">ডেলিভারি সম্পন্ন হলে আপনার অর্ডার ক্যাম্পেইনের জন্য যোগ্য হিসেবে গণ্য হবে।</p>
        </div>
      </li>
      <li class="flow-step">
        <span class="flow-no">৩</span>
        <div>
          <div class="flow-title">ফলাফল দেখুন</div>
          <p class="flow-desc">বিজয়ীদের নাম আমাদের অফিসিয়াল ফেসবুক পেজে প্রকাশ করা হবে।</p>
        </div>
      </li>
    </ol>
  </div>
</section>

{{-- ══ WHY OCEAN BODY MIST ══ --}}
<section class="section section-alt">
  <div class="container">
    <div class="section-head">
      <h2 class="section-title">প্রতিদিনের সতেজতায় বাড়তি যত্ন</h2>
      <p class="section-sub">গরমে, বাইরে বেশিক্ষণ থাকলে বা জুতা পরে কাজ করার সময় ঘামজনিত অস্বস্তি বাড়তে পারে। প্রতিদিনের রুটিনে যোগ করুন Ocean Body Mist।</p>
    </div>
    <dl class="facts">
      <div class="fact">
        <dt>পটাশিয়াম অ্যালাম মিনারেল বেস</dt>
        <dd>Potassium Alum একটি মিনারেল সল্ট, যা বিভিন্ন পার্সোনাল কেয়ার পণ্যে ব্যবহৃত হয়। এটি ঘামের দুর্গন্ধ নিয়ন্ত্রণে সহায়ক।</dd>
      </div>
      <div class="fact">
        <dt>বহুমুখী ব্যবহার</dt>
        <dd>বগল, পা এবং শরীরের অন্যান্য দুর্গন্ধপ্রবণ স্থানে ব্যবহার করা যায়।</dd>
      </div>
      <div class="fact">
        <dt>সহজ স্প্রে ফরম্যাট</dt>
        <dd>গোসলের পর কিংবা বাইরে যাওয়ার আগে দ্রুত ব্যবহার করুন। ১০০ মি.লি. বোতল সহজে ব্যাগে রাখা যায়।</dd>
      </div>
      <div class="fact">
        <dt>নারী ও পুরুষ উভয়ের জন্য</dt>
        <dd>ব্যক্তিগত পরিচ্ছন্নতার দৈনন্দিন রুটিনে নারী-পুরুষ উভয়েই ব্যবহার করতে পারবেন।</dd>
      </div>
    </dl>
  </div>
</section>

{{-- ══ TWO SCENTS ══ --}}
<section class="section">
  <div class="container">
    <div class="section-head">
      <h2 class="section-title">এক কম্বোতে দুটি সুবাস</h2>
      <div class="gold-rule"></div>
    </div>
    <div class="scents">
      <div class="scent blue">
        <span class="scent-tag">Blue Breeze</span>
        <p>ঠান্ডা ও তাজা অনুভূতির সুবাস। দিনের শুরুতে বা বাইরে যাওয়ার আগে।</p>
      </div>
      <div class="scent pink">
        <span class="scent-tag">Pink Blossom</span>
        <p>ফুলেল ও কোমল সুবাস। সারাদিনের ফ্রেশ অনুভূতির জন্য।</p>
      </div>
    </div>
  </div>
</section>

{{-- ══ HOW TO USE ══ --}}
<section class="section section-alt">
  <div class="container">
    <div class="section-head">
      <h2 class="section-title">কোথায় ও কীভাবে ব্যবহার করবেন</h2>
    </div>
    <div class="use-places">
      <span class="use-place">বগল</span>
      <span class="use-place">পা</span>
      <span class="use-place">শরীর</span>
    </div>
    <ol class="use-steps">
      <li>প্রয়োজনীয় স্থান পরিষ্কার ও শুকনো করে নিন।</li>
      <li>পণ্যের লেবেলে উল্লেখিত নির্দেশনা অনুযায়ী স্প্রে করুন।</li>
      <li>ত্বকে ব্যবহার করলে স্বাভাবিকভাবে শুকাতে দিন।</li>
      <li>ধুয়ে ফেলার প্রয়োজন নেই, যদি না লেবেলে ভিন্ন নির্দেশনা থাকে।</li>
    </ol>
    <div class="caution">
      <h3>ব্যবহারের আগে জেনে নিন</h3>
      <ul>
        <li>শুধুমাত্র বাহ্যিক ব্যবহারের জন্য।</li>
        <li>চোখ ও মুখের ভেতরে এবং খোলা ক্ষত বা জ্বালাপোড়াযুক্ত ত্বকে ব্যবহার করবেন না।</li>
        <li>সংবেদনশীল ত্বকে ব্যবহারের আগে Patch Test করুন।</li>
        <li>অস্বস্তি বা জ্বালাপোড়া হলে ব্যবহার বন্ধ করুন।</li>
        <li>শিশুদের নাগালের বাইরে এবং ঠান্ডা, শুকনো জায়গায় রাখুন।</li>
      </ul>
    </div>
  </div>
</section>

{{-- ══ SOCIAL PROOF — only real uploaded customer screenshots; nothing invented ══ --}}
@if(($socialProof ?? collect())->isNotEmpty())
  @include('landing.partials.social-proof', ['items' => $socialProof])
@endif

{{-- ══ ORDER FORM ══ --}}
<section class="section" id="order">
  <div class="container" style="max-width:960px;">
    <div class="order-container">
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
                <label class="field-label" for="f-name">আপনার নাম <span class="req">*</span></label>
                <input type="text" id="f-name" name="name" placeholder="যেমন: রহিম উদ্দিন" autocomplete="name" required data-msg="আপনার নাম লিখুন।">
              </div>

              @if($fieldPhoneVisible)
              <div class="field-group">
                <label class="field-label" for="f-phone">মোবাইল নম্বর @if($fieldPhoneRequired)<span class="req">*</span>@else<span class="opt">(ঐচ্ছিক)</span>@endif</label>
                <input type="tel" id="f-phone" name="phone" placeholder="01XXXXXXXXX" inputmode="tel" autocomplete="tel" @if($fieldPhoneRequired) required data-msg="আপনার মোবাইল নম্বর লিখুন।" @endif>
                <p class="phone-note">📞 অর্ডার নিশ্চিত করতে আমরা কল করব। সঠিক নম্বর দিন।</p>
              </div>
              @endif

              @if($fieldEmailVisible)
              <div class="field-group">
                <label class="field-label" for="f-email">ইমেইল @if($fieldEmailRequired)<span class="req">*</span>@else<span class="opt">(ঐচ্ছিক)</span>@endif</label>
                <input type="email" id="f-email" name="email" placeholder="you@example.com" autocomplete="email" @if($fieldEmailRequired) required data-msg="আপনার ইমেইল লিখুন।" @endif>
              </div>
              @endif

              @if($fieldAddressVisible)
              <div class="field-group">
                <label class="field-label" for="f-address">বিস্তারিত ঠিকানা @if($fieldAddressRequired)<span class="req">*</span>@else<span class="opt">(ঐচ্ছিক)</span>@endif</label>
                <textarea id="f-address" name="address" placeholder="বাড়ি নং, রোড, এলাকা...উপজেলা, জেলা" autocomplete="street-address" @if($fieldAddressRequired) required data-msg="ডেলিভারির বিস্তারিত ঠিকানা লিখুন।" @endif></textarea>
              </div>
              @endif

              <div class="field-row">
                @if($fieldCityVisible)
                <div class="field-group">
                  <label class="field-label" for="f-city">জেলা @if($fieldCityRequired)<span class="req">*</span>@else<span class="opt">(ঐচ্ছিক)</span>@endif</label>
                  <input type="text" id="f-city" name="city" placeholder="যেমনঃ ঢাকা" @if($fieldCityRequired) required data-msg="আপনার জেলার নাম লিখুন।" @endif>
                </div>
                @endif
                @if($fieldPostalVisible)
                <div class="field-group">
                  <label class="field-label" for="f-thana">থানা @if($fieldPostalRequired)<span class="req">*</span>@else<span class="opt">(ঐচ্ছিক)</span>@endif</label>
                  <input type="text" id="f-thana" name="thana" placeholder="যেমনঃ ধানমন্ডি" @if($fieldPostalRequired) required data-msg="আপনার থানার নাম লিখুন।" @endif>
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
                      <div class="zc" style="{{ $productFreeShipping ? 'color:var(--navy);font-weight:700;' : '' }}">
                        @if($productFreeShipping)
                          ফ্রি ডেলিভারি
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
                <label class="field-label" for="f-notes">বিশেষ নির্দেশনা <span class="opt">(ঐচ্ছিক)</span></label>
                <textarea id="f-notes" name="notes" placeholder="কোনো বিশেষ নির্দেশনা থাকলে লিখুন..."></textarea>
              </div>
              @endif
            </div>

            <div class="order-col">
              <h3>অর্ডার সামারি</h3>

              <div class="qty-box">
                <span>পরিমাণ <small>১ কম্বো = Blue Breeze + Pink Blossom</small></span>
                <div class="qty-controls">
                  <button type="button" onclick="changeQty(-1)" aria-label="কমান">−</button>
                  <input type="number" name="quantity" id="qtyInput" value="1" min="1" readonly aria-label="পরিমাণ">
                  <button type="button" onclick="changeQty(1)" aria-label="বাড়ান">+</button>
                </div>
              </div>

              <div class="combo-note">আপনি পাচ্ছেন: <span id="comboCount">১</span> কম্বো</div>

              <div class="total-lines">
                <div class="row2"><span>সাব-টোটাল</span><span class="amount" id="subtotalAmount">৳{{ number_format($price, 0) }}</span></div>
                <div class="row2"><span>ডেলিভারি চার্জ</span><span class="amount" id="shippingAmount">৳0</span></div>
                <div class="row2 grand"><span>সর্বমোট</span><span class="amount" id="totalAmount">৳{{ number_format($price, 0) }}</span></div>
              </div>

              <p class="eligible-note">ডেলিভারি সম্পন্ন হলে এই অর্ডার {{ $campaign['name'] }} ক্যাম্পেইনের জন্য যোগ্য হবে।</p>

              <p class="error" id="errorMsg" style="display:none" role="alert"></p>
              <button type="submit" id="submitBtn">অর্ডার কনফার্ম করুন</button>
              <p class="cod-note">কোনো অগ্রিম পেমেন্ট নয় — পণ্য হাতে পেয়ে টাকা দিন</p>
              <p class="terms-note">অর্ডার কনফার্ম করে আপনি <a href="#rules">ক্যাম্পেইনের নিয়মাবলিতে</a> সম্মত হচ্ছেন।</p>
            </div>
          </div>
        </form>
      </div>

      <div class="trust-strip">
        <div class="item">ক্যাশ অন ডেলিভারি</div>
        <div class="item">সারা দেশে হোম ডেলিভারি</div>
        <div class="item">৭ দিনের রিটার্ন পলিসি</div>
      </div>
    </div>
  </div>
</section>

{{-- ══ TRUST: what the customer gets + how to reach us ══ --}}
<section class="section section-alt">
  <div class="container">
    <div class="section-head">
      <h2 class="section-title">নিশ্চিন্তে কেনাকাটার জন্য</h2>
      <div class="gold-rule"></div>
    </div>
    <dl class="facts">
      <div class="fact">
        <dt>ক্যাশ অন ডেলিভারি</dt>
        <dd>সারা বাংলাদেশে হোম ডেলিভারি। পণ্য হাতে পেয়ে মূল্য পরিশোধ করুন।</dd>
      </div>
      <div class="fact">
        <dt>৭ দিনের রিটার্ন পলিসি</dt>
        <dd>রিটার্ন ও রিফান্ডের শর্তাবলি জানতে <a href="{{ route('policy.show', 'return-policy') }}" style="color:var(--blue);font-weight:700;text-decoration:underline;">রিটার্ন পলিসি</a> দেখুন।</dd>
      </div>
      <div class="fact">
        <dt>অর্ডার ট্র্যাকিং</dt>
        <dd>অর্ডারের অবস্থা জানতে <a href="{{ route('orders.track') }}" style="color:var(--blue);font-weight:700;text-decoration:underline;">অর্ডার ট্র্যাক করুন</a>।</dd>
      </div>
      <div class="fact">
        <dt>স্বচ্ছ ক্যাম্পেইন</dt>
        <dd>নিয়মাবলি এই পেজেই দেওয়া আছে এবং ফলাফল অফিসিয়াল ফেসবুক পেজে প্রকাশ করা হবে।</dd>
      </div>
    </dl>

    <div class="contact-card">
      <div><b>{{ $storeName }}</b><br>{{ $contact['address'] }}</div>
      <div><b>হটলাইন</b><br><a href="tel:{{ $contact['phone'] }}">{{ $contact['phone'] }}</a></div>
      <div><b>অনলাইনে</b><br>
        @if($whatsappDigits)<a href="https://wa.me/{{ $whatsappDigits }}" target="_blank" rel="noopener">WhatsApp</a> · @endif
        <a href="{{ $contact['facebook'] }}" target="_blank" rel="noopener">Facebook পেজ</a>
      </div>
    </div>
  </div>
</section>

{{-- ══ CAMPAIGN RULES ══ --}}
<section class="section" id="rules">
  <div class="container">
    <div class="section-head">
      <h2 class="section-title">ক্যাম্পেইনের নিয়মাবলি</h2>
      <div class="gold-rule"></div>
    </div>
    <div class="rules-box">
      <ol class="rules-list">
        @foreach($campaign['rules'] as $rule)
          <li><span>{{ $rule }}</span></li>
        @endforeach
      </ol>
    </div>
  </div>
</section>

{{-- ══ FAQ ══ --}}
<section class="section section-alt">
  <div class="container">
    <div class="section-head">
      <h2 class="section-title">সাধারণ জিজ্ঞাসা</h2>
    </div>
    <div class="faq-list">
      <details class="faq-item" open>
        <summary>ক্যাম্পেইনে কীভাবে অংশ নেব?</summary>
        <div class="faq-a">Ocean Body Mist কম্বো অর্ডার করুন। পণ্য ডেলিভারি সম্পন্ন হলে আপনার অর্ডারটি ক্যাম্পেইনের জন্য যোগ্য হিসেবে গণ্য হবে।</div>
      </details>
      <details class="faq-item">
        <summary>পুরস্কারগুলো কী কী?</summary>
        <div class="faq-a">{{ implode(', ', $prizeTitles) }}। বিস্তারিত উপরের “ক্যাম্পেইনের পুরস্কার” অংশে দেওয়া আছে।</div>
      </details>
      <details class="faq-item">
        <summary>বিজয়ী কীভাবে ঘোষণা করা হবে?</summary>
        <div class="faq-a">ফলাফল Likey Shop-এর <a href="{{ $contact['facebook'] }}" target="_blank" rel="noopener">অফিসিয়াল ফেসবুক পেজে</a> প্রকাশ করা হবে এবং বিজয়ীর সঙ্গে অর্ডারের মোবাইল নম্বরে যোগাযোগ করা হবে।</div>
      </details>
      <details class="faq-item">
        <summary>অংশগ্রহণ বা পুরস্কার নিতে কি অতিরিক্ত টাকা লাগবে?</summary>
        <div class="faq-a">না। পণ্যের নির্ধারিত বিক্রয়মূল্যের বাইরে কোনো ফি বা অতিরিক্ত চার্জ নেই।</div>
      </details>
      <details class="faq-item">
        <summary>একাধিক অর্ডার করলে কী হবে?</summary>
        <div class="faq-a">প্রতিটি সফল অর্ডার একটি এন্ট্রি হিসেবে গণ্য হবে। বাতিল, ফেরত বা ভুল তথ্যে করা অর্ডার ক্যাম্পেইনের আওতায় আসবে না।</div>
      </details>
      <details class="faq-item">
        <summary>পণ্য হাতে পেয়ে কি টাকা দিতে পারব?</summary>
        <div class="faq-a">হ্যাঁ, সারা বাংলাদেশে ক্যাশ অন ডেলিভারি সুবিধা রয়েছে। অগ্রিম কোনো টাকা দিতে হবে না।</div>
      </details>
      <details class="faq-item">
        <summary>নারী ও পুরুষ উভয়ে কি ব্যবহার করতে পারবেন?</summary>
        <div class="faq-a">হ্যাঁ, ব্যক্তিগত পরিচ্ছন্নতার দৈনন্দিন রুটিনে নারী-পুরুষ উভয়েই ব্যবহার করতে পারবেন।</div>
      </details>
      <details class="faq-item">
        <summary>সংবেদনশীল ত্বকে ব্যবহার করা যাবে কি?</summary>
        <div class="faq-a">প্রথমবার ব্যবহারের আগে ছোট জায়গায় Patch Test করুন। কোনো অস্বস্তি বা জ্বালাপোড়া হলে ব্যবহার বন্ধ করুন। এটি শুধুমাত্র বাহ্যিক ব্যবহারের জন্য।</div>
      </details>
      <details class="faq-item">
        <summary>পণ্য ফেরত দেওয়া যাবে কি?</summary>
        <div class="faq-a">আমাদের ৭ দিনের রিটার্ন পলিসি রয়েছে। শর্তাবলির জন্য <a href="{{ route('policy.show', 'return-policy') }}">রিটার্ন পলিসি</a> দেখুন।</div>
      </details>
    </div>
  </div>
</section>

</main>

{{-- ══ FOOTER ══ --}}
<footer class="foot">
  <p class="charity-note">বিশেষ দ্রষ্টব্য: আমাদের এই ক্যাম্পেইন থেকে অর্জিত লভ্যাংশের একটি অংশ অসহায় পথশিশুদের কল্যাণে ব্যয় করা হবে।</p>
  <div class="foot-brand">{{ $storeName }}</div>
  <nav class="foot-links" aria-label="Policies">
    <a href="{{ route('policy.show', 'about-us') }}">আমাদের সম্পর্কে</a>
    <a href="{{ route('policy.show', 'contact-us') }}">যোগাযোগ</a>
    <a href="{{ route('policy.show', 'terms-conditions') }}">শর্তাবলি</a>
    <a href="{{ route('policy.show', 'privacy-policy') }}">প্রাইভেসি পলিসি</a>
    <a href="{{ route('policy.show', 'return-policy') }}">রিটার্ন পলিসি</a>
    <a href="{{ route('policy.show', 'shipping-policy') }}">শিপিং পলিসি</a>
  </nav>
  <div>© {{ date('Y') }} {{ $storeName }} — সকল স্বত্ব সংরক্ষিত</div>
</footer>

{{-- ══ STICKY ORDER BAR ══ --}}
<div class="sticky-cta-bar" id="stickyBar" style="opacity:0; transform:translateY(100%); pointer-events:none;">
  <div class="sticky-inner">
    <div class="info">
      <div class="p">৳{{ number_format($price, 0) }}</div>
      <div class="l">Ocean Body Mist কম্বো</div>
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
const unitPrice = {{ $price }};
const productFreeShipping = @json($productFreeShipping);
const bnNum = n => Number(n).toLocaleString('bn-BD');

// ── Navbar shadow on scroll ──
const navbar = document.getElementById('navbar');
window.addEventListener('scroll', () => navbar.classList.toggle('scrolled', window.scrollY > 40), { passive: true });

@if($campaignEndsAt)
// ── Real countdown to the configured campaign end date ──
(function () {
  const end = new Date('{{ $campaignEndsAt->toIso8601String() }}').getTime();
  const els = {
    d: document.getElementById('cdDays'),
    h: document.getElementById('cdHours'),
    m: document.getElementById('cdMinutes'),
    s: document.getElementById('cdSeconds'),
  };
  const card = document.getElementById('countdownCard');
  const pad = n => Number(n).toLocaleString('bn-BD', { minimumIntegerDigits: 2 });
  let timer = null;

  function tick() {
    const remaining = end - Date.now();
    if (remaining <= 0) {
      if (card) card.style.display = 'none';
      if (timer) clearInterval(timer);
      return;
    }
    els.d.textContent = pad(Math.floor(remaining / 86400000));
    els.h.textContent = pad(Math.floor((remaining / 3600000) % 24));
    els.m.textContent = pad(Math.floor((remaining / 60000) % 60));
    els.s.textContent = pad(Math.floor((remaining / 1000) % 60));
  }
  tick();
  timer = setInterval(tick, 1000);
})();
@endif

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

// ── Facebook / TikTok: AddToCart (fires once, on the first "Order" CTA click) ──
// Browser pixel + server-side CAPI mirror share one eventID so Meta dedupes them.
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

  fetch('{{ route('ocean.add-to-cart') }}', {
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

// ── Facebook / TikTok: InitiateCheckout (fires once, on first keystroke in the order form) ──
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

  fetch('{{ route('ocean.initiate-checkout') }}', {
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

// ── Contact event (WhatsApp clicks) ──
document.querySelectorAll('.wa-btn, .wa-float').forEach(el => {
  el.addEventListener('click', () => {
    ttqTrack('Contact', { content_name: 'WhatsApp — Ocean Body Mist Campaign' });
    if (typeof fbq !== 'undefined') {
      fbq('track', 'Contact', { content_name: 'WhatsApp — Ocean Body Mist Campaign' });
    }
  });
});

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

  const comboEl = document.getElementById('comboCount');
  if (comboEl) comboEl.textContent = bnNum(qty);

  subtotalEl.textContent = formatBDT(subtotal);
  shippingEl.textContent = shipping === 0 ? 'ফ্রি' : formatBDT(shipping);
  totalEl.textContent = formatBDT(subtotal + shipping);
}

function changeQty(delta) {
  let val = parseInt(qtyInput.value, 10) || 1;
  val = Math.min(20, Math.max(1, val + delta));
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

  fetch('{{ route('ocean.autosave') }}', {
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

// ── Client-side validation (Bengali messages; the server still validates everything) ──
function validateOrderForm(form) {
  form.querySelectorAll('.invalid').forEach(el => el.classList.remove('invalid'));

  for (const el of form.querySelectorAll('[required]')) {
    if (!String(el.value || '').trim()) {
      return { el, message: el.dataset.msg || 'অনুগ্রহ করে সব প্রয়োজনীয় তথ্য দিন।' };
    }
  }

  const phone = form.querySelector('[name=phone]');
  if (phone && phone.value.trim()) {
    const p = phone.value.replace(/[\s-]/g, '');
    if (!/^(?:\+?88)?01[3-9]\d{8}$/.test(p)) {
      return { el: phone, message: 'সঠিক মোবাইল নম্বর দিন (যেমন: 01XXXXXXXXX)।' };
    }
  }

  return null;
}

let currentEventId = null;

async function submitOrder(customerChoice) {
  const form = document.getElementById('orderForm');
  const btn = document.getElementById('submitBtn');
  const errorMsg = document.getElementById('errorMsg');

  errorMsg.innerHTML = '';
  errorMsg.style.color = '';
  errorMsg.style.display = 'none';

  const problem = validateOrderForm(form);
  if (problem) {
    problem.el.classList.add('invalid');
    errorMsg.textContent = problem.message;
    errorMsg.style.display = 'block';
    problem.el.focus();
    return;
  }

  btn.disabled = true;
  btn.textContent = 'অপেক্ষা করুন...';

  if (!currentEventId) {
    currentEventId = (self.crypto?.randomUUID) ? crypto.randomUUID() : (Date.now() + '-' + Math.random());
  }

  const payload = Object.fromEntries(new FormData(form));
  payload.event_id = currentEventId;
  if (customerChoice) payload.customer_choice = customerChoice;

  try {
    const res = await fetch('{{ route('ocean.order') }}', {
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
      const err = await res.json().catch(() => ({}));
      const first = err.errors ? Object.values(err.errors).flat()[0] : null;
      throw new Error(first || err.message || 'Something went wrong');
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
      <p style="font-size:.85rem; color:var(--ink); margin-bottom:.6rem;">আপনার নম্বরের সাথে <strong>${maskedEmail}</strong> ইমেইলের একটি অ্যাকাউন্ট যুক্ত আছে। কীভাবে এগিয়ে যেতে চান?</p>
      <div style="display:flex; gap:.5rem; flex-wrap:wrap;">
        <button type="button" onclick="submitOrder('email')" style="flex:1; background:var(--navy); color:#fff; border:none; border-radius:8px; padding:.6rem .8rem; font-weight:700; font-size:.8rem; cursor:pointer;">ঐ অ্যাকাউন্ট দিয়ে চালিয়ে যান</button>
        <button type="button" onclick="submitOrder('new')" style="flex:1; background:#fff; color:var(--ink); border:1.5px solid var(--line); border-radius:8px; padding:.6rem .8rem; font-weight:700; font-size:.8rem; cursor:pointer;">নতুন অ্যাকাউন্ট তৈরি করুন</button>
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
