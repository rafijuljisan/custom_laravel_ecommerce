{{-- resources/views/landing/show.blade.php --}}
<!DOCTYPE html>
<html lang="bn">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>{{ $product->meta_title ?: $product->name }}</title>
<meta name="description" content="{{ $product->meta_description ?: $product->short_description }}">
<meta name="robots" content="index, follow">
<meta property="og:title" content="{{ $product->name }}">
<meta property="og:description" content="{{ $product->short_description }}">
@if($product->getFirstMediaUrl('images'))
<meta property="og:image" content="{{ $product->getFirstMediaUrl('images') }}">
@endif
<link rel="icon" href="/favicon.ico">
<link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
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
    $storeName     = \App\Models\Setting::get('store_name', 'ShopBD');
    $storeLogoPath = \App\Models\Setting::get('store_logo');
    $storeLogo     = $storeLogoPath ? \Illuminate\Support\Facades\Storage::disk('public')->url($storeLogoPath) : null;
    $whatsapp      = \App\Models\Setting::get('whatsapp');
    $whatsappDigits = $whatsapp ? preg_replace('/[^0-9]/', '', $whatsapp) : null;
    $storePhone    = \App\Models\Setting::get('store_phone');

    $original = $product->discount_price ? $product->base_price : null;
    $price    = $product->effective_price;

    // ── Dynamic gallery (Spatie Media Library) ──
    $galleryImages = $product->getMedia('images');
    $primaryImage  = $galleryImages->first(fn($m) => $m->getCustomProperty('is_primary', false)) ?? $galleryImages->first();

    // ── Dynamic FAQs ──
    $faqs = $product->faqs()->orderBy('sort_order')->get();

    // ── Dynamic specs/attributes ──
    $specs = $product->attributes()->orderBy('sort_order')->get();

    // ── Checkout field toggles — shared with cart Checkout.php ──
    $fieldEmailVisible   = (bool)(int) \App\Models\Setting::get('checkout_email_visible', '1');
    $fieldEmailRequired  = (bool)(int) \App\Models\Setting::get('checkout_email_required', '1');
    $fieldAddressVisible = (bool)(int) \App\Models\Setting::get('checkout_address_visible', '1');
    $fieldCityVisible    = (bool)(int) \App\Models\Setting::get('checkout_city_visible', '1');
    $fieldCityRequired   = (bool)(int) \App\Models\Setting::get('checkout_city_required', '1');
    $fieldPostalVisible  = (bool)(int) \App\Models\Setting::get('checkout_postal_visible', '1');
    $fieldNotesVisible   = (bool)(int) \App\Models\Setting::get('checkout_notes_visible', '1');
@endphp
:root {
  --p-50: {{ $c['50'] }}; --p-100: {{ $c['100'] }}; --p-500: {{ $c['500'] }};
  --p-600: {{ $c['600'] }}; --p-700: {{ $c['700'] }}; --p-800: {{ $c['800'] }};
  --ink: #14151a; --muted: #6b7280; --line: #e5e7eb; --panel: #fafafa;
}
* { box-sizing: border-box; }
body {
  font-family: 'Hind Siliguri', system-ui, -apple-system, sans-serif;
  margin: 0; background: #fff; color: var(--ink); -webkit-font-smoothing: antialiased;
  line-height: 1.6;
}
a { text-decoration: none; color: inherit; }
img { max-width: 100%; display: block; }
.container { max-width: 1120px; margin: 0 auto; padding: 0 1.25rem; }

/* Header */
.topbar { background: var(--p-800); color: #fff; text-align: center; font-size: .82rem; font-weight: 600; padding: .55rem 1rem; }
.header {
  border-bottom: 1px solid var(--line); padding: .9rem 0; position: sticky; top: 0; background: #fff; z-index: 30;
}
.header .row { display: flex; align-items: center; justify-content: space-between; gap: .75rem; }
.brand { font-weight: 800; font-size: 1.05rem; color: var(--p-700); }
.header img { height: 28px; max-width: 120px; width: auto; object-fit: contain; display: block; }

@media (min-width: 640px) {
  .header img { height: 34px; max-width: 160px; }
}
.wa-btn {
  display: inline-flex; align-items: center; gap: .45rem; font-size: .85rem; font-weight: 700;
  color: #fff; background: #25D366; padding: .55rem 1rem; border-radius: 8px;
}
.wa-btn svg { width: 16px; height: 16px; fill: #fff; }

/* Hero */
.hero { padding: 3rem 0 1rem; text-align: center; }
.hero .eyebrow { color: var(--p-600); font-weight: 700; font-size: .85rem; margin-bottom: .6rem; letter-spacing: .02em; }
.hero h1 { font-size: 1.6rem; font-weight: 800; line-height: 1.4; margin: 0 auto .9rem; max-width: 640px; }
.hero .lede { color: var(--muted); font-size: .95rem; max-width: 560px; margin: 0 auto; }

/* Section shell — matches reference: bordered panel cards, no heavy shadow */
.section { padding: 2.5rem 0; border-top: 1px solid var(--line); }
.section-head { text-align: center; margin-bottom: 1.75rem; }
.section-head .tag { color: var(--p-600); font-weight: 700; font-size: .8rem; margin-bottom: .4rem; }
.section-head h2 { font-size: 1.3rem; font-weight: 800; margin: 0 0 .35rem; }
.section-head p { color: var(--muted); font-size: .9rem; margin: 0; }

/* Product panel */
.product-panel { display: grid; grid-template-columns: 1fr; gap: 2rem; }
.gallery-main {
  aspect-ratio: 1/1; border-radius: 14px; overflow: hidden; border: 1px solid var(--line); background: var(--panel);
}
.gallery-main img { width: 100%; height: 100%; object-fit: cover; }
.gallery-thumbs { display: grid; grid-template-columns: repeat(5, 1fr); gap: .55rem; margin-top: .65rem; }
.gallery-thumbs .thumb {
  aspect-ratio: 1/1; border-radius: 8px; overflow: hidden; border: 1.5px solid var(--line); cursor: pointer; background: var(--panel);
}
.gallery-thumbs .thumb.active { border-color: var(--p-600); }
.gallery-thumbs .thumb img { width: 100%; height: 100%; object-fit: cover; }

.product-info h1 { font-size: 1.45rem; font-weight: 800; margin: 0 0 .7rem; line-height: 1.4; }
.price-row { display: flex; align-items: baseline; gap: .65rem; margin-bottom: .5rem; }
.price { font-size: 1.9rem; font-weight: 800; color: var(--p-600); }
.price-old { font-size: 1.05rem; color: #9ca3af; text-decoration: line-through; }
.badge-discount {
  display: inline-block; background: #FEF2F2; color: #DC2626; border: 1px solid #FECACA;
  font-size: .75rem; font-weight: 800; padding: .25rem .6rem; border-radius: 6px; margin-left: .3rem;
}
.rating { display: flex; align-items: center; gap: .4rem; font-size: .87rem; color: var(--muted); margin-bottom: 1.1rem; }
.rating .stars { color: #F59E0B; letter-spacing: 1px; }
.desc { color: #4b5563; font-size: .95rem; margin-bottom: 1.25rem; }
.desc :where(ul,ol) { padding-inline-start: 1.2rem; }

.usp-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: .6rem; }
.usp-item {
  background: var(--panel); border: 1px solid var(--line); border-radius: 10px;
  padding: .8rem .5rem; text-align: center; font-size: .74rem; font-weight: 700; color: var(--p-800);
}
.usp-item .emoji { font-size: 1.3rem; display: block; margin-bottom: .3rem; }

/* Specs table */
.specs-table { width: 100%; border-collapse: collapse; font-size: .9rem; }
.specs-table tr { border-bottom: 1px solid var(--line); }
.specs-table td { padding: .75rem .5rem; }
.specs-table td:first-child { font-weight: 700; color: var(--ink); width: 40%; }
.specs-table td:last-child { color: var(--muted); }

/* Stats bar */
.stats-bar { display: grid; grid-template-columns: repeat(3, 1fr); gap: 1rem; text-align: center; }
.stats-bar .stat { border: 1px solid var(--line); border-radius: 12px; padding: 1.25rem .5rem; background: var(--panel); }
.stats-bar .num { font-size: 1.5rem; font-weight: 800; color: var(--p-700); }
.stats-bar .lbl { font-size: .8rem; color: var(--muted); margin-top: .25rem; }

/* Steps */
.steps-grid { display: grid; grid-template-columns: 1fr; gap: 1.25rem; }
.step-item { display: flex; gap: 1rem; align-items: flex-start; border: 1px solid var(--line); border-radius: 12px; padding: 1.1rem; }
.step-num {
  flex-shrink: 0; width: 36px; height: 36px; border-radius: 8px; background: var(--p-600);
  color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: .95rem;
}
.step-item .t { font-weight: 700; font-size: .95rem; margin-bottom: .2rem; }
.step-item .d { font-size: .85rem; color: var(--muted); }

/* Video / media */
.video-wrap {
  position: relative; width: 100%; aspect-ratio: 16/9; border-radius: 12px; overflow: hidden;
  background: var(--panel); border: 1px solid var(--line); display: flex; align-items: center; justify-content: center;
  color: #9ca3af; font-size: .85rem;
}
.video-wrap iframe { position: absolute; inset: 0; width: 100%; height: 100%; border: 0; }
.media-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: .6rem; margin-top: 1rem; }
.media-thumb {
  aspect-ratio: 1/1; border-radius: 10px; overflow: hidden; background: var(--panel); border: 1px solid var(--line);
}
.media-thumb img { width: 100%; height: 100%; object-fit: cover; }

/* Reviews */
.review-card { border: 1px solid var(--line); border-radius: 12px; padding: 1.1rem; margin-bottom: .9rem; background: var(--panel); }
.review-card .head { display: flex; justify-content: space-between; font-weight: 700; font-size: .9rem; margin-bottom: .3rem; }
.review-card .stars { color: #F59E0B; font-size: .85rem; }
.review-card p { margin: 0; font-size: .88rem; color: #4b5563; }

/* FAQ */
.faq-item { border: 1px solid var(--line); border-radius: 10px; padding: 0; margin-bottom: .6rem; overflow: hidden; }
.faq-item summary { font-weight: 700; font-size: .92rem; cursor: pointer; padding: 1rem 1.1rem; list-style: none; }
.faq-item summary::-webkit-details-marker { display: none; }
.faq-item summary::after { content: '+'; float: right; font-weight: 800; color: var(--p-600); }
.faq-item[open] summary::after { content: '−'; }
.faq-item p { font-size: .88rem; color: var(--muted); margin: 0; padding: 0 1.1rem 1rem; }

/* ── ORDER FORM — full-width standalone container, two columns inside ── */
.order-container {
  background: var(--panel); border: 1px solid var(--line); border-radius: 16px; padding: 2rem 1.25rem;
}
.order-container .order-head { text-align: center; margin-bottom: 1.75rem; }
.order-container .order-head h2 { font-size: 1.25rem; font-weight: 800; margin: 0 0 .35rem; }
.order-container .order-head p { color: var(--muted); font-size: .88rem; margin: 0; }

.order-grid { display: grid; grid-template-columns: 1fr; gap: 1.75rem; }
.order-col { background: #fff; border: 1px solid var(--line); border-radius: 12px; padding: 1.5rem; }
.order-col h3 {
  font-size: .78rem; font-weight: 800; text-transform: uppercase; letter-spacing: .04em;
  color: var(--p-700); margin: 0 0 1.1rem; padding-bottom: .7rem; border-bottom: 1px solid var(--line);
}
form { display: flex; flex-direction: column; gap: .9rem; }
label.field-label { font-size: .82rem; font-weight: 700; color: #374151; }
input, textarea {
  padding: .85rem 1rem; border: 1.5px solid var(--line); border-radius: 8px;
  font-size: .95rem; width: 100%; font-family: inherit; background: #fbfbfd; margin-top: .35rem;
}
input:focus, textarea:focus { outline: none; border-color: var(--p-500); background: #fff; }
textarea { resize: vertical; min-height: 70px; }
.field-row { display: grid; grid-template-columns: 1fr 1fr; gap: .8rem; }
.phone-note { font-size: .78rem; color: #B45309; font-weight: 700; margin-top: .4rem; }

.qty-box { display: flex; align-items: center; justify-content: space-between; background: #fbfbfd; border: 1.5px solid var(--line); border-radius: 8px; padding: .6rem .9rem; }
.qty-box span { font-weight: 700; font-size: .9rem; color: #374151; }
.qty-controls { display: flex; align-items: center; gap: .8rem; }
.qty-controls button {
  width: 32px; height: 32px; border-radius: 6px; border: none; background: var(--p-600); color: #fff;
  font-size: 1.1rem; font-weight: 800; cursor: pointer; line-height: 1;
}
.qty-controls input { width: 44px; text-align: center; padding: .4rem; border: none; background: transparent; font-weight: 700; margin: 0; }

.total-box {
  display: flex; justify-content: space-between; align-items: center;
  background: var(--p-50); border: 1px dashed var(--p-100); border-radius: 8px;
  padding: .85rem 1rem; font-weight: 700; font-size: .95rem; color: var(--p-800);
}
.total-box .amount { font-size: 1.15rem; color: var(--p-700); }

button[type=submit] {
  padding: 1.1rem; background: var(--p-600); color: #fff; border: none; border-radius: 10px;
  font-weight: 800; font-size: 1rem; cursor: pointer; margin-top: .4rem;
}
button[type=submit]:disabled { opacity: .6; }
.cod-note { text-align: center; font-size: .8rem; color: var(--muted); margin-top: .2rem; }
.error { color: #dc2626; font-size: .85rem; }

.trust-strip { display: flex; justify-content: space-around; flex-wrap: wrap; gap: .5rem 1rem; margin-top: 1.5rem; padding: 1.25rem; background: #fff; border: 1px solid var(--line); border-radius: 12px; }
.trust-strip .item { text-align: center; font-size: .78rem; font-weight: 700; color: var(--p-800); }
.trust-strip .emoji { font-size: 1.4rem; display: block; }

/* Footer */
.foot { text-align: center; font-size: .8rem; color: #9ca3af; padding: 2rem 0; border-top: 1px solid var(--line); }

/* Sticky bottom CTA (mobile) */
.sticky-cta {
  position: fixed; bottom: 0; left: 0; right: 0; z-index: 50;
  background: #fff; border-top: 1px solid var(--line); padding: .6rem .75rem;
  box-shadow: 0 -4px 14px rgba(0,0,0,.06); display: flex; align-items: center; gap: .6rem;
}
.sticky-cta .info { flex: 1 1 auto; min-width: 0; }
.sticky-cta .info .p { font-weight: 800; color: var(--p-600); font-size: .95rem; line-height: 1.1; white-space: nowrap; }
.sticky-cta .info .l { font-size: .68rem; color: #9ca3af; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.sticky-cta button {
  flex-shrink: 0; background: var(--p-600); color: #fff; border: none; border-radius: 8px;
  padding: .7rem 1rem; font-weight: 800; font-size: .85rem; white-space: nowrap;
}

@media (min-width: 380px) {
  .sticky-cta { padding: .7rem 1rem; gap: .8rem; }
  .sticky-cta .info .p { font-size: 1.05rem; }
  .sticky-cta .info .l { font-size: .72rem; }
  .sticky-cta button { padding: .85rem 1.3rem; font-size: .95rem; }
}
body { padding-bottom: 78px; }

/* ============ DESKTOP ============ */
@media (min-width: 900px) {
  body { padding-bottom: 0; }
  .sticky-cta { display: none; }
  .header { padding: 1.1rem 0; }
  .hero h1 { font-size: 2rem; }
  .product-panel { grid-template-columns: 1fr 1fr; align-items: start; gap: 3rem; }
  .usp-grid { grid-template-columns: repeat(3, 1fr); }
  .stats-bar { grid-template-columns: repeat(3, 1fr); }
  .steps-grid { grid-template-columns: repeat(3, 1fr); }
  .media-grid { grid-template-columns: repeat(4, 1fr); }
  .order-grid { grid-template-columns: 1.1fr .9fr; }
  .order-container { padding: 3rem 2.5rem; }
}
</style>
</head>
<body>

<div class="topbar">🚚 সারাদেশে হোম ডেলিভারি &nbsp;•&nbsp; 💵 ক্যাশ অন ডেলিভারি &nbsp;•&nbsp; ↩️ ইজি রিটার্ন</div>

<div class="header">
  <div class="container row">
    @if($storeLogo)
      <img src="{{ $storeLogo }}" alt="{{ $storeName }}">
    @else
      <span class="brand">{{ $storeName }}</span>
    @endif
    @if($whatsappDigits)
    <a href="https://wa.me/{{ $whatsappDigits }}" target="_blank" rel="noopener" class="wa-btn">
      <svg viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51a12.8 12.8 0 00-.57-.01c-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347M12.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448c6.554 0 11.89-5.335 11.893-11.893A11.821 11.821 0 0012.05 0z"/></svg>
      হোয়াটসঅ্যাপে কথা বলুন
    </a>
    @endif
  </div>
</div>

<div class="hero">
  <div class="container">
    <div class="eyebrow">প্রিমিয়াম ওয়েলনেস সাপ্লিমেন্ট</div>
    <h1>{{ $product->name }}</h1>
    @if($product->short_description)
      <p class="lede">{{ $product->short_description }}</p>
    @endif
  </div>
</div>

{{-- Product panel: gallery + info --}}
<div class="section" style="border-top:none; padding-top:1rem;">
  <div class="container">
    <div class="product-panel">

      {{-- Dynamic gallery --}}
      <div>
        <div class="gallery-main" id="galleryMain">
          @if($primaryImage)
            <img src="{{ $primaryImage->getUrl() }}" alt="{{ $product->name }}" id="galleryMainImg">
          @endif
        </div>
        @if($galleryImages->count() > 1)
        <div class="gallery-thumbs">
          @foreach($galleryImages as $i => $media)
            <div class="thumb {{ $media->id === optional($primaryImage)->id ? 'active' : '' }}"
                 onclick="setGalleryImage('{{ $media->getUrl() }}', this)">
              <img src="{{ $media->getUrl('thumb') ?: $media->getUrl() }}" alt="{{ $product->name }} {{ $i + 1 }}">
            </div>
          @endforeach
        </div>
        @endif
      </div>

      {{-- Info --}}
      <div class="product-info">
        <h1>{{ $product->name }}</h1>
        <div class="price-row">
          <span class="price">৳{{ number_format($price, 0) }}</span>
          @if($original && $original > $price)
            <span class="price-old">৳{{ number_format($original, 0) }}</span>
            @php $off = round((($original - $price) / $original) * 100); @endphp
            <span class="badge-discount">{{ $off }}% ছাড়</span>
          @endif
        </div>
        @if($product->review_count > 0)
        <div class="rating">
          <span class="stars">
            @for($s = 1; $s <= 5; $s++)
              {{ $s <= round($product->average_rating) ? '★' : '☆' }}
            @endfor
          </span>
          <span>{{ number_format($product->average_rating, 1) }} ({{ $product->review_count }} রিভিউ)</span>
        </div>
        @endif

        @if($product->description)
          <div class="desc">{!! $product->description !!}</div>
        @endif

        <div class="usp-grid">
          <div class="usp-item"><span class="emoji">🚚</span>ফ্রি ডেলিভারি</div>
          <div class="usp-item"><span class="emoji">💵</span>ক্যাশ অন ডেলিভারি</div>
          <div class="usp-item"><span class="emoji">✅</span>১০০% অরিজিনাল</div>
        </div>
      </div>
    </div>
  </div>
</div>

{{-- Dynamic specs --}}
@if($specs->isNotEmpty())
<div class="section">
  <div class="container" style="max-width:760px;">
    <div class="section-head">
      <div class="tag">স্পেসিফিকেশন</div>
      <h2>পণ্যের বিস্তারিত তথ্য</h2>
    </div>
    <table class="specs-table">
      @foreach($specs as $spec)
        <tr><td>{{ $spec->attribute_key }}</td><td>{{ $spec->attribute_value }}</td></tr>
      @endforeach
    </table>
  </div>
</div>
@endif

{{-- Stats --}}
<div class="section">
  <div class="container">
    <div class="stats-bar">
      <div class="stat"><div class="num">৫,০০০+</div><div class="lbl">সন্তুষ্ট কাস্টমার</div></div>
      <div class="stat"><div class="num">৪.৮ ★</div><div class="lbl">গড় রেটিং</div></div>
      <div class="stat"><div class="num">২৪ ঘণ্টা</div><div class="lbl">দ্রুত ডেলিভারি শুরু</div></div>
    </div>
  </div>
</div>

{{-- How it works --}}
<div class="section">
  <div class="container">
    <div class="section-head">
      <div class="tag">প্রসেস</div>
      <h2>কীভাবে অর্ডার করবেন</h2>
    </div>
    <div class="steps-grid">
      <div class="step-item">
        <div class="step-num">১</div>
        <div><div class="t">ফর্ম পূরণ করুন</div><div class="d">নাম, মোবাইল ও ঠিকানা দিয়ে অর্ডার ফর্মটি পূরণ করুন।</div></div>
      </div>
      <div class="step-item">
        <div class="step-num">২</div>
        <div><div class="t">কল কনফার্মেশন</div><div class="d">আমাদের প্রতিনিধি কল করে অর্ডার নিশ্চিত করবেন।</div></div>
      </div>
      <div class="step-item">
        <div class="step-num">৩</div>
        <div><div class="t">দ্রুত ডেলিভারি</div><div class="d">পণ্য হাতে পৌঁছাবে, ক্যাশ অন ডেলিভারিতে টাকা দিন।</div></div>
      </div>
    </div>
  </div>
</div>

{{-- Video review --}}
@if($product->review_video_url ?? null)
@php
  preg_match('/(?:youtu\.be\/|youtube\.com\/(?:watch\?v=|embed\/))([a-zA-Z0-9_-]{11})/', $product->review_video_url, $m);
  $youtubeId = $m[1] ?? null;
@endphp
<div class="section">
  <div class="container" style="max-width:760px;">
    <div class="section-head"><div class="tag">ভিডিও</div><h2>ভিডিও রিভিউ</h2></div>
    @if($youtubeId)
      <div class="video-wrap"><iframe src="https://www.youtube.com/embed/{{ $youtubeId }}" allowfullscreen loading="lazy"></iframe></div>
    @endif
  </div>
</div>
@endif

{{-- Customer photos --}}
@if(!empty($product->review_images))
<div class="section">
  <div class="container">
    <div class="section-head"><div class="tag">গ্যালারি</div><h2>কাস্টমার ছবি ও স্ক্রিনশট</h2></div>
    <div class="media-grid">
      @foreach($product->review_images as $img)
        <div class="media-thumb"><img src="{{ $img }}" alt="Customer review"></div>
      @endforeach
    </div>
  </div>
</div>
@endif

{{-- Reviews — real approved reviews, same relation as the product detail page --}}
@php $landingReviews = $product->approvedReviews()->latest()->take(6)->get(); @endphp
@if($landingReviews->isNotEmpty())
<div class="section">
  <div class="container" style="max-width:760px;">
    <div class="section-head"><div class="tag">রিভিউ</div><h2>কাস্টমার রিভিউ</h2></div>
    @foreach($landingReviews as $review)
      <div class="review-card">
        <div class="head">
          <span>{{ $review->reviewer_name }}</span>
          <span class="stars">
            @for($s = 1; $s <= 5; $s++){{ $s <= $review->rating ? '★' : '☆' }}@endfor
          </span>
        </div>
        @if($review->body)
          <p>{{ $review->body }}</p>
        @endif
      </div>
    @endforeach
  </div>
</div>
@endif

{{-- Dynamic FAQ --}}
@if($faqs->isNotEmpty())
<div class="section">
  <div class="container" style="max-width:760px;">
    <div class="section-head"><div class="tag">সাহায্য</div><h2>সাধারণ জিজ্ঞাসা</h2></div>
    @foreach($faqs as $i => $faq)
      <details class="faq-item" @if($i === 0) open @endif>
        <summary>{{ $faq->question }}</summary>
        <p>{{ $faq->answer }}</p>
      </details>
    @endforeach
  </div>
</div>
@endif

{{-- ORDER FORM — standalone full-width two-column container --}}
<div class="section" id="order">
  <div class="container">
    <div class="order-container">
      <div class="order-head">
        <h2>এখনই অর্ডার করুন</h2>
        <p>নিচের ফর্মটি পূরণ করুন, আমাদের প্রতিনিধি কল করে অর্ডার কনফার্ম করবেন।</p>
      </div>

      <form id="orderForm">
        <div class="order-grid">

          {{-- Column 1: Personal / delivery info --}}
          <div class="order-col">
            <h3>ব্যক্তিগত ও ডেলিভারি তথ্য</h3>

            <div>
              <label class="field-label">আপনার নাম *</label>
              <input type="text" name="name" placeholder="যেমন: রহিম উদ্দিন" required>
            </div>

            <div>
              <label class="field-label">মোবাইল নম্বর *</label>
              <input type="tel" name="phone" placeholder="01XXXXXXXXX" required pattern="[0-9+ ]{10,15}">
              <p class="phone-note">📞 আপনার অর্ডার নিশ্চিত করতে আমরা কল করব। সঠিক নম্বর দিন।</p>
            </div>

            @if($fieldEmailVisible)
            <div>
              <label class="field-label">ইমেইল @if($fieldEmailRequired) * @else <span style="font-weight:400;color:#9ca3af;">(ঐচ্ছিক)</span> @endif</label>
              <input type="email" name="email" placeholder="example@gmail.com" @if($fieldEmailRequired) required @endif>
            </div>
            @endif

            @if($fieldAddressVisible)
            <div>
              <label class="field-label">বিস্তারিত ঠিকানা *</label>
              <textarea name="address" placeholder="বাসা/হোল্ডিং, রোড, এলাকা" required></textarea>
            </div>
            @endif

            @if($fieldCityVisible || $fieldPostalVisible)
            <div class="field-row">
              @if($fieldCityVisible)
              <div>
                <label class="field-label">জেলা @if($fieldCityRequired) * @endif</label>
                <input type="text" name="city" placeholder="যেমনঃ ঢাকা" @if($fieldCityRequired) required @endif>
              </div>
              @endif
              @if($fieldPostalVisible)
              <div>
                <label class="field-label">থানা <span style="font-weight:400;color:#9ca3af;">(ঐচ্ছিক)</span></label>
                <input type="text" name="thana" placeholder="যেমনঃ ধানমন্ডি">
              </div>
              @endif
            </div>
            @endif

            @if($fieldNotesVisible)
            <div>
              <label class="field-label">বিশেষ নির্দেশনা <span style="font-weight:400;color:#9ca3af;">(ঐচ্ছিক)</span></label>
              <textarea name="notes" placeholder="কোনো বিশেষ নির্দেশনা থাকলে লিখুন..."></textarea>
            </div>
            @endif
          </div>

          {{-- Column 2: Order summary --}}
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

            <div class="total-box">
              <span>সর্বমোট</span>
              <span class="amount" id="totalAmount">৳{{ number_format($price, 0) }}</span>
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
</div>

<div class="foot">© {{ date('Y') }} {{ $storeName }} — সকল স্বত্ব সংরক্ষিত</div>

<div class="sticky-cta">
  <div class="info">
    <div class="p">৳{{ number_format($price, 0) }}</div>
    <div class="l">{{ $product->name }}</div>
  </div>
  <button onclick="document.getElementById('order').scrollIntoView({behavior:'smooth'}); document.querySelector('input[name=name]').focus(); fireInitiateCheckout();">
    অর্ডার করুন
  </button>
</div>

{{-- TikTok Pixel: does nothing until a Pixel ID is saved in Admin → Settings --}}
<x-tiktok-pixel />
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

ttqTrack('ViewContent', { content_ids: ['{{ $product->id }}'], content_type: 'product', value: {{ $price }}, currency: 'BDT' }, '{{ $viewContentEventId }}');

function setGalleryImage(url, el) {
    document.getElementById('galleryMainImg').src = url;
    document.querySelectorAll('.gallery-thumbs .thumb').forEach(t => t.classList.remove('active'));
    el.classList.add('active');
}

// ── Facebook Pixel: InitiateCheckout (fires once, when the order form is reached) ──
// Fires BOTH the browser pixel and a server-side CAPI mirror, sharing one
// eventID so Meta dedupes them instead of counting InitiateCheckout twice.
let initiateCheckoutFired = false;
function fireInitiateCheckout() {
  if (initiateCheckoutFired) return;
  initiateCheckoutFired = true;

  const eventId = (self.crypto?.randomUUID) ? crypto.randomUUID() : (Date.now() + '-' + Math.random());

  if (typeof fbq !== 'undefined') {
    fbq('track', 'InitiateCheckout', {
      content_ids: ['{{ $product->id }}'],
      content_type: 'product',
      value: {{ $price }},
      currency: 'BDT'
    }, { eventID: eventId });
  }

  ttqTrack('InitiateCheckout', { content_ids: ['{{ $product->id }}'], content_type: 'product', value: {{ $price }}, currency: 'BDT' }, eventId);

  fetch(window.location.pathname + '/initiate-checkout', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'X-CSRF-TOKEN': '{{ csrf_token() }}',
      'Accept': 'application/json'
    },
    body: JSON.stringify({ event_id: eventId })
  }).catch(() => { /* silent — never block the customer on this */ });
}

const orderSection = document.getElementById('order');
const orderViewObs = new IntersectionObserver(entries => {
  entries.forEach(e => { if (e.isIntersecting) { fireInitiateCheckout(); orderViewObs.disconnect(); } });
}, { threshold: 0.3 });
orderViewObs.observe(orderSection);

const unitPrice = {{ $price }};
const qtyInput = document.getElementById('qtyInput');
const totalAmountEl = document.getElementById('totalAmount');

function formatBDT(n) { return '৳' + Math.round(n).toLocaleString('en-US'); }
function changeQty(delta) {
    let val = parseInt(qtyInput.value, 10) || 1;
    val = Math.max(1, val + delta);
    qtyInput.value = val;
    totalAmountEl.textContent = formatBDT(unitPrice * val);
}

document.getElementById('orderForm').addEventListener('submit', async function (e) {
    e.preventDefault();
    const btn = document.getElementById('submitBtn');
    const errorMsg = document.getElementById('errorMsg');
    btn.disabled = true;
    btn.textContent = 'অপেক্ষা করুন...';
    errorMsg.style.display = 'none';

    const eventId = (self.crypto?.randomUUID) ? crypto.randomUUID() : (Date.now() + '-' + Math.random());
    const formData = new FormData(e.target);
    const payload = Object.fromEntries(formData);
    payload.event_id = eventId;

    try {
        const res = await fetch(window.location.pathname + '/order', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: JSON.stringify(payload)
        });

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
});
</script>

{{-- Lead capture: saves while typing, on blur, and when the customer leaves the page --}}
<script>
window.IC_CONFIG = {
    url: @js(route('lp.autosave', $product->slug)),
    token: @js(csrf_token()),
    liveSave: true,
    scope: '#orderForm',
    fields: {
        name: 'name', phone: 'phone', email: 'email', address: 'address',
        city: 'city', thana: 'thana', quantity: 'quantity'
    }
};
</script>
<script src="{{ asset('js/incomplete-capture.js') }}" defer></script>
@include('landing.partials.repeat-order-popup')
</body>
</html>
