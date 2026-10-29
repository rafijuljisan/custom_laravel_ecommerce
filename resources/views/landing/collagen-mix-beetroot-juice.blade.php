{{-- resources/views/landing/collagen-mix-beetroot-juice.blade.php --}}
<!DOCTYPE html>
<html lang="bn">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>কোলাজেন মিক্স বিটরুট জুস — ন্যাচারাল ওয়েট ম্যানেজমেন্ট ও বিউটি সাপ্লিমেন্ট</title>
<meta name="description" content="কোলাজেন ও বিটরুটের প্রাকৃতিক শক্তিতে তৈরি প্রিমিয়াম ওয়েলনেস সাপ্লিমেন্ট। ওজন নিয়ন্ত্রণ, ত্বকের উজ্জ্বলতা ও দৈনন্দিন পুষ্টির জন্য।">
<meta property="og:title" content="কোলাজেন মিক্স বিটরুট জুস — প্রিমিয়াম ওয়েলনেস সাপ্লিমেন্ট">
<meta property="og:description" content="ওজন নিয়ন্ত্রণ, ত্বকের উজ্জ্বলতা ও প্রতিদিনের এনার্জির জন্য কোলাজেন মিক্স বিটরুট জুস — মাত্র ৳{{ number_format($product->effective_price, 0) }}">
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
<meta name="twitter:title" content="কোলাজেন মিক্স বিটরুট জুস — প্রিমিয়াম ওয়েলনেস সাপ্লিমেন্ট">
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
<link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Bengali:wght@400;500;600;700;800&family=Noto+Serif+Bengali:wght@400;600;700&display=swap" rel="stylesheet">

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
    $whatsapp       = \App\Models\Setting::get('whatsapp');
    $whatsappDigits = $whatsapp ? preg_replace('/[^0-9]/', '', $whatsapp) : null;

    // ── Price is LIVE from the product row — update it in Admin → Products ──
    $price    = $product->effective_price;
    $original = $product->discount_price ? $product->base_price : null;
    $off      = ($original && $original > $price) ? round((($original - $price) / $original) * 100) : 0;

    // ── Dynamic checkout field flags (from CollagenLandingController) ──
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
    // product's own flag. Mirrors the $forceFree param already used in
    // CollagenLandingController::placeOrder()/autosave().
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
  --gold: #c9a227; --gold-light: #fdf6e3;
  --ink: #1a1a1a; --muted: #666666; --line: #e5e7eb; --bg-alt: #f9f9fa;
  --radius: 8px; --radius-lg: 16px;
  --font-display: 'Noto Serif Bengali', serif;
  --font-body: 'Noto Sans Bengali', sans-serif;
  --section-pad: clamp(48px, 8vw, 88px);
  --ease: cubic-bezier(0.16, 1, 0.3, 1);
  --shadow-sm: 0 4px 6px -1px rgba(0,0,0,0.05);
  --shadow-md: 0 10px 30px rgba(0,0,0,0.08);
}
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
html { scroll-behavior: smooth; }
body {
  background: #fff; color: var(--ink); font-family: var(--font-body);
  line-height: 1.7; overflow-x: hidden; -webkit-font-smoothing: antialiased;
}
img { max-width: 100%; display: block; }
a { color: inherit; text-decoration: none; }
button, input, select, textarea { font-family: inherit; }
.container { max-width: 1140px; margin: 0 auto; padding: 0 20px; }

/* ── Reveal ── */
.reveal { opacity: 0; transform: translateY(24px); transition: opacity .8s var(--ease), transform .8s var(--ease); }
.reveal.visible { opacity: 1; transform: translateY(0); }

/* ── Topbar + Nav ── */
.topbar { background: var(--p-800); color: #fff; text-align: center; font-size: .78rem; font-weight: 600; padding: .55rem 1rem; }
.nav-wrapper { position: sticky; top: 0; z-index: 200; background: #fff; border-bottom: 1px solid var(--line); transition: all .3s var(--ease); }
.nav-wrapper.scrolled { box-shadow: var(--shadow-sm); }
.nav { max-width: 1140px; margin: 0 auto; padding: 12px 20px; display: flex; align-items: center; justify-content: space-between; gap: .75rem; }
.nav-logo img { height: 30px; max-width: 130px; width: auto; object-fit: contain; }
.nav-logo-text { font-family: var(--font-display); font-weight: 700; font-size: 1.05rem; color: var(--p-700); }
.wa-btn { display: inline-flex; align-items: center; gap: .4rem; font-size: .8rem; font-weight: 700; color: #fff; background: #25D366; padding: .55rem .9rem; border-radius: var(--radius); flex-shrink: 0; }
.wa-btn svg { width: 14px; height: 14px; fill: #fff; }
@media (max-width: 480px) { .wa-btn span { display: none; } .wa-btn { padding: .6rem; } }

/* ── Hero ── */
.hero {
  padding: 56px 20px 40px; text-align: center;
  background: radial-gradient(circle at 70% 15%, var(--p-50), transparent 45%),
              radial-gradient(circle at 10% 85%, #f0f4ff, transparent 40%);
  position: relative;
}
.hero-eyebrow {
  display: inline-flex; align-items: center; gap: 10px;
  font-size: .82rem; font-weight: 700; color: var(--p-600);
  text-transform: uppercase; letter-spacing: .05em; margin-bottom: 18px;
  opacity: 0; animation: fadeUp .8s .1s var(--ease) forwards;
}
.hero-eyebrow::before, .hero-eyebrow::after { content: ''; width: 30px; height: 2px; background: var(--p-600); opacity: .35; }
.hero-headline {
  font-family: var(--font-display); font-size: clamp(1.7rem, 5vw, 2.9rem);
  font-weight: 700; line-height: 1.25; color: var(--ink);
  max-width: 720px; margin: 0 auto 16px;
  opacity: 0; animation: fadeUp .9s .25s var(--ease) forwards;
}
.hero-headline em { font-style: normal; color: var(--p-600); }
.hero-sub {
  font-size: clamp(.92rem, 2vw, 1.05rem); color: var(--muted);
  max-width: 560px; margin: 0 auto 28px;
  opacity: 0; animation: fadeUp .9s .4s var(--ease) forwards;
}
@keyframes fadeUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }

.gallery-main { position: relative; max-width: 420px; margin: 0 auto 24px; aspect-ratio: 1/1; border-radius: var(--radius-lg); overflow: hidden; border: 1px solid var(--line); background: var(--bg-alt); box-shadow: var(--shadow-md); }
.gallery-main img { width: 100%; height: 100%; object-fit: cover; }
.badge-discount { position: absolute; top: 14px; left: 14px; background: var(--p-600); color: #fff; font-size: .78rem; font-weight: 800; padding: .4rem .8rem; border-radius: 30px; box-shadow: var(--shadow-sm); z-index: 3; }

/* ── Gallery carousel ── */
.gallery-carousel { position: relative; max-width: 420px; margin: 0 auto 24px; }
.gallery-track {
  display: flex; overflow-x: auto; scroll-snap-type: x mandatory;
  border-radius: var(--radius-lg); border: 1px solid var(--line); box-shadow: var(--shadow-md);
  scrollbar-width: none; -ms-overflow-style: none;
}
.gallery-track::-webkit-scrollbar { display: none; }
.gallery-slide { flex: 0 0 100%; scroll-snap-align: start; aspect-ratio: 1/1; background: var(--bg-alt); }
.gallery-slide img { width: 100%; height: 100%; object-fit: cover; }
.gallery-nav {
  position: absolute; top: 50%; transform: translateY(-50%);
  width: 34px; height: 34px; border-radius: 50%; border: none; cursor: pointer;
  background: rgba(255,255,255,.92); color: var(--p-700); font-size: 1.3rem; font-weight: 800;
  display: flex; align-items: center; justify-content: center; box-shadow: var(--shadow-sm); z-index: 3;
}
.gallery-nav.prev { left: 10px; }
.gallery-nav.next { right: 10px; }
.gallery-nav:hover { background: #fff; }
.gallery-dots { display: flex; justify-content: center; gap: 6px; margin-top: 12px; }
.gallery-dot { width: 7px; height: 7px; border-radius: 50%; background: var(--line); cursor: pointer; transition: all .2s; border: none; padding: 0; }
.gallery-dot.active { background: var(--p-600); width: 20px; border-radius: 4px; }

/* ── Video section ── */
.video-wrap { position: relative; border-radius: var(--radius-lg); overflow: hidden; box-shadow: var(--shadow-md); aspect-ratio: 16/9; background: #000; }
.video-wrap iframe { position: absolute; inset: 0; width: 100%; height: 100%; border: 0; }
.video-placeholder {
  position: absolute; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 10px;
  background: linear-gradient(135deg, #1a1a1a, {{ $c['800'] }});
  color: rgba(255,255,255,.7); text-align: center; padding: 20px;
}
.video-placeholder .icon { font-size: 2.4rem; }
.video-placeholder .txt { font-size: .9rem; font-weight: 600; }

.price-badges { display: flex; align-items: center; justify-content: center; gap: 14px; flex-wrap: wrap; margin-bottom: 26px; }
.price-badge { display: flex; flex-direction: column; align-items: center; padding: 14px 26px; border-radius: var(--radius-lg); border: 1.5px solid var(--p-100); background: var(--p-50); }
.badge-label { font-size: .74rem; font-weight: 700; color: var(--muted); text-transform: uppercase; letter-spacing: .04em; margin-bottom: 2px; }
.badge-amount { font-family: var(--font-display); font-size: 1.9rem; font-weight: 700; color: var(--p-600); line-height: 1; }
.badge-amount.old { font-size: 1.1rem; color: #9ca3af; text-decoration: line-through; font-family: var(--font-body); }

.hero-cta { display: inline-flex; align-items: center; gap: .5rem; background: var(--p-600); color: #fff; font-weight: 800; padding: 1rem 2rem; border-radius: var(--radius); font-size: .98rem; box-shadow: 0 6px 18px rgba(0,0,0,.12); transition: all .3s var(--ease); border: none; cursor: pointer; }
.hero-cta:hover { background: var(--p-700); transform: translateY(-2px); }

/* ── Stats bar ── */
.stats-bar { background: var(--p-600); }
.stats-bar-inner { max-width: 1140px; margin: 0 auto; padding: 26px 20px; display: grid; grid-template-columns: repeat(4,1fr); text-align: center; }
.stat-item { padding: 6px; color: #fff; border-right: 1px solid rgba(255,255,255,.22); }
.stat-item:last-child { border-right: none; }
.stat-val { font-family: var(--font-display); font-size: clamp(1.5rem, 3vw, 2.1rem); font-weight: 700; line-height: 1; margin-bottom: 3px; }
.stat-lbl { font-size: .78rem; opacity: .88; font-weight: 500; }
@media (max-width: 620px) { .stats-bar-inner { grid-template-columns: repeat(2,1fr); row-gap: 16px; } .stat-item:nth-child(2n) { border-right: none; } }

/* ── Section commons ── */
.section { padding: var(--section-pad) 20px; }
.section-alt { background: var(--bg-alt); }
.section-head { text-align: center; max-width: 620px; margin: 0 auto 36px; }
.section-label { display: inline-flex; align-items: center; gap: 10px; font-size: .82rem; font-weight: 700; color: var(--p-600); text-transform: uppercase; letter-spacing: .05em; margin-bottom: 12px; }
.section-label::before { content: ''; width: 24px; height: 2px; background: var(--p-600); }
.section-title { font-family: var(--font-display); font-size: clamp(1.5rem, 3.5vw, 2.2rem); font-weight: 700; line-height: 1.25; margin-bottom: 10px; }
.section-sub { font-size: .95rem; color: var(--muted); }

/* ── Benefits ── */
.benefits-grid { display: grid; grid-template-columns: 1fr; gap: 18px; }
.benefit-card { padding: 26px 22px; background: #fff; border: 1px solid var(--line); border-radius: var(--radius-lg); transition: all .3s var(--ease); }
.benefit-card:hover { transform: translateY(-4px); box-shadow: var(--shadow-md); border-color: var(--p-100); }
.benefit-icon { font-size: 1.9rem; margin-bottom: 12px; }
.benefit-title { font-weight: 700; font-size: 1rem; margin-bottom: 6px; }
.benefit-desc { font-size: .88rem; color: var(--muted); line-height: 1.65; }
@media (min-width: 640px) { .benefits-grid { grid-template-columns: repeat(2,1fr); } }
@media (min-width: 980px) { .benefits-grid { grid-template-columns: repeat(3,1fr); } }

/* ── Showcase banner (ingredient highlight) ── */
.showcase-banner { background: linear-gradient(135deg, #1a1a1a 0%, {{ $c['800'] }} 60%, #1a1a1a 100%); position: relative; overflow: hidden; }
.showcase-inner { max-width: 1140px; margin: 0 auto; padding: 56px 20px; display: grid; grid-template-columns: 1fr; gap: 40px; align-items: center; position: relative; z-index: 1; }
.showcase-eyebrow { display: inline-flex; align-items: center; gap: 8px; font-size: .76rem; font-weight: 700; color: #fff; text-transform: uppercase; letter-spacing: .1em; margin-bottom: 16px; background: rgba(255,255,255,.12); border: 1px solid rgba(255,255,255,.2); padding: 5px 14px; border-radius: 20px; }
.showcase-heading { font-family: var(--font-display); font-size: clamp(1.5rem, 3.5vw, 2.2rem); font-weight: 700; line-height: 1.3; margin-bottom: 14px; color: #fff; }
.showcase-heading span { color: var(--p-500); }
.showcase-desc { font-size: .92rem; color: rgba(255,255,255,.65); line-height: 1.75; margin-bottom: 22px; }
.showcase-list { display: flex; flex-direction: column; gap: 12px; }
.showcase-item { display: flex; align-items: flex-start; gap: 12px; }
.showcase-item-icon { width: 36px; height: 36px; flex-shrink: 0; background: rgba(255,255,255,.1); border: 1px solid rgba(255,255,255,.2); border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1rem; }
.showcase-item-text strong { display: block; color: #fff; font-size: .88rem; margin-bottom: 1px; }
.showcase-item-text span { color: rgba(255,255,255,.55); font-size: .8rem; }
.showcase-visual { display: flex; justify-content: center; }
.showcase-card { width: 100%; max-width: 320px; border-radius: var(--radius-lg); overflow: hidden; box-shadow: 0 24px 60px rgba(0,0,0,.4); background: #fff; transform: rotate(-2deg); transition: transform .4s var(--ease); }
.showcase-card:hover { transform: rotate(0deg) scale(1.02); }
.showcase-card img { width: 100%; aspect-ratio: 1/1; object-fit: cover; }
@media (min-width: 900px) { .showcase-inner { grid-template-columns: 1.1fr .9fr; } }

/* ── Why choose ── */
.why-grid { display: grid; grid-template-columns: 1fr 1fr; gap: .7rem; }
.why-item { border: 1px solid var(--line); border-radius: 10px; padding: .95rem; text-align: center; background: var(--bg-alt); font-size: .84rem; font-weight: 700; color: var(--p-800); }
@media (min-width: 768px) { .why-grid { grid-template-columns: repeat(4,1fr); } }

/* ── Usage ── */
.usage-card { border: 1px solid var(--p-100); background: var(--p-50); border-radius: var(--radius-lg); padding: 1.6rem; }
.usage-card h3 { font-family: var(--font-display); font-size: 1.05rem; font-weight: 700; margin: 0 0 .8rem; color: var(--p-800); }
.usage-card p { font-size: .92rem; color: #374151; margin: 0 0 .8rem; line-height: 1.75; }
.usage-list { list-style: none; padding: 0; margin: 0; display: grid; gap: .55rem; }
.usage-list li { display: flex; gap: .55rem; font-size: .88rem; color: #374151; }
.usage-list li::before { content: '✓'; color: var(--p-600); font-weight: 800; flex-shrink: 0; }

/* ── Guarantee card ── */
.guarantee-wrap { background: linear-gradient(135deg, #1a1a1a 0%, {{ $c['800'] }} 100%); border-radius: var(--radius-lg); padding: 40px 24px; display: flex; flex-direction: column; align-items: center; text-align: center; gap: 16px; }
.guarantee-icon { width: 64px; height: 64px; border-radius: 50%; background: rgba(255,255,255,.1); border: 1px solid rgba(255,255,255,.25); display: flex; align-items: center; justify-content: center; font-size: 1.8rem; }
.guarantee-wrap h3 { font-family: var(--font-display); color: #fff; font-size: 1.2rem; font-weight: 700; }
.guarantee-wrap p { color: rgba(255,255,255,.65); font-size: .9rem; max-width: 480px; line-height: 1.75; }

/* ── Testimonials ── */
.testimonials-grid { display: grid; grid-template-columns: 1fr; gap: 18px; }
.testimonial-card { background: #fff; border: 1px solid var(--line); border-radius: var(--radius-lg); padding: 26px 22px; transition: all .3s var(--ease); }
.testimonial-card:hover { transform: translateY(-3px); box-shadow: var(--shadow-md); }
.testi-quote { font-size: 2.2rem; color: var(--p-600); opacity: .2; font-family: Georgia, serif; line-height: 1; margin-bottom: 6px; }
.testi-text { font-size: .89rem; color: var(--ink); line-height: 1.75; margin-bottom: 18px; font-style: italic; }
.testi-author { display: flex; align-items: center; gap: 12px; }
.testi-avatar { width: 42px; height: 42px; border-radius: 50%; background: var(--p-50); display: flex; align-items: center; justify-content: center; font-size: 1.15rem; flex-shrink: 0; border: 2px solid var(--p-100); }
.testi-name { font-weight: 700; font-size: .88rem; }
.testi-role { font-size: .76rem; color: var(--muted); }
.testi-stars { color: #f59e0b; font-size: .78rem; margin-top: 2px; }
@media (min-width: 640px) { .testimonials-grid { grid-template-columns: repeat(3,1fr); } }

/* ── FAQ ── */
.faq-list { display: flex; flex-direction: column; gap: 10px; max-width: 800px; margin: 0 auto; }
.faq-item { border: 1px solid var(--line); border-radius: var(--radius-lg); background: #fff; overflow: hidden; transition: box-shadow .3s var(--ease); }
.faq-item.open { box-shadow: var(--shadow-md); border-color: var(--p-100); }
.faq-question { width: 100%; background: none; border: none; cursor: pointer; padding: 18px 22px; text-align: left; display: flex; align-items: center; justify-content: space-between; gap: 14px; font-size: .92rem; font-weight: 600; color: var(--ink); font-family: var(--font-body); }
.faq-icon { width: 26px; height: 26px; background: var(--bg-alt); border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0; transition: all .3s var(--ease); color: var(--p-600); font-size: 1.05rem; font-weight: 700; }
.faq-item.open .faq-icon { background: var(--p-600); color: #fff; transform: rotate(45deg); }
.faq-answer { max-height: 0; overflow: hidden; transition: max-height .4s var(--ease); font-size: .88rem; color: var(--muted); line-height: 1.75; }
.faq-answer-inner { padding: 0 22px 18px; }
.faq-item.open .faq-answer { max-height: 300px; }

/* ── Order form ── */
.order-container { background: #fff; border: 1px solid var(--line); border-radius: var(--radius-lg); padding: 24px 16px; box-shadow: var(--shadow-md); }
.order-grid { display: grid; grid-template-columns: 1fr; gap: 20px; }
.order-col { background: var(--bg-alt); border: 1px solid var(--line); border-radius: 12px; padding: 20px; }
.order-col h3 { font-family: var(--font-display); font-size: .95rem; font-weight: 700; color: var(--p-700); margin: 0 0 1rem; padding-bottom: .65rem; border-bottom: 1px solid var(--line); }
form#orderForm { display: flex; flex-direction: column; gap: 0; }
.field-group { margin-bottom: 16px; }
label.field-label { font-size: .82rem; font-weight: 700; color: #374151; display: block; margin-bottom: .4rem; }
label.field-label .opt { font-weight: 400; color: #9ca3af; }
input, textarea, select {
  padding: .82rem 1rem; border: 1.5px solid var(--line); border-radius: var(--radius);
  font-size: .95rem; width: 100%; font-family: inherit; background: #fff;
}
input:focus, textarea:focus, select:focus { outline: none; border-color: var(--p-500); box-shadow: 0 0 0 3px var(--p-50); }
textarea { resize: vertical; min-height: 68px; }
.field-row { display: grid; grid-template-columns: 1fr 1fr; gap: .8rem; }
.phone-note { font-size: .78rem; color: #B45309; font-weight: 600; margin-top: .4rem; }

.zone-grid { display: grid; grid-template-columns: 1fr 1fr; gap: .5rem; margin-top: .4rem; }
.zone-pill { border: 1.5px solid var(--line); border-radius: 10px; padding: .65rem .75rem; cursor: pointer; font-size: .8rem; background: #fff; transition: all .2s; }
.zone-pill input { display: none; }
.zone-pill.active { border-color: var(--p-600); background: var(--p-50); }
.zone-pill .zn { font-weight: 700; color: #374151; }
.zone-pill .zc { font-size: .72rem; color: var(--muted); margin-top: .1rem; }

.qty-box { display: flex; align-items: center; justify-content: space-between; background: #fff; border: 1.5px solid var(--line); border-radius: var(--radius); padding: .65rem .9rem; }
.qty-box span { font-weight: 700; font-size: .9rem; color: #374151; }
.qty-controls { display: flex; align-items: center; gap: .8rem; }
.qty-controls button { width: 32px; height: 32px; border-radius: 6px; border: none; background: var(--p-600); color: #fff; font-size: 1.1rem; font-weight: 800; cursor: pointer; line-height: 1; }
.qty-controls input { width: 44px; text-align: center; padding: .4rem; border: none; background: transparent; font-weight: 700; margin: 0; }

.total-lines { display: flex; flex-direction: column; gap: .45rem; font-size: .88rem; margin-top: 1rem; }
.total-lines .row2 { display: flex; justify-content: space-between; color: var(--muted); }
.total-lines .row2.grand { border-top: 1px dashed var(--p-100); margin-top: .3rem; padding-top: .65rem; font-weight: 800; color: var(--p-800); font-size: 1.05rem; }
.total-lines .amount { color: var(--p-700); font-weight: 800; }

button[type=submit] { width: 100%; padding: 1.05rem; background: var(--p-600); color: #fff; border: none; border-radius: var(--radius); font-weight: 800; font-size: 1rem; cursor: pointer; margin-top: 1rem; transition: all .3s var(--ease); }
button[type=submit]:hover { background: var(--p-700); }
button[type=submit]:disabled { opacity: .6; }
.cod-note { text-align: center; font-size: .8rem; color: var(--muted); margin-top: .6rem; }
.error { color: #dc2626; font-size: .85rem; margin-top: .5rem; }

.trust-strip { display: flex; justify-content: space-around; flex-wrap: wrap; gap: .5rem 1rem; margin-top: 1.4rem; padding: 1.1rem; background: var(--bg-alt); border: 1px solid var(--line); border-radius: 12px; }
.trust-strip .item { text-align: center; font-size: .78rem; font-weight: 700; color: var(--p-800); }
.trust-strip .emoji { font-size: 1.35rem; display: block; }

@media (min-width: 900px) {
  .order-container { padding: 40px; }
  .order-grid { grid-template-columns: 1.1fr .9fr; }
  .field-row { grid-template-columns: 1fr 1fr; }
  .zone-grid { grid-template-columns: repeat(3,1fr); }
}

/* ── Footer ── */
.foot { background: #1a1a1a; color: #aaa; padding: 40px 20px 26px; }
.foot-inner { max-width: 1140px; margin: 0 auto; }
.foot-brand { font-family: var(--font-display); color: #fff; font-size: 1.15rem; font-weight: 700; margin-bottom: 8px; }
.foot-links { display: flex; flex-wrap: wrap; gap: 16px; font-size: .82rem; margin: 14px 0; }
.foot-links a:hover { color: #fff; }
.foot-bottom { border-top: 1px solid rgba(255,255,255,.1); margin-top: 20px; padding-top: 16px; font-size: .76rem; color: #555; display: flex; justify-content: space-between; flex-wrap: wrap; gap: 8px; }

/* ── Sticky order pill — floating, centered, rounded ── */
.sticky-cta-bar {
  position: fixed; left: 50%; bottom: 18px; transform: translateX(-50%);
  z-index: 300; width: max-content; max-width: calc(100% - 32px);
  background: rgba(255,255,255,.97); backdrop-filter: blur(14px);
  border: 1px solid var(--line); border-radius: 100px;
  box-shadow: 0 10px 30px rgba(0,0,0,.14);
  padding: .5rem .5rem .5rem 1.1rem;
  display: flex; align-items: center; gap: .85rem;
  transition: opacity .25s var(--ease), transform .25s var(--ease);
}
.sticky-cta-bar .info { flex: 0 1 auto; min-width: 0; }
.sticky-cta-bar .info .p { font-weight: 800; color: var(--p-600); font-size: .98rem; line-height: 1.1; white-space: nowrap; }
.sticky-cta-bar .info .l { font-size: .66rem; color: #9ca3af; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 140px; }
.sticky-cta-bar button {
  flex-shrink: 0; background: var(--p-600); color: #fff; border: none;
  border-radius: 100px; padding: .75rem 1.4rem; font-weight: 800; font-size: .88rem;
  white-space: nowrap; cursor: pointer; transition: background .2s, transform .2s;
}
.sticky-cta-bar button:hover { background: var(--p-700); transform: translateY(-1px); }
@media (max-width: 380px) {
  .sticky-cta-bar { padding: .45rem .45rem .45rem .9rem; gap: .6rem; }
  .sticky-cta-bar .info .l { max-width: 90px; }
  .sticky-cta-bar button { padding: .7rem 1.1rem; font-size: .82rem; }
}

/* ── WhatsApp floating button ── */
.wa-float {
  position: fixed; bottom: 90px; right: 16px; z-index: 290;
  display: flex; align-items: center; gap: 8px;
  background: #25d366; color: #fff; padding: 11px 16px; border-radius: 50px;
  box-shadow: 0 6px 20px rgba(37,211,102,.4); font-weight: 700; font-size: .84rem;
  transition: all .3s var(--ease); animation: wa-bounce 3s ease-in-out infinite;
}
.wa-float:hover { transform: scale(1.05) translateY(-2px); }
@keyframes wa-bounce { 0%,100% { transform: translateY(0); } 50% { transform: translateY(-4px); } }
@media (max-width: 480px) { .wa-float-text { display: none; } .wa-float { bottom: 84px; padding: 11px; } }

@media (min-width: 900px) {
  .sticky-cta-bar { padding: .8rem 1.5rem; }
}
</style>
</head>
<body>

<div class="topbar">🚚 সারাদেশে হোম ডেলিভারি &nbsp;•&nbsp; 💵 ক্যাশ অন ডেলিভারি &nbsp;•&nbsp; ↩️ ইজি রিটার্ন</div>

<div class="nav-wrapper" id="navbar">
  <nav class="nav">
    <a href="/" class="nav-logo" style="display:flex;align-items:center;gap:10px;">
      @if($storeLogo)
        <img src="{{ $storeLogo }}" alt="{{ $storeName }}">
      @else
        <span class="nav-logo-text">{{ $storeName }}</span>
      @endif
    </a>
    @if($whatsappDigits)
    <a href="https://wa.me/{{ $whatsappDigits }}" target="_blank" rel="noopener" class="wa-btn">
      <svg viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347M12.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448c6.554 0 11.89-5.335 11.893-11.893A11.821 11.821 0 0012.05 0z"/></svg>
      <span>হোয়াটসঅ্যাপে কথা বলুন</span>
    </a>
    @endif
  </nav>
</div>

{{-- ══ HERO ══ --}}
<section class="hero">
  <div class="container">
    <div class="hero-eyebrow">প্রিমিয়াম ওয়েলনেস সাপ্লিমেন্ট</div>
    <h1 class="hero-headline">ভেতর থেকে সুন্দর, ভেতর থেকে হালকা — <em>কোলাজেন মিক্স বিটরুট জুস</em></h1>
    <p class="hero-sub">প্রতিদিনের ব্যস্ততায় নিজেকে অবহেলা করছেন? মাত্র এক চামচ কোলাজেন বিটরুট জুস যোগ করুন সকালের রুটিনে — ওজন নিয়ন্ত্রণ, উজ্জ্বল ত্বক আর প্রাণবন্ত এনার্জির পথে প্রথম পদক্ষেপ।</p>

    <div class="gallery-carousel" id="galleryCarousel">
      <div class="gallery-track" id="galleryTrack">
        @forelse($images as $img)
          <div class="gallery-slide"><img src="{{ $img }}" alt="{{ $product->name }}" loading="lazy"></div>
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

    <div class="price-badges">
      <div class="price-badge">
        <div class="badge-label">এখনকার দাম</div>
        <div class="badge-amount">৳{{ number_format($price, 0) }}</div>
      </div>
      @if($original && $original > $price)
      <div class="price-badge">
        <div class="badge-label">আগের দাম</div>
        <div class="badge-amount old">৳{{ number_format($original, 0) }}</div>
      </div>
      @endif
    </div>

    <button type="button" class="hero-cta" onclick="scrollToOrder()">
      এখনই অর্ডার করুন
      <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
    </button>
  </div>
</section>

{{-- ══ STATS BAR ══ --}}
<div class="stats-bar">
  <div class="stats-bar-inner">
    <div class="stat-item"><div class="stat-val">৫,০০০+</div><div class="stat-lbl">সন্তুষ্ট কাস্টমার</div></div>
    <div class="stat-item"><div class="stat-val">৪.৮ ★</div><div class="stat-lbl">গড় রেটিং</div></div>
    <div class="stat-item"><div class="stat-val">১০০%</div><div class="stat-lbl">অরিজিনাল প্রোডাক্ট</div></div>
    <div class="stat-item"><div class="stat-val">২৪ঘ.</div><div class="stat-lbl">দ্রুত ডেলিভারি</div></div>
  </div>
</div>

{{-- ══ BENEFITS ══ --}}
<section class="section">
  <div class="container">
    <div class="section-head reveal">
      <div class="section-label" style="justify-content:center;">কেন এই জুস</div>
      <h2 class="section-title">যা যা পাচ্ছেন প্রতিদিনের এক চুমুকে</h2>
      <p class="section-sub">শুধু একটি পানীয় নয় — আপনার সুস্থতার যাত্রায় একজন বিশ্বস্ত সঙ্গী।</p>
    </div>
    <div class="benefits-grid reveal">
      <div class="benefit-card"><div class="benefit-icon">⚖️</div><div class="benefit-title">ওজন নিয়ন্ত্রণে সহায়ক</div><div class="benefit-desc">প্রতিদিনের রুটিনে যোগ করুন, দেখুন সুস্থ পরিবর্তন।</div></div>
      <div class="benefit-card"><div class="benefit-icon">✨</div><div class="benefit-title">প্রাকৃতিক ত্বকের উজ্জ্বলতা</div><div class="benefit-desc">কোলাজেন সাপোর্ট আপনার ত্বককে দেয় স্বাভাবিক গ্লো।</div></div>
      <div class="benefit-card"><div class="benefit-icon">⚡</div><div class="benefit-title">সারাদিনের এনার্জি</div><div class="benefit-desc">বিটরুটের প্রাকৃতিক পুষ্টিতে থাকুন সতেজ ও কর্মক্ষম।</div></div>
      <div class="benefit-card"><div class="benefit-icon">🌿</div><div class="benefit-title">১০০% ন্যাচারাল ফর্মুলা</div><div class="benefit-desc">কোনো ক্ষতিকর কেমিক্যাল নেই, শুধু প্রকৃতির শক্তি।</div></div>
      <div class="benefit-card"><div class="benefit-icon">👫</div><div class="benefit-title">নারী-পুরুষ উভয়ের জন্য</div><div class="benefit-desc">বয়স বা লিঙ্গ নির্বিশেষে সবার জন্য উপযোগী।</div></div>
      <div class="benefit-card"><div class="benefit-icon">☕</div><div class="benefit-title">সহজ দৈনিক ব্যবহার</div><div class="benefit-desc">মাত্র ৩০ সেকেন্ডে তৈরি করুন, ঝামেলাহীন রুটিন।</div></div>
    </div>
  </div>
</section>

{{-- ══ SHOWCASE BANNER ══ --}}
<section class="showcase-banner">
  <div class="showcase-inner">
    <div class="reveal">
      <div class="showcase-eyebrow">✅ কেন বিশ্বাস করবেন</div>
      <h2 class="showcase-heading">কোলাজেন + বিটরুট — <span>একসাথে দ্বিগুণ শক্তি</span></h2>
      <p class="showcase-desc">প্রতিটি প্যাকেটে থাকছে প্রিমিয়াম মানের কোলাজেন ও বিটরুট নির্যাসের সঠিক মিশ্রণ, যা আপনার প্রতিদিনের ওয়েলনেস রুটিনে যোগ করে বাড়তি ভরসা।</p>
      <div class="showcase-list">
        <div class="showcase-item"><div class="showcase-item-icon">✔</div><div class="showcase-item-text"><strong>প্রিমিয়াম কোয়ালিটি উপাদান</strong><span>যাচাইকৃত ও নিরাপদ ফর্মুলা</span></div></div>
        <div class="showcase-item"><div class="showcase-item-icon">✔</div><div class="showcase-item-text"><strong>সহজে তৈরি ও ব্যবহারযোগ্য</strong><span>মাত্র ৩০ সেকেন্ডেই প্রস্তুত</span></div></div>
        <div class="showcase-item"><div class="showcase-item-icon">✔</div><div class="showcase-item-text"><strong>ব্যস্ত জীবনের উপযোগী</strong><span>প্রতিদিনের রুটিনে সহজে মানিয়ে যায়</span></div></div>
        <div class="showcase-item"><div class="showcase-item-icon">✔</div><div class="showcase-item-text"><strong>১০০% অরিজিনাল গ্যারান্টি</strong><span>ইউনিক কোড দিয়ে যাচাই করুন</span></div></div>
      </div>
    </div>
    <div class="showcase-visual reveal">
      <div class="showcase-card">
        @if($product->getFirstMediaUrl('images'))
          <img src="{{ $product->getFirstMediaUrl('images') }}" alt="{{ $product->name }}">
        @endif
      </div>
    </div>
  </div>
</section>

{{-- ══ VIDEO ══ --}}
<section class="section">
  <div class="container" style="max-width:780px;">
    <div class="section-head reveal">
      <div class="section-label" style="justify-content:center;">ভিডিওতে দেখুন</div>
      <h2 class="section-title">কোলাজেন মিক্স বিটরুট জুস সম্পর্কে জানুন</h2>
      <p class="section-sub">প্রোডাক্ট, উপকারিতা ও ব্যবহারবিধি সংক্ষিপ্ত ভিডিওতে দেখে নিন।</p>
    </div>
    <div class="video-wrap reveal">
      {{-- Hardcoded — no admin field for this. To change the video, replace
           the ID below (the part after "youtu.be/" or "v=" in the YouTube URL). --}}
      <iframe
        src="https://www.youtube.com/embed/1RReeU_4NeQ"
        title="কোলাজেন মিক্স বিটরুট জুস"
        loading="lazy"
        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
        allowfullscreen></iframe>
    </div>
  </div>
</section>

{{-- ══ WHO CAN USE ══ --}}
<section class="section">
  <div class="container" style="max-width:900px;">
    <div class="section-head reveal">
      <div class="section-label" style="justify-content:center;">কাদের জন্য</div>
      <h2 class="section-title">কারা ব্যবহার করতে পারবেন</h2>
    </div>
    <div class="why-grid reveal">
      <div class="why-item">👩 প্রাপ্তবয়স্ক নারী</div>
      <div class="why-item">👨 প্রাপ্তবয়স্ক পুরুষ</div>
      <div class="why-item">🏋️ ফিটনেস সচেতন ব্যক্তি</div>
      <div class="why-item">✨ ত্বকের যত্নে সচেতন</div>
    </div>
  </div>
</section>

{{-- ══ USAGE ══ --}}
<section class="section section-alt">
  <div class="container" style="max-width:760px;">
    <div class="section-head reveal">
      <div class="section-label" style="justify-content:center;">ব্যবহার বিধি</div>
      <h2 class="section-title">কীভাবে খাবেন</h2>
    </div>
    <div class="usage-card reveal">
      <h3>📋 প্রতিদিনের রুটিন</h3>
      <p>সকালে নাস্তা করার ৩০ মিনিট আগে ২০০ মি.লি কুসুম গরম পানিতে ১ চা চামচ কোলাজেন বিটরুট জুস পাউডার ভালোভাবে মিশিয়ে পান করুন।</p>
      <h3 style="margin-top:1.3rem;">✅ সেরা ফলাফলের জন্য</h3>
      <ul class="usage-list">
        <li>চিনি ও অতিরিক্ত মিষ্টি জাতীয় খাবার পরিহার করুন</li>
        <li>তেল ও চর্বিযুক্ত খাবার এড়িয়ে চলুন</li>
        <li>প্রতিদিন হালকা ব্যায়াম করুন</li>
        <li>পর্যাপ্ত পানি পান করুন</li>
        <li>নিয়মিত ও পর্যাপ্ত ঘুম নিশ্চিত করুন</li>
      </ul>
    </div>
  </div>
</section>

{{-- ══ GUARANTEE ══ --}}
<section class="section">
  <div class="container" style="max-width:760px;">
    <div class="guarantee-wrap reveal">
      <div class="guarantee-icon">🛡️</div>
      <h3>অরিজিনালিটি গ্যারান্টি</h3>
      <p>প্রতিটি পণ্যের প্যাকেটে রয়েছে একটি ইউনিক ৮-ডিজিটের কোড। অর্ডার হাতে পাওয়ার পর যাচাই করে নিশ্চিত হন আপনার পণ্য সম্পূর্ণ অরিজিনাল।</p>
    </div>
  </div>
</section>

{{-- ══ TESTIMONIALS ══ --}}
<section class="section section-alt">
  <div class="container">
    <div class="section-head reveal">
      <div class="section-label" style="justify-content:center;">কাস্টমার রিভিউ</div>
      <h2 class="section-title">আমাদের কাস্টমাররা কী বলেন</h2>
      <p class="section-sub">৫,০০০+ কাস্টমার আজ কোলাজেন মিক্স বিটরুট জুসকে তাদের ডেইলি রুটিনে যুক্ত করেছেন।</p>
    </div>
    <div class="testimonials-grid reveal">
      <div class="testimonial-card">
        <div class="testi-quote">"</div>
        <p class="testi-text">নিয়মিত খাওয়ার কয়েক সপ্তাহের মধ্যেই শরীরে হালকা অনুভূতি পেয়েছি। সকালের রুটিনে যোগ করাটা একদম সহজ।</p>
        <div class="testi-author"><div class="testi-avatar">👩</div><div><div class="testi-name">নুসরাত জাহান</div><div class="testi-role">ঢাকা</div><div class="testi-stars">★★★★★</div></div></div>
      </div>
      <div class="testimonial-card">
        <div class="testi-quote">"</div>
        <p class="testi-text">টেস্ট ভালো, তৈরি করাও সহজ। প্যাকেজিং প্রিমিয়াম মনে হয়েছে এবং প্রোডাক্ট কোড দিয়ে অরিজিনালিটি যাচাই করতে পেরেছি।</p>
        <div class="testi-author"><div class="testi-avatar">👨</div><div><div class="testi-name">রাকিবুল হাসান</div><div class="testi-role">চট্টগ্রাম</div><div class="testi-stars">★★★★★</div></div></div>
      </div>
      <div class="testimonial-card">
        <div class="testi-quote">"</div>
        <p class="testi-text">ডেলিভারি দ্রুত ছিল এবং ক্যাশ অন ডেলিভারিতে নিশ্চিন্তে অর্ডার করতে পেরেছি। প্যাকেজিং যত্নসহকারে করা ছিল।</p>
        <div class="testi-author"><div class="testi-avatar">👩</div><div><div class="testi-name">সুমাইয়া আক্তার</div><div class="testi-role">সিলেট</div><div class="testi-stars">★★★★★</div></div></div>
      </div>
    </div>
  </div>
</section>

{{-- ══ FAQ ══ --}}
<section class="section">
  <div class="container">
    <div class="section-head reveal">
      <div class="section-label" style="justify-content:center;">সাধারণ জিজ্ঞাসা</div>
      <h2 class="section-title">আপনার প্রশ্নের উত্তর</h2>
    </div>
    <div class="faq-list reveal">
      <div class="faq-item open">
        <button class="faq-question" onclick="toggleFaq(this)">কোলাজেন মিক্স বিটরুট জুস কিভাবে খেতে হয়?<span class="faq-icon">+</span></button>
        <div class="faq-answer"><div class="faq-answer-inner">সকালে নাস্তা করার ৩০ মিনিট আগে ২০০ মি.লি কুসুম গরম পানিতে ১ চা চামচ পাউডার মিশিয়ে পান করুন।</div></div>
      </div>
      <div class="faq-item">
        <button class="faq-question" onclick="toggleFaq(this)">ফলাফল পেতে কতদিন ব্যবহার করতে হবে?<span class="faq-icon">+</span></button>
        <div class="faq-answer"><div class="faq-answer-inner">নিয়মিত ও সঠিকভাবে ব্যবহারে সাধারণত কয়েক সপ্তাহের মধ্যে পরিবর্তন লক্ষ্য করা যায়। ফলাফল ব্যক্তিভেদে ভিন্ন হতে পারে এবং balanced diet ও exercise-এর সাথে সেরা ফল পাওয়া যায়।</div></div>
      </div>
      <div class="faq-item">
        <button class="faq-question" onclick="toggleFaq(this)">এটি কি নারী ও পুরুষ উভয়েই ব্যবহার করতে পারবেন?<span class="faq-icon">+</span></button>
        <div class="faq-answer"><div class="faq-answer-inner">হ্যাঁ, এই সাপ্লিমেন্টটি প্রাপ্তবয়স্ক নারী ও পুরুষ উভয়ের জন্যই উপযোগী।</div></div>
      </div>
      <div class="faq-item">
        <button class="faq-question" onclick="toggleFaq(this)">ব্যবহারের সময় কোন বিষয়গুলো এড়িয়ে চলা উচিত?<span class="faq-icon">+</span></button>
        <div class="faq-answer"><div class="faq-answer-inner">চিনি, অতিরিক্ত মিষ্টি এবং তেল-চর্বি জাতীয় খাবার এড়িয়ে চললে ভালো ফলাফল পাওয়া যায়।</div></div>
      </div>
      <div class="faq-item">
        <button class="faq-question" onclick="toggleFaq(this)">পণ্যটি অরিজিনাল কিনা কীভাবে যাচাই করব?<span class="faq-icon">+</span></button>
        <div class="faq-answer"><div class="faq-answer-inner">প্যাকেটে থাকা ইউনিক ৮-ডিজিট কোড দিয়ে সহজেই যাচাই করে নিতে পারবেন।</div></div>
      </div>
    </div>
  </div>
</section>

{{-- ══ ORDER FORM ══ --}}
<section class="section section-alt" id="order">
  <div class="container">
    <div class="section-head reveal">
      <div class="section-label" style="justify-content:center;">অর্ডার করুন</div>
      <h2 class="section-title">এখনই অর্ডার করুন</h2>
      <p class="section-sub">নিচের ফর্মটি পূরণ করুন — আমাদের প্রতিনিধি কল করে অর্ডার নিশ্চিত করবেন।</p>
    </div>

    <div class="order-container reveal">
      <form id="orderForm" novalidate>
        {{-- Honeypot --}}
        <div style="position:absolute; left:-9999px;" aria-hidden="true">
          <input type="text" name="hp_website" tabindex="-1" autocomplete="off">
        </div>

        <div class="order-grid">
          <div class="order-col">
            <h3>ব্যক্তিগত ও ডেলিভারি তথ্য</h3>

            <div class="field-group">
              <label class="field-label">আপনার নাম <span style="color:var(--p-600);">*</span></label>
              <input type="text" name="name" placeholder="যেমন: রহিম উদ্দিন" required>
            </div>

            @if($fieldPhoneVisible)
            <div class="field-group">
              <label class="field-label">মোবাইল নম্বর @if($fieldPhoneRequired)<span style="color:var(--p-600);">*</span>@else<span class="opt">(ঐচ্ছিক)</span>@endif</label>
              <input type="tel" name="phone" placeholder="01XXXXXXXXX" @if($fieldPhoneRequired) required @endif pattern="[0-9+ ]{10,15}">
              <p class="phone-note">📞 আপনার অর্ডার নিশ্চিত করতে আমরা কল করব। সঠিক নম্বর দিন।</p>
            </div>
            @endif

            @if($fieldEmailVisible)
            <div class="field-group">
              <label class="field-label">ইমেইল @if($fieldEmailRequired)<span style="color:var(--p-600);">*</span>@else<span class="opt">(ঐচ্ছিক)</span>@endif</label>
              <input type="email" name="email" placeholder="you@example.com" @if($fieldEmailRequired) required @endif>
            </div>
            @endif

            @if($fieldAddressVisible)
            <div class="field-group">
              <label class="field-label">বিস্তারিত ঠিকানা @if($fieldAddressRequired)<span style="color:var(--p-600);">*</span>@else<span class="opt">(ঐচ্ছিক)</span>@endif</label>
              <textarea name="address" placeholder="বাড়ি নং, রোড, এলাকা...উপজেলা, জেলা" @if($fieldAddressRequired) required @endif></textarea>
            </div>
            @endif

            <div class="field-row">
              @if($fieldCityVisible)
              <div class="field-group">
                <label class="field-label">জেলা @if($fieldCityRequired)<span style="color:var(--p-600);">*</span>@else<span class="opt">(ঐচ্ছিক)</span>@endif</label>
                <input type="text" name="city" placeholder="যেমনঃ ঢাকা" @if($fieldCityRequired) required @endif>
              </div>
              @endif
              @if($fieldPostalVisible)
              <div class="field-group">
                <label class="field-label">থানা @if($fieldPostalRequired)<span style="color:var(--p-600);">*</span>@else<span class="opt">(ঐচ্ছিক)</span>@endif</label>
                <input type="text" name="thana" placeholder="যেমনঃ ধানমন্ডি" @if($fieldPostalRequired) required @endif>
              </div>
              @endif
            </div>

            @if($fieldZoneVisible && $zones->isNotEmpty())
            <div class="field-group">
              <label class="field-label">ডেলিভারি এলাকা @if($fieldZoneRequired)<span style="color:var(--p-600);">*</span>@else<span class="opt">(ঐচ্ছিক)</span>@endif</label>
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
              <span>পরিমাণ</span>
              <div class="qty-controls">
                <button type="button" onclick="changeQty(-1)">−</button>
                <input type="number" name="quantity" id="qtyInput" value="1" min="1" readonly>
                <button type="button" onclick="changeQty(1)">+</button>
              </div>
            </div>

            <div class="total-lines">
              <div class="row2"><span>সাব-টোটাল</span><span class="amount" id="subtotalAmount">৳{{ number_format($price, 0) }}</span></div>
              <div class="row2"><span>ডেলিভারি চার্জ</span><span class="amount" id="shippingAmount">৳0</span></div>
              <div class="row2 grand"><span>সর্বমোট</span><span class="amount" id="totalAmount">৳{{ number_format($price, 0) }}</span></div>
            </div>

            <p class="error" id="errorMsg" style="display:none"></p>
            <button type="submit" id="submitBtn">অর্ডার কনফার্ম করুন</button>
            <p class="cod-note">✅ কোনো অগ্রিম পেমেন্ট নয় — পণ্য হাতে পেয়ে টাকা দিন</p>
          </div>
        </div>
      </form>

      <div class="trust-strip">
        <div class="item"><span class="emoji">🔒</span>নিরাপদ অর্ডার</div>
        <div class="item"><span class="emoji">⭐</span>বিশ্বস্ত সেলার</div>
        <div class="item"><span class="emoji">📦</span>দ্রুত ডেলিভারি</div>
      </div>
    </div>
  </div>
</section>

{{-- ══ FOOTER ══ --}}
<footer class="foot">
  <div class="foot-inner">
    <div class="foot-brand">{{ $storeName }}</div>
    <div class="foot-links">
      @if($whatsappDigits)<a href="https://wa.me/{{ $whatsappDigits }}" target="_blank" rel="noopener">💬 হোয়াটসঅ্যাপ</a>@endif
      <a href="#order">✦ এখনই অর্ডার করুন</a>
    </div>
    <div class="foot-bottom">
      <span>© {{ date('Y') }} {{ $storeName }} — সকল স্বত্ব সংরক্ষিত</span>
    </div>
  </div>
</footer>

{{-- ══ STICKY ORDER BAR ══ --}}
<div class="sticky-cta-bar" id="stickyBar" style="opacity:0; transform:translateX(-50%) translateY(20px); pointer-events:none;">
  <div class="info">
    <div class="p">৳{{ number_format($price, 0) }}</div>
    <div class="l">কোলাজেন মিক্স বিটরুট জুস</div>
  </div>
  <button type="button" onclick="scrollToOrder()">অর্ডার করুন</button>
</div>

{{-- ══ WHATSAPP FLOAT ══ --}}
@if($whatsappDigits)
<a href="https://wa.me/{{ $whatsappDigits }}" target="_blank" rel="noopener" class="wa-float">
  <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 0 1-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 0 1 2.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0 0 12.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 0 0 5.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 0 0-3.48-8.413z"/></svg>
  <span class="wa-float-text">হোয়াটসঅ্যাপে জিজ্ঞেস করুন</span>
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

// ── Sticky bar: hide while the order form itself is on screen ──
const stickyBar = document.getElementById('stickyBar');
const orderSection = document.getElementById('order');
function checkSticky() {
  const r = orderSection.getBoundingClientRect();
  const nearForm = r.top < window.innerHeight * 0.6 && r.bottom > 0;
  const show = window.scrollY > 200 && !nearForm;
  stickyBar.style.opacity = show ? '1' : '0';
  stickyBar.style.transform = show
    ? 'translateX(-50%) translateY(0)'
    : 'translateX(-50%) translateY(20px)';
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
// This is the real buy-intent moment on a single-product landing page.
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

  fetch('{{ route('collagen.add-to-cart') }}', {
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
  setTimeout(() => document.querySelector('input[name=name]')?.focus(), 400);
  fireAddToCart();
}

// ── Facebook Pixel: InitiateCheckout (fires once, on first keystroke in the
// order form) — a stronger checkout-intent signal than just scrolling the
// form into view, since it means the person actually started filling it in.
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

  fetch('{{ route('collagen.initiate-checkout') }}', {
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
    ttqTrack('Contact', { content_name: 'WhatsApp — Collagen' });
    if (typeof fbq !== 'undefined') {
      fbq('track', 'Contact', { content_name: 'WhatsApp — কোলাজেন মিক্স বিটরুট জুস' });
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

    fetch('{{ route('collagen.autosave') }}', {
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
// (fireInitiateCheckout is registered separately above with { once: true })

let currentEventId = null;

async function submitOrder(customerChoice) {
    const btn = document.getElementById('submitBtn');
    const errorMsg = document.getElementById('errorMsg');
    btn.disabled = true;
    btn.textContent = 'অপেক্ষা করুন...';
    errorMsg.innerHTML = '';
    errorMsg.style.display = 'none';

    // Reuse the same event_id across a conflict-retry so Meta still
    // dedupes correctly once the order is actually placed.
    if (!currentEventId) {
        currentEventId = (self.crypto?.randomUUID) ? crypto.randomUUID() : (Date.now() + '-' + Math.random());
    }

    const formData = new FormData(document.getElementById('orderForm'));
    const payload = Object.fromEntries(formData);
    payload.event_id = currentEventId;
    if (customerChoice) payload.customer_choice = customerChoice;

    try {
        const res = await fetch('{{ route('collagen.order') }}', {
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

        // Purchase is NOT fired from the browser. It is sent server-side (CAPI)
        // only when an admin confirms the order.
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
            <p style="font-size:.85rem; color:#374151; margin-bottom:.6rem;">আপনার নম্বরের সাথে <strong>${maskedEmail}</strong> ইমেইলের একটি অ্যাকাউন্ট যুক্ত আছে। কীভাবে এগিয়ে যেতে চান?</p>
            <div style="display:flex; gap:.5rem; flex-wrap:wrap;">
                <button type="button" onclick="submitOrder('email')" style="flex:1; background:var(--p-600); color:#fff; border:none; border-radius:8px; padding:.6rem .8rem; font-weight:700; font-size:.8rem; cursor:pointer;">ঐ অ্যাকাউন্ট দিয়ে চালিয়ে যান</button>
                <button type="button" onclick="submitOrder('new')" style="flex:1; background:#fff; color:#374151; border:1.5px solid var(--line); border-radius:8px; padding:.6rem .8rem; font-weight:700; font-size:.8rem; cursor:pointer;">নতুন অ্যাকাউন্ট তৈরি করুন</button>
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
</body>
</html>
