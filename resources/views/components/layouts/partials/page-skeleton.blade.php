{{--
    Page loader with per-page skeletons.
    Renders #page-loader. data-skel picks which skeleton is visible
    (home | shop | product | cart | generic). Route data for client-side
    navigation is exposed as JSON in #pl-routes.
--}}
@php
    $plSafe = function (callable $fn) {
        try { return $fn(); } catch (\Throwable $e) { return null; }
    };

    // Path of a route that takes no parameters, e.g. "/cart"
    $plPath = fn (string $name) => $plSafe(function () use ($name) {
        if (! \Illuminate\Support\Facades\Route::has($name)) {
            return null;
        }
        $p = rtrim((string) parse_url(route($name), PHP_URL_PATH), '/');
        return $p === '' ? '/' : $p;
    });

    // Path prefix of a route with one parameter, e.g. "/category/"
    $plPrefix = fn (string $name) => $plSafe(function () use ($name) {
        if (! \Illuminate\Support\Facades\Route::has($name)) {
            return null;
        }
        $path = (string) parse_url(route($name, '__x__'), PHP_URL_PATH);
        return rtrim(str_replace('__x__', '', $path), '/') . '/';
    });

    $plExact = [];
    foreach (['home' => 'home', 'shop' => 'shop', 'flash-sale' => 'shop', 'cart' => 'cart', 'checkout' => 'cart'] as $name => $skel) {
        if ($p = $plPath($name)) {
            $plExact[$p] = $skel;
        }
    }

    $plPrefixes = [];
    foreach (['category' => 'shop', 'product.detail' => 'product'] as $name => $skel) {
        if ($p = $plPrefix($name)) {
            $plPrefixes[$p] = $skel;
        }
    }

    $plInitial = request()->routeIs('home') ? 'home'
        : (request()->routeIs('shop', 'category', 'flash-sale') ? 'shop'
        : (request()->routeIs('product.detail') ? 'product'
        : (request()->routeIs('cart', 'checkout') ? 'cart' : 'generic')));
@endphp

<div id="page-loader" data-skel="{{ $plInitial }}" role="status" aria-live="polite">
    <script type="application/json" id="pl-routes">{!! json_encode(['exact' => $plExact, 'prefix' => $plPrefixes], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
    <span class="pl-sr">Loading…</span>

    <div class="pl-wrap">

        {{-- ── HOME ─────────────────────────────────────────────── --}}
        <div class="pl-s pl-home">
            <div class="pl-b pl-hero"></div>
            <div class="pl-cats">
                @for ($i = 0; $i < 8; $i++)
                    <div class="pl-catw">
                        <div class="pl-b pl-cat"></div>
                        <div class="pl-b pl-line" style="width:56px;margin:8px auto 0"></div>
                    </div>
                @endfor
            </div>
            <div class="pl-b pl-title"></div>
            <div class="pl-grid">
                @for ($i = 0; $i < 8; $i++)
                    <div class="pl-card">
                        <div class="pl-b pl-img"></div>
                        <div class="pl-b pl-line" style="width:40%"></div>
                        <div class="pl-b pl-line" style="width:90%"></div>
                        <div class="pl-b pl-line" style="width:55%;height:18px"></div>
                        <div class="pl-b pl-btn"></div>
                    </div>
                @endfor
            </div>
        </div>

        {{-- ── SHOP LIST ────────────────────────────────────────── --}}
        <div class="pl-s pl-shop">
            <div class="pl-side">
                <div class="pl-b pl-line" style="width:50%;height:18px"></div>
                @for ($i = 0; $i < 4; $i++)
                    <div class="pl-b pl-sideblk"></div>
                @endfor
            </div>
            <div>
                <div class="pl-b pl-title"></div>
                <div class="pl-b pl-bar"></div>
                <div class="pl-grid">
                    @for ($i = 0; $i < 8; $i++)
                        <div class="pl-card">
                            <div class="pl-b pl-img"></div>
                            <div class="pl-b pl-line" style="width:40%"></div>
                            <div class="pl-b pl-line" style="width:90%"></div>
                            <div class="pl-b pl-line" style="width:55%;height:18px"></div>
                            <div class="pl-b pl-btn"></div>
                        </div>
                    @endfor
                </div>
            </div>
        </div>

        {{-- ── PRODUCT DETAIL ───────────────────────────────────── --}}
        <div class="pl-s pl-prod">
            <div>
                <div class="pl-b pl-img"></div>
                <div class="pl-thumbs">
                    @for ($i = 0; $i < 4; $i++)<div class="pl-b pl-thumb"></div>@endfor
                </div>
            </div>
            <div>
                <div class="pl-b" style="width:90px;height:22px;border-radius:20px"></div>
                <div class="pl-b" style="width:85%;height:34px;margin-top:14px"></div>
                <div class="pl-b pl-line" style="width:35%;margin-top:14px"></div>
                <div class="pl-b" style="width:40%;height:38px;margin-top:20px"></div>
                <div class="pl-b pl-line" style="width:95%;margin-top:22px"></div>
                <div class="pl-b pl-line" style="width:88%"></div>
                <div class="pl-b pl-line" style="width:70%"></div>
                <div class="pl-buyrow">
                    <div class="pl-b pl-btn" style="width:120px;height:50px;margin:0"></div>
                    <div class="pl-b pl-btn" style="flex:1;height:50px;margin:0"></div>
                </div>
                <div class="pl-b" style="height:110px;margin-top:22px;border-radius:14px"></div>
            </div>
        </div>

        {{-- ── CART / CHECKOUT ──────────────────────────────────── --}}
        <div class="pl-s pl-cart">
            <div>
                <div class="pl-b pl-title"></div>
                @for ($i = 0; $i < 3; $i++)
                    <div class="pl-row">
                        <div class="pl-b pl-rimg"></div>
                        <div style="flex:1">
                            <div class="pl-b pl-line" style="width:70%"></div>
                            <div class="pl-b pl-line" style="width:35%"></div>
                            <div class="pl-b pl-line" style="width:25%;height:18px"></div>
                        </div>
                    </div>
                @endfor
            </div>
            <div class="pl-sum">
                <div class="pl-b pl-line" style="width:50%;height:20px"></div>
                <div class="pl-b pl-line" style="width:100%"></div>
                <div class="pl-b pl-line" style="width:100%"></div>
                <div class="pl-b pl-line" style="width:100%"></div>
                <div class="pl-b pl-line" style="width:60%;height:22px;margin-top:18px"></div>
                <div class="pl-b pl-btn" style="height:50px;margin-top:20px"></div>
            </div>
        </div>

        {{-- ── GENERIC ──────────────────────────────────────────── --}}
        <div class="pl-s pl-gen">
            <div class="pl-b pl-title"></div>
            <div class="pl-b pl-line" style="width:100%"></div>
            <div class="pl-b pl-line" style="width:96%"></div>
            <div class="pl-b pl-line" style="width:90%"></div>
            <div class="pl-b pl-line" style="width:98%"></div>
            <div class="pl-b pl-line" style="width:60%"></div>
            <div class="pl-b" style="height:180px;margin-top:26px;border-radius:16px"></div>
            <div class="pl-b pl-line" style="width:94%;margin-top:26px"></div>
            <div class="pl-b pl-line" style="width:80%"></div>
        </div>

    </div>
</div>
