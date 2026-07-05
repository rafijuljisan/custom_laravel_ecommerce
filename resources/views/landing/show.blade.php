{{-- resources/views/landing/show.blade.php --}}
<!DOCTYPE html>
<html lang="bn">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>{{ $product->name }} — অর্ডার করুন</title>
<meta name="description" content="{{ $product->short_description }}">
<meta name="robots" content="index, follow">
<meta property="og:title" content="{{ $product->name }}">
<meta property="og:description" content="{{ $product->short_description }}">
@if($product->primary_image_url)
<meta property="og:image" content="{{ $product->primary_image_url }}">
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
    $storeName    = \App\Models\Setting::get('store_name', 'ShopBD');
    $storeLogoPath = \App\Models\Setting::get('store_logo');
    $storeLogo    = $storeLogoPath ? \Illuminate\Support\Facades\Storage::disk('public')->url($storeLogoPath) : null;
    $whatsapp     = \App\Models\Setting::get('whatsapp');
    $whatsappDigits = $whatsapp ? preg_replace('/[^0-9]/', '', $whatsapp) : null;
    $original   = $product->compare_at_price ?? null;
    // Optional review media — wire these to real product relations/fields when ready
    $reviewImages = $product->review_images ?? [];   // e.g. array of URLs
    $reviewVideoUrl = $product->review_video_url ?? null; // e.g. full YouTube URL
    $youtubeId = null;
    if ($reviewVideoUrl) {
        preg_match('/(?:youtu\.be\/|youtube\.com\/(?:watch\?v=|embed\/))([a-zA-Z0-9_-]{11})/', $reviewVideoUrl, $m);
        $youtubeId = $m[1] ?? null;
    }
@endphp
:root {
  --p-50: {{ $c['50'] }};
  --p-100: {{ $c['100'] }};
  --p-500: {{ $c['500'] }};
  --p-600: {{ $c['600'] }};
  --p-700: {{ $c['700'] }};
  --p-800: {{ $c['800'] }};
}
* { box-sizing: border-box; }
body {
  font-family: 'Hind Siliguri', system-ui, -apple-system, sans-serif;
  margin: 0; background: #ffffff; color: #1f2937; -webkit-font-smoothing: antialiased;
}
a { text-decoration: none; }
img { max-width: 100%; }

/* Top trust bar */
.topbar {
  background: var(--p-800); color: #fff; text-align: center;
  font-size: .8rem; font-weight: 600; padding: .5rem 1rem;
  letter-spacing: .01em;
}

/* Sticky mini header */
.miniheader {
  background: #fff; border-bottom: 1px solid #eee; padding: .7rem 1.25rem;
  display: flex; align-items: center; justify-content: space-between;
  position: sticky; top: 0; z-index: 30;
}
.miniheader .inner { max-width: 1100px; margin: 0 auto; width: 100%; display: flex; align-items: center; justify-content: space-between; }
.miniheader .brand { font-weight: 800; font-style: italic; color: var(--p-700); font-size: 1.15rem; }
.miniheader .brand-logo { display: flex; align-items: center; gap: .5rem; }
.miniheader .brand-logo img { height: 32px; width: auto; max-width: 140px; object-fit: contain; display: block; }
.miniheader .whatsapp-btn {
  display: flex; align-items: center; gap: .45rem; font-size: .85rem; font-weight: 700;
  color: #fff; background: #25D366; padding: .5rem .9rem; border-radius: 999px;
}
.miniheader .whatsapp-btn svg { width: 16px; height: 16px; fill: #fff; }

/* Page shell */
.page-shell { max-width: 1100px; margin: 0 auto; padding: 0 0 2rem; }
.layout { display: block; }
.wrap { max-width: 620px; margin: 0 auto; }

/* Gallery */
.gallery { position: relative; background: #fff; }
.gallery img { width: 100%; aspect-ratio: 1/1; object-fit: cover; display: block; }
.badge-discount {
  position: absolute; top: 14px; left: 14px; background: #DC2626; color: #fff;
  font-size: .78rem; font-weight: 800; padding: .35rem .7rem; border-radius: 8px;
  box-shadow: 0 2px 8px rgba(0,0,0,.15);
}

/* Content card */
.content { padding: 1.5rem 1.25rem 1rem; background: #fff; }
h1 { font-size: 1.3rem; line-height: 1.4; margin: 0 0 .6rem; font-weight: 700; }
.price-row { display: flex; align-items: baseline; gap: .6rem; margin-bottom: .35rem; }
.price { font-size: 1.75rem; font-weight: 800; color: var(--p-600); }
.price-old { font-size: 1.05rem; color: #9ca3af; text-decoration: line-through; }
.rating { display: flex; align-items: center; gap: .35rem; font-size: .85rem; color: #6b7280; margin-bottom: 1rem; }
.rating .stars { color: #F59E0B; letter-spacing: 1px; }
.desc { color: #4b5563; font-size: .95rem; line-height: 1.75; margin-bottom: 1.25rem; }
.desc :where(ul,ol) { padding-inline-start: 1.2rem; }

/* USP strip */
.usp-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: .5rem; margin-bottom: 1.5rem; }
.usp-item {
  background: var(--p-50); border: 1px solid var(--p-100); border-radius: 12px;
  padding: .8rem .5rem; text-align: center; font-size: .75rem; font-weight: 700; color: var(--p-800);
}
.usp-item .emoji { font-size: 1.4rem; display: block; margin-bottom: .3rem; }

/* Order form section */
.order-section { background: #fff; border-top: 8px solid #f8f9fc; padding: 1.5rem 1.25rem 2rem; }
.order-section h2 { font-size: 1.1rem; margin: 0 0 .2rem; font-weight: 800; }
.order-section .sub { font-size: .85rem; color: #6b7280; margin-bottom: 1.1rem; }
form { display: flex; flex-direction: column; gap: .8rem; }
label.field-label { font-size: .8rem; font-weight: 700; color: #374151; margin-bottom: -.4rem; }
input, textarea {
  padding: .9rem 1rem; border: 1.5px solid #e5e7eb; border-radius: 10px;
  font-size: 1rem; width: 100%; font-family: inherit; background: #fbfbfd;
}
input:focus, textarea:focus { outline: none; border-color: var(--p-500); background: #fff; }
textarea { resize: vertical; min-height: 70px; }

.qty-box { display: flex; align-items: center; justify-content: space-between; background: #fbfbfd; border: 1.5px solid #e5e7eb; border-radius: 10px; padding: .5rem .9rem; }
.qty-box span { font-weight: 700; font-size: .9rem; color: #374151; }
.qty-controls { display: flex; align-items: center; gap: .8rem; }
.qty-controls button {
  width: 32px; height: 32px; border-radius: 8px; border: none; background: var(--p-600); color: #fff;
  font-size: 1.1rem; font-weight: 800; cursor: pointer; margin: 0; padding: 0; line-height: 1;
}
.qty-controls input { width: 44px; text-align: center; padding: .4rem; border: none; background: transparent; font-weight: 700; }

.total-box {
  display: flex; justify-content: space-between; align-items: center;
  background: var(--p-50); border: 1px dashed var(--p-100); border-radius: 10px;
  padding: .8rem 1rem; font-weight: 700; font-size: .95rem; color: var(--p-800);
}
.total-box .amount { font-size: 1.15rem; color: var(--p-700); }

button[type=submit] {
  padding: 1.15rem; background: var(--p-600); color: #fff; border: none; border-radius: 12px;
  font-weight: 800; font-size: 1.05rem; cursor: pointer; margin-top: .3rem;
  box-shadow: 0 4px 14px color-mix(in srgb, var(--p-600) 40%, transparent);
}
button[type=submit]:disabled { opacity: .6; }
.cod-note { text-align: center; font-size: .8rem; color: #6b7280; margin-top: -.2rem; }
.error { color: #dc2626; font-size: .85rem; margin-top: -.4rem; }
.phone-note {
  font-size: .8rem; color: #B45309; font-weight: 700; margin-top: -.4rem;
  display: flex; align-items: flex-start; gap: .35rem; line-height: 1.5;
}
.phone-note.center { justify-content: center; text-align: center; }or { color: #dc2626; font-size: .85rem; margin-top: -.4rem; }

/* Trust / reviews */
.section-block { background: #fff; padding: 1.75rem 1.25rem; border-top: 8px solid #f8f9fc; }
.section-block h2 { font-size: 1.05rem; font-weight: 800; margin: 0 0 1rem; }
.review-card { border: 1px solid #eee; border-radius: 12px; padding: 1rem; margin-bottom: .8rem; background: #fafafa; }
.review-card .head { display: flex; justify-content: space-between; font-weight: 700; font-size: .9rem; margin-bottom: .3rem; }
.review-card .stars { color: #F59E0B; font-size: .85rem; }
.review-card p { margin: 0; font-size: .88rem; color: #4b5563; line-height: 1.6; }

/* Review media placeholders */
.media-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: .6rem; margin-bottom: 1rem; }
.media-thumb {
  aspect-ratio: 1/1; border-radius: 10px; overflow: hidden; background: #f1f2f6;
  border: 1px dashed #d1d5db; display: flex; align-items: center; justify-content: center;
  color: #9ca3af; font-size: .7rem; text-align: center; padding: .4rem;
}
.media-thumb img { width: 100%; height: 100%; object-fit: cover; }
.video-wrap {
  position: relative; width: 100%; aspect-ratio: 16/9; border-radius: 12px; overflow: hidden;
  background: #f1f2f6; border: 1px dashed #d1d5db; display: flex; align-items: center; justify-content: center;
  color: #9ca3af; font-size: .85rem; margin-bottom: .5rem;
}
.video-wrap iframe { position: absolute; inset: 0; width: 100%; height: 100%; border: 0; }

.trust-strip { display: flex; justify-content: space-around; flex-wrap: wrap; gap: .5rem 1rem; padding: 1.25rem; background: var(--p-50); }
.trust-strip .item { text-align: center; font-size: .78rem; font-weight: 700; color: var(--p-800); }
.trust-strip .emoji { font-size: 1.5rem; display: block; }

.faq-item { border-bottom: 1px solid #eee; padding: .9rem 0; }
.faq-item summary { font-weight: 700; font-size: .92rem; cursor: pointer; color: #1f2937; }
.faq-item p { font-size: .87rem; color: #6b7280; margin: .5rem 0 0; line-height: 1.6; }

/* Sticky bottom CTA (mobile only) */
.sticky-cta {
  position: fixed; bottom: 0; left: 0; right: 0; z-index: 50;
  background: #fff; border-top: 1px solid #eee; padding: .7rem 1rem;
  box-shadow: 0 -4px 14px rgba(0,0,0,.06);
  display: flex; align-items: center; gap: .8rem;
}
.sticky-cta .info { flex: 1; }
.sticky-cta .info .p { font-weight: 800; color: var(--p-600); font-size: 1.05rem; line-height: 1.1; }
.sticky-cta .info .l { font-size: .72rem; color: #9ca3af; }
.sticky-cta button {
  background: var(--p-600); color: #fff; border: none; border-radius: 10px;
  padding: .85rem 1.3rem; font-weight: 800; font-size: .95rem; white-space: nowrap;
}
body { padding-bottom: 78px; }

.foot-mini { text-align: center; font-size: .78rem; color: #9ca3af; padding: 1.5rem; }

/* ============ DESKTOP ============ */
@media (min-width: 900px) {
  body { padding-bottom: 0; }
  .sticky-cta { display: none; }

  .topbar { padding: .6rem 2rem; }
  .miniheader { padding: .9rem 2rem; }

  .page-shell { padding: 2rem 2rem 3rem; }
  .layout {
    display: grid;
    grid-template-columns: 1fr 420px;
    gap: 2rem;
    align-items: start;
  }
  .wrap { max-width: none; margin: 0; }

  .col-left { display: flex; flex-direction: column; gap: 1.5rem; }
  .col-left .gallery, .col-left .content { border-radius: 16px; box-shadow: 0 1px 3px rgba(0,0,0,.06); }
  .col-left .gallery img { border-radius: 16px 16px 0 0; }
  .col-left .content { border-radius: 0 0 16px 16px; }
  .col-left .section-block { border-radius: 16px; border-top: none; box-shadow: 0 1px 3px rgba(0,0,0,.06); }

  .col-right { position: sticky; top: 90px; }
  .order-section { border-top: none; border-radius: 16px; box-shadow: 0 4px 20px rgba(0,0,0,.08); padding: 1.75rem; }

  h1 { font-size: 1.6rem; }
  .price { font-size: 2.1rem; }
  .usp-grid { grid-template-columns: repeat(3, 1fr); }
  .media-grid { grid-template-columns: repeat(4, 1fr); }
}
</style>
</head>
<body>

<div class="topbar">
  🚚 সারাদেশে হোম ডেলিভারি &nbsp;•&nbsp; 💵 ক্যাশ অন ডেলিভারি &nbsp;•&nbsp; ↩️ ইজি রিটার্ন
</div>

<div class="miniheader">
  <div class="inner">
    @if($storeLogo)
      <span class="brand-logo">
        <img src="{{ $storeLogo }}" alt="{{ $storeName }}">
      </span>
    @else
      <span class="brand">{{ $storeName }}</span>
    @endif
    @if($whatsappDigits)
    <a href="https://wa.me/{{ $whatsappDigits }}" target="_blank" rel="noopener" class="whatsapp-btn">
      <svg viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51a12.8 12.8 0 00-.57-.01c-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347M12.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448c6.554 0 11.89-5.335 11.893-11.893A11.821 11.821 0 0012.05 0z"/></svg>
      হোয়াটসঅ্যাপে কথা বলুন
    </a>
    @endif
  </div>
</div>

<div class="page-shell">
  <div class="layout">

    {{-- LEFT COLUMN (desktop) --}}
    <div class="col-left">

      {{-- Gallery --}}
      <div class="gallery">
        @if($product->primary_image_url)
          <img src="{{ $product->primary_image_url }}" alt="{{ $product->name }}" loading="eager">
        @endif
        @if($original && $original > $product->effective_price)
          @php $off = round((($original - $product->effective_price) / $original) * 100); @endphp
          <span class="badge-discount">{{ $off }}% ছাড়</span>
        @endif
      </div>

      {{-- Content --}}
      <div class="content">
        <h1>{{ $product->name }}</h1>

        <div class="price-row">
          <span class="price">৳{{ number_format($product->effective_price, 0) }}</span>
          @if($original && $original > $product->effective_price)
            <span class="price-old">৳{{ number_format($original, 0) }}</span>
          @endif
        </div>

        <div class="rating">
          <span class="stars">★★★★★</span>
          <span>({{ $product->reviews_count ?? '২৪০+' }} রিভিউ)</span>
        </div>

        @if($product->short_description)
          <div class="desc">{{ $product->short_description }}</div>
        @endif
        @if($product->description ?? false)
          <div class="desc">{!! $product->description !!}</div>
        @endif

        <div class="usp-grid">
          <div class="usp-item"><span class="emoji">🚚</span>ফ্রি ডেলিভারি</div>
          <div class="usp-item"><span class="emoji">💵</span>ক্যাশ অন ডেলিভারি</div>
          <div class="usp-item"><span class="emoji">✅</span>১০০% অরিজিনাল</div>
        </div>
      </div>

      {{-- Review video --}}
      <div class="section-block">
        <h2>ভিডিও রিভিউ</h2>
        @if($youtubeId)
          <div class="video-wrap">
            <iframe src="https://www.youtube.com/embed/{{ $youtubeId }}" title="Product review video" allowfullscreen loading="lazy"></iframe>
          </div>
        @else
          {{-- Placeholder: set $product->review_video_url with a YouTube link to activate --}}
          <div class="video-wrap">▶ ইউটিউব ভিডিও এখানে যুক্ত হবে</div>
        @endif
      </div>

      {{-- Review images / screenshots --}}
      <div class="section-block">
        <h2>কাস্টমার ছবি ও স্ক্রিনশট</h2>
        <div class="media-grid">
          @forelse($reviewImages as $img)
            <div class="media-thumb"><img src="{{ $img }}" alt="Customer review"></div>
          @empty
            {{-- Placeholders: populate $product->review_images (array of URLs) to activate --}}
            <div class="media-thumb">📷 রিভিউ ছবি</div>
            <div class="media-thumb">📷 রিভিউ ছবি</div>
            <div class="media-thumb">🖼️ স্ক্রিনশট</div>
            <div class="media-thumb">🖼️ স্ক্রিনশট</div>
          @endforelse
        </div>
      </div>

      {{-- Written reviews --}}
      <div class="section-block">
        <h2>কাস্টমার রিভিউ</h2>
        <div class="review-card">
          <div class="head"><span>সাদিয়া আক্তার</span><span class="stars">★★★★★</span></div>
          <p>পণ্যটি খুবই ভালো মানের, দ্রুত ডেলিভারি পেয়েছি। ধন্যবাদ!</p>
        </div>
        <div class="review-card">
          <div class="head"><span>করিম হোসেন</span><span class="stars">★★★★★</span></div>
          <p>দাম অনুযায়ী মান অনেক ভালো, আবার অর্ডার করবো।</p>
        </div>
      </div>

      {{-- FAQ --}}
      <div class="section-block">
        <h2>সাধারণ জিজ্ঞাসা</h2>
        <details class="faq-item" open>
          <summary>ডেলিভারি সময় কতদিন লাগবে?</summary>
          <p>ঢাকার ভেতরে ১-২ দিন এবং ঢাকার বাইরে ২-৪ কার্যদিবস সময় লাগে।</p>
        </details>
        <details class="faq-item">
          <summary>পেমেন্ট কিভাবে করবো?</summary>
          <p>ক্যাশ অন ডেলিভারি সুবিধা রয়েছে — পণ্য হাতে পেয়ে টাকা পরিশোধ করতে পারবেন।</p>
        </details>
        <details class="faq-item">
          <summary>পণ্য পছন্দ না হলে ফেরত দেওয়া যাবে?</summary>
          <p>হ্যাঁ, আমাদের রিটার্ন পলিসি অনুযায়ী নির্দিষ্ট শর্তে পণ্য ফেরত দেওয়া যাবে।</p>
        </details>
      </div>

      <p class="foot-mini">© {{ date('Y') }} {{ $storeName }} — সকল স্বত্ব সংরক্ষিত</p>
    </div>

    {{-- RIGHT COLUMN (desktop) / order form --}}
    <div class="col-right">
      <div class="order-section" id="order">
        <h2>এখনই অর্ডার করুন</h2>
        <p class="sub">নিচের ফর্মটি পূরণ করুন, আমাদের প্রতিনিধি কল করে অর্ডার কনফার্ম করবেন।</p>

        <form id="orderForm">
          <div>
            <label class="field-label">আপনার নাম *</label>
            <input type="text" name="name" placeholder="যেমন: রহিম উদ্দিন" required>
          </div>
          <div>
            <label class="field-label">মোবাইল নম্বর *</label>
            <input type="tel" name="phone" placeholder="01XXXXXXXXX" required pattern="[0-9+ ]{10,15}">
            <p class="phone-note">📞 আপনার অর্ডার নিশ্চিত করতে আমরা কল করব। সঠিক নম্বর দিন।</p>
          </div>
          <div>
            <label class="field-label">সম্পূর্ণ ঠিকানা *</label>
            <textarea name="address" placeholder="বাসা/হোল্ডিং, রোড, থানা, জেলা" required></textarea>
          </div>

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
            <span class="amount" id="totalAmount">৳{{ number_format($product->effective_price, 0) }}</span>
          </div>

          <p class="error" id="errorMsg" style="display:none"></p>
          <p class="phone-note center">📞 আপনার অর্ডার নিশ্চিত করতে আমরা কল করব। সঠিক নম্বর দিন।</p>
          <button type="submit" id="submitBtn">অর্ডার কনফার্ম করুন</button>
          <p class="cod-note">✅ কোনো অগ্রিম পেমেন্ট নয় — পণ্য হাতে পেয়ে টাকা দিন</p>
        </form>
      </div>

      <div class="trust-strip" style="margin-top:1rem; border-radius:16px;">
        <div class="item"><span class="emoji">🔒</span>নিরাপদ অর্ডার</div>
        <div class="item"><span class="emoji">⭐</span>বিশ্বস্ত সেলার</div>
        <div class="item"><span class="emoji">📦</span>দ্রুত ডেলিভারি</div>
      </div>
    </div>

  </div>
</div>

{{-- Sticky bottom CTA (mobile only, hidden on desktop via CSS) --}}
<div class="sticky-cta">
  <div class="info">
    <div class="p">৳{{ number_format($product->effective_price, 0) }}</div>
    <div class="l">{{ $product->name }}</div>
  </div>
  <button onclick="document.getElementById('order').scrollIntoView({behavior:'smooth'}); document.querySelector('input[name=name]').focus();">
    অর্ডার করুন
  </button>
</div>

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
    value: {{ $product->effective_price }},
    currency: 'BDT'
});

const unitPrice = {{ $product->effective_price }};
const qtyInput = document.getElementById('qtyInput');
const totalAmountEl = document.getElementById('totalAmount');

function formatBDT(n) {
    return '৳' + Math.round(n).toLocaleString('en-US');
}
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

        fbq('track', 'Purchase', {
            value: data.total,
            currency: 'BDT',
            content_ids: ['{{ $product->id }}'],
            content_type: 'product'
        }, { eventID: eventId });

        window.location = data.redirect;
    } catch (err) {
        errorMsg.textContent = err.message || 'অর্ডার সম্পন্ন করা যায়নি, আবার চেষ্টা করুন।';
        errorMsg.style.display = 'block';
        btn.disabled = false;
        btn.textContent = 'অর্ডার কনফার্ম করুন';
    }
});
</script>
</body>
</html>
