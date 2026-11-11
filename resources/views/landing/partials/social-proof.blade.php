{{-- resources/views/landing/partials/social-proof.blade.php
     Protected social-proof carousel: swipe / arrows only, no zoom, no save.
     Expects $items = [['url' => ...], ...] (watermarked URLs from Product::socialProofItems()).
     Uses the landing page's --p-* / --line CSS variables. --}}
@php
    $count = $items->count();
@endphp

<style>
.sp-carousel { position: relative; max-width: 1080px; margin: 0 auto; }
.sp-track { display: flex; gap: 12px; overflow-x: auto; scroll-snap-type: x mandatory; padding: 4px 2px 10px; scrollbar-width: none; -ms-overflow-style: none; -webkit-overflow-scrolling: touch; }
.sp-track::-webkit-scrollbar { display: none; }
.sp-slide { position: relative; flex: 0 0 min(88%, 360px); height: min(560px, 78vh); scroll-snap-align: start; background: #fff; border: 1px solid var(--line); border-radius: var(--radius-lg); box-shadow: var(--shadow-sm); padding: 6px; overflow: hidden; cursor: default; -webkit-user-select: none; user-select: none; -webkit-touch-callout: none; }
.sp-slide img { width: 100%; height: 100%; object-fit: contain; border-radius: calc(var(--radius-lg) - 6px); pointer-events: none; -webkit-user-drag: none; }
/* Transparent shield above the image: right-click and long-press never reach the <img> */
.sp-slide::after { content: ''; position: absolute; inset: 0; }
.sp-nav { position: absolute; top: 50%; transform: translateY(-50%); width: 36px; height: 36px; border-radius: 50%; border: none; cursor: pointer; background: rgba(255,255,255,.95); color: var(--p-700); font-size: 1.4rem; font-weight: 800; display: flex; align-items: center; justify-content: center; box-shadow: var(--shadow-md); z-index: 2; }
.sp-nav.prev { left: -6px; } .sp-nav.next { right: -6px; }
.sp-meta { display: flex; align-items: center; justify-content: center; gap: 10px; margin-top: 8px; font-size: .8rem; font-weight: 700; color: var(--muted); }
@media (min-width: 900px) { .sp-slide { flex-basis: 340px; } .sp-nav.prev { left: -18px; } .sp-nav.next { right: -18px; } }
</style>

<section class="section section-alt" id="social-proof">
  <div class="container">
    <div class="section-head reveal">
      <span class="section-label">প্রকৃত গ্রাহকের অভিজ্ঞতা</span>
      <h2 class="section-title">গ্রাহকরা কেন এটি ভালোবাসেন?</h2>
      <p class="section-sub">ফেসবুকে আমাদের গ্রাহকদের সরাসরি মন্তব্য</p>
    </div>

    <div class="sp-carousel reveal">
      @if($count > 1)
        <button type="button" class="sp-nav prev" data-sp-prev aria-label="আগের স্ক্রিনশট">‹</button>
        <button type="button" class="sp-nav next" data-sp-next aria-label="পরের স্ক্রিনশট">›</button>
      @endif

      <div class="sp-track">
        @foreach($items as $i => $item)
          <div class="sp-slide">
            <img src="{{ $item['url'] }}" alt="গ্রাহকের ফেসবুক মন্তব্য {{ $i + 1 }}" loading="lazy" decoding="async" draggable="false">
          </div>
        @endforeach
      </div>

      @if($count > 1)
        <div class="sp-meta">
          <span><span data-sp-current>১</span> / <span data-sp-total></span></span>
        </div>
      @endif
    </div>
  </div>
</section>

<script>
(function () {
  const section = document.getElementById('social-proof');
  if (!section) return;

  const track  = section.querySelector('.sp-track');
  const slides = Array.from(track.querySelectorAll('.sp-slide'));
  const cur    = section.querySelector('[data-sp-current]');
  const tot    = section.querySelector('[data-sp-total]');
  const bn     = (n) => n.toLocaleString('bn-BD');

  if (tot) tot.textContent = bn(slides.length);

  function step() {
    const gap = parseFloat(getComputedStyle(track).columnGap) || 12;
    return slides[0].offsetWidth + gap;
  }

  if (cur) {
    track.addEventListener('scroll', () => {
      const i = Math.min(slides.length - 1, Math.max(0, Math.round(track.scrollLeft / step())));
      cur.textContent = bn(i + 1);
    }, { passive: true });
  }

  section.querySelector('[data-sp-prev]')?.addEventListener('click', () => track.scrollBy({ left: -step(), behavior: 'smooth' }));
  section.querySelector('[data-sp-next]')?.addEventListener('click', () => track.scrollBy({ left:  step(), behavior: 'smooth' }));

  // Deterrents: no context menu, no dragging, no text/image selection inside this section
  ['contextmenu', 'dragstart', 'selectstart'].forEach((evt) =>
    section.addEventListener(evt, (e) => e.preventDefault())
  );
})();
</script>
