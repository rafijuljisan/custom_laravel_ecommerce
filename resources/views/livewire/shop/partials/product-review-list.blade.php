{{--
    Facebook-comment style review list.
    Shared by every product-detail theme (default, caravan, glass).

    Expects:
      $reviews — approved ProductReview models, already sorted
--}}
@php
    $reviews = $reviews ?? collect();
    $total   = $reviews->count();
    $visible = 3;

    // Facebook-style short timestamp: Just now, 5m, 3h, 2d, 4w, 1y
    $fbTime = function ($date) {
        if (! $date) {
            return '';
        }

        $seconds = max(0, now()->timestamp - $date->timestamp);

        return match (true) {
            $seconds < 60       => 'Just now',
            $seconds < 3600     => intdiv($seconds, 60) . 'm',
            $seconds < 86400    => intdiv($seconds, 3600) . 'h',
            $seconds < 604800   => intdiv($seconds, 86400) . 'd',
            $seconds < 31536000 => intdiv($seconds, 604800) . 'w',
            default             => intdiv($seconds, 31536000) . 'y',
        };
    };

    $avatarColors = ['#1877f2', '#42b72a', '#f02849', '#e8590c', '#8a3ffc', '#00a4a6', '#6741d9', '#c2255c'];
@endphp

<style>
    .fbr{margin-top:20px;padding:12px 16px;background:#fff;border:1px solid #dddfe2;border-radius:12px;color:#050505;text-align:left;font:15px/1.3333 system-ui,-apple-system,"Segoe UI",Roboto,Helvetica,Arial,sans-serif}
    .fbr *{box-sizing:border-box}
    .fbr-c{display:flex;align-items:flex-start;gap:8px;padding:6px 0}
    .fbr-av{flex:0 0 32px;width:32px;height:32px;margin-top:2px;border-radius:50%;object-fit:cover}
    .fbr-av-i{display:flex;align-items:center;justify-content:center;color:#fff;font-size:14px;font-weight:600}
    .fbr-body{min-width:0;max-width:100%}
    .fbr-bubble{display:inline-block;max-width:100%;padding:8px 12px;background:#f0f2f5;border-radius:18px;overflow-wrap:anywhere}
    .fbr-head{display:flex;flex-wrap:wrap;align-items:center;gap:6px}
    .fbr-name{font-size:13px;font-weight:600;line-height:1.2308;color:#050505}
    .fbr-vf{padding:0 6px;border-radius:4px;background:#e6f4ea;color:#137333;font-size:11px;font-weight:600;line-height:16px}
    .fbr-stars{display:block;margin-top:1px;font-size:12px;line-height:1.3;letter-spacing:1px;color:#ccd0d5}
    .fbr-stars i{font-style:normal}
    .fbr-stars i.on{color:#f7b928}
    .fbr-title{margin-top:2px;font-weight:600}
    .fbr-text{margin-top:2px;white-space:pre-line}
    .fbr-ph{display:flex;flex-wrap:wrap;gap:6px;margin-top:6px}
    .fbr-ph-b{width:112px;height:112px;padding:0;overflow:hidden;border:1px solid #dddfe2;border-radius:12px;background:#f0f2f5;cursor:zoom-in}
    .fbr-ph-b img{display:block;width:100%;height:100%;object-fit:cover}
    .fbr-act{display:flex;align-items:center;gap:12px;margin:2px 12px 0;color:#65676b;font-size:12px;line-height:1.3333;user-select:none}
    .fbr-act b{font-weight:600}
    .fbr-act time{font-weight:400}
    .fbr-more{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-top:6px;padding-top:6px;color:#65676b;font-size:15px;font-weight:600}
    .fbr-more button{padding:0;background:none;border:0;color:inherit;font:inherit;cursor:pointer}
    .fbr-more button:hover{text-decoration:underline}
    .fbr-more span{font-size:13px;font-weight:400}
    .fbr-empty{margin:0;padding:12px 0;text-align:center;color:#65676b}
    .fbr-lb{position:fixed;inset:0;z-index:99999;display:flex;align-items:center;justify-content:center;padding:16px;background:rgba(0,0,0,.9)}
    .fbr-lb img{max-width:100%;max-height:85vh;border-radius:8px}
    .fbr-lb-x{position:absolute;top:16px;right:20px;padding:0;background:none;border:0;color:rgba(255,255,255,.75);font-size:34px;line-height:1;cursor:pointer}
    .fbr-lb-x:hover{color:#fff}
</style>

<div class="fbr" x-data="{ all: false }">
    @forelse ($reviews as $index => $review)
        @php
            $name    = trim((string) $review->reviewer_name) ?: 'Customer';
            $initial = mb_strtoupper(mb_substr($name, 0, 1));
            $color   = $avatarColors[crc32($name) % count($avatarColors)];
            $gallery = $review->getMedia('review_gallery');
        @endphp

        <div class="fbr-c" x-show="all || {{ $index }} < {{ $visible }}" @if ($index >= $visible) style="display:none" @endif>

            @if ($review->avatar)
                <img class="fbr-av" src="{{ asset($review->avatar) }}" alt="{{ $name }}" loading="lazy">
            @else
                <span class="fbr-av fbr-av-i" style="background:{{ $color }}" aria-hidden="true">{{ $initial }}</span>
            @endif

            <div class="fbr-body">
                <div class="fbr-bubble">
                    <div class="fbr-head">
                        <span class="fbr-name">{{ $name }}</span>
                        @if ($review->is_verified_purchase)
                            <span class="fbr-vf">✓ Verified buyer</span>
                        @endif
                    </div>

                    <span class="fbr-stars" role="img" aria-label="{{ $review->rating }} out of 5 stars">@for ($i = 1; $i <= 5; $i++)<i class="{{ $i <= $review->rating ? 'on' : '' }}">★</i>@endfor</span>

                    @if ($review->title)<div class="fbr-title">{{ $review->title }}</div>@endif
                    @if ($review->body)<div class="fbr-text">{{ $review->body }}</div>@endif
                </div>

                @if ($gallery->isNotEmpty())
                    <div class="fbr-ph" x-data="{ lb: false, lbImg: '' }">
                        @foreach ($gallery as $media)
                            <button type="button" class="fbr-ph-b" aria-label="Open photo {{ $loop->iteration }}"
                                    @click="lbImg = @js($media->getUrl()); lb = true">
                                <img src="{{ $media->getUrl() }}" alt="Review photo" loading="lazy">
                            </button>
                        @endforeach

                        <template x-teleport="body">
                            <div class="fbr-lb" x-show="lb" x-cloak style="display:none"
                                 @keydown.escape.window="lb = false" @click.self="lb = false">
                                <button type="button" class="fbr-lb-x" aria-label="Close" @click="lb = false">×</button>
                                <img :src="lbImg" alt="">
                            </div>
                        </template>
                    </div>
                @endif

                <div class="fbr-act">
                    <b aria-hidden="true">Like</b>
                    <b aria-hidden="true">Reply</b>
                    @if ($review->created_at)
                        <time datetime="{{ $review->created_at->toIso8601String() }}"
                              title="{{ $review->created_at->format('l, F j, Y \a\t g:i A') }}">{{ $fbTime($review->created_at) }}</time>
                    @endif
                </div>
            </div>
        </div>
    @empty
        <p class="fbr-empty">No reviews yet. Be the first to share your thoughts about this product!</p>
    @endforelse

    @if ($total > $visible)
        <div class="fbr-more">
            <button type="button" x-show="!all" @click="all = true">View more reviews</button>
            <button type="button" x-show="all" x-cloak style="display:none" @click="all = false">Show fewer reviews</button>
            <span x-text="all ? '{{ $total }} of {{ $total }}' : '{{ $visible }} of {{ $total }}'"></span>
        </div>
    @endif
</div>
