{{-- First-load skeleton. Pure inline CSS (no Tailwind) so it works before app.css loads.
     Shown only while <html class="booting">. Inherits $theme from the layout. --}}
@php $bkOcean = ($theme ?? 'indigo') === 'ocean'; @endphp

<style id="boot-css">
    #boot {
        --bk-bg:   {{ $bkOcean ? '#03203f' : '#ffffff' }};
        --bk-b:    {{ $bkOcean ? 'rgba(255,255,255,.08)' : '#eef0f3' }};
        --bk-hi:   {{ $bkOcean ? 'rgba(255,255,255,.18)' : '#f8f9fb' }};
        --bk-line: {{ $bkOcean ? 'rgba(255,255,255,.15)' : '#e5e7eb' }};
        --bk-top:  {{ $bkOcean ? 'rgba(255,255,255,.10)' : 'var(--color-primary-800, #3730A3)' }};

        display: none;
        position: fixed;
        inset: 0;
        z-index: 2147483647;
        overflow: hidden;
        background: var(--bk-bg);
        transition: opacity .3s ease;
    }
    html.booting #boot { display: block; }
    html.booting.boot-done #boot { opacity: 0; pointer-events: none; }
    html.booting { overflow: hidden; }

    #boot, #boot * { box-sizing: border-box; }

    /* Shimmering block */
    #boot .bk-b {
        display: block;
        flex-shrink: 0;
        border-radius: 12px;
        background: linear-gradient(90deg, var(--bk-b) 0%, var(--bk-hi) 50%, var(--bk-b) 100%);
        background-size: 200% 100%;
        animation: bk-shimmer 1.4s ease-in-out infinite;
    }
    @keyframes bk-shimmer {
        0%   { background-position: 200% 0; }
        100% { background-position: -200% 0; }
    }
    @media (prefers-reduced-motion: reduce) {
        #boot .bk-b { animation: none; }
    }

    #boot .bk-wrap { max-width: 1440px; margin: 0 auto; padding: 0 16px; }
    @media (min-width: 640px)  { #boot .bk-wrap { padding: 0 24px; } }
    @media (min-width: 1024px) { #boot .bk-wrap { padding: 0 32px; } }

    /* Trust bar */
    #boot .bk-top { height: 36px; background: var(--bk-top); }
    #boot .bk-accent { height: 3px; background: var(--bk-line); }

    /* Header */
    #boot .bk-head { border-bottom: 1px solid var(--bk-line); }
    #boot .bk-row { display: flex; align-items: center; gap: 12px; height: 68px; }
    #boot .bk-burger { width: 44px; height: 44px; border-radius: 12px; }
    #boot .bk-logo { width: 150px; height: 40px; }
    #boot .bk-sw { display: none; flex: 1; justify-content: center; padding: 0 8px; }
    #boot .bk-search { width: 100%; max-width: 768px; height: 46px; border-radius: 999px; }
    #boot .bk-actions { margin-left: auto; display: flex; align-items: center; gap: 8px; }
    #boot .bk-circle { width: 44px; height: 44px; border-radius: 50%; }
    #boot .bk-circle-lg { display: none; }
    #boot .bk-cart { width: 48px; height: 44px; border-radius: 999px; }
    #boot .bk-msearch { padding-bottom: 12px; }
    #boot .bk-msearch .bk-b { height: 46px; border-radius: 999px; }

    /* Desktop menu row */
    #boot .bk-nav { display: none; border-top: 1px solid var(--bk-line); }
    #boot .bk-nav-in { display: flex; align-items: center; gap: 28px; height: 52px; }
    #boot .bk-pill { width: 150px; height: 40px; border-radius: 999px; }
    #boot .bk-link { height: 14px; border-radius: 6px; }
    #boot .bk-nav-r { margin-left: auto; display: flex; align-items: center; gap: 24px; }

    /* Hero */
    #boot .bk-hero { padding-top: 12px; display: grid; gap: 12px; grid-template-columns: 1fr; }
    #boot .bk-main { position: relative; width: 100%; height: 0; padding-bottom: 52%; border-radius: 16px; overflow: hidden; }
    #boot .bk-ov { display: none; }
    #boot .bk-sides { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
    #boot .bk-side { width: 100%; height: 0; padding-bottom: 70%; border-radius: 16px; }

    /* Trust strip */
    #boot .bk-trust {
        margin-top: 16px;
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1px;
        background: var(--bk-line);
        border: 1px solid var(--bk-line);
        border-radius: 16px;
        overflow: hidden;
    }
    #boot .bk-cell { display: flex; align-items: center; gap: 12px; padding: 16px; background: var(--bk-bg); }
    #boot .bk-ico { width: 44px; height: 44px; border-radius: 12px; }
    #boot .bk-lines { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 8px; }
    #boot .bk-l1 { height: 13px; width: 80%; border-radius: 6px; }
    #boot .bk-l2 { height: 10px; width: 55%; border-radius: 6px; }

    /* Categories */
    #boot .bk-chead { margin-top: 32px; display: flex; align-items: flex-end; justify-content: space-between; }
    #boot .bk-ct { width: 200px; height: 24px; border-radius: 8px; }
    #boot .bk-cu { width: 48px; height: 4px; border-radius: 4px; margin-top: 10px; }
    #boot .bk-cb { width: 90px; height: 40px; border-radius: 999px; }
    #boot .bk-cats { margin-top: 20px; display: flex; gap: 12px; overflow: hidden; }
    #boot .bk-cat {
        width: 104px; flex-shrink: 0; padding: 16px 8px;
        display: flex; flex-direction: column; align-items: center; gap: 10px;
        border: 1px solid var(--bk-line); border-radius: 16px;
    }
    #boot .bk-cat .bk-circ { width: 64px; height: 64px; border-radius: 50%; }
    #boot .bk-cat .bk-t { width: 70%; height: 12px; border-radius: 6px; }
    #boot .bk-cat .bk-s { width: 45%; height: 9px; border-radius: 6px; }

    /* ≥ 640px */
    @media (min-width: 640px) {
        #boot .bk-row { gap: 12px; }
        #boot .bk-actions { gap: 12px; }
        #boot .bk-cart { width: 110px; }
        #boot .bk-cell { padding: 20px; }
        #boot .bk-cats { gap: 16px; }
        #boot .bk-cat { width: 128px; }
        #boot .bk-cat .bk-circ { width: 80px; height: 80px; }
        #boot .bk-main { border-radius: 24px; }
        #boot .bk-side { border-radius: 24px; }
    }

    /* ≥ 1024px (desktop) */
    @media (min-width: 1024px) {
        #boot .bk-row { height: 88px; gap: 24px; }
        #boot .bk-burger { display: none; }
        #boot .bk-logo { width: 190px; height: 48px; }
        #boot .bk-sw { display: flex; }
        #boot .bk-circle-lg { display: block; }
        #boot .bk-msearch { display: none; }
        #boot .bk-nav { display: block; }

        #boot .bk-hero { height: 492px; grid-template-columns: 3fr 1fr; gap: 16px; }
        #boot .bk-main { height: 100%; padding-bottom: 0; }
        #boot .bk-sides { display: flex; flex-direction: column; gap: 16px; }
        #boot .bk-side { flex: 1; height: auto; padding-bottom: 0; }

        #boot .bk-ov { display: flex; flex-direction: column; justify-content: center; gap: 18px; position: absolute; inset: 0; padding: 0 56px; }
        #boot .bk-ov i { display: block; border-radius: 10px; background: rgba(255,255,255,.55); }

        #boot .bk-trust { grid-template-columns: repeat(4, 1fr); }
        #boot .bk-cat { }
    }

    /* ≥ 1280px: wide call + account pills like the real header */
    @media (min-width: 1280px) {
        #boot .bk-call  { width: 210px; border-radius: 999px; }
        #boot .bk-acct  { width: 150px; border-radius: 999px; }
    }
</style>

<div id="boot" aria-hidden="true">

    {{-- Trust bar --}}
    <div class="bk-top"></div>

    {{-- Header --}}
    <div class="bk-head">
        <div class="bk-accent"></div>

        <div class="bk-wrap">
            <div class="bk-row">
                <i class="bk-b bk-burger"></i>
                <i class="bk-b bk-logo"></i>

                <div class="bk-sw"><i class="bk-b bk-search"></i></div>

                <div class="bk-actions">
                    <i class="bk-b bk-circle bk-call"></i>
                    <i class="bk-b bk-circle bk-circle-lg"></i>
                    <i class="bk-b bk-circle bk-circle-lg bk-acct"></i>
                    <i class="bk-b bk-cart"></i>
                </div>
            </div>

            {{-- Mobile search bar --}}
            <div class="bk-msearch"><i class="bk-b"></i></div>
        </div>

        {{-- Desktop menu row --}}
        <div class="bk-nav">
            <div class="bk-wrap">
                <div class="bk-nav-in">
                    <i class="bk-b bk-pill"></i>
                    <i class="bk-b bk-link" style="width:46px"></i>
                    <i class="bk-b bk-link" style="width:52px"></i>
                    <div class="bk-nav-r">
                        <i class="bk-b bk-link" style="width:84px"></i>
                        <i class="bk-b bk-pill" style="width:136px"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Hero: slider + two side banners --}}
    <div class="bk-wrap">
        <div class="bk-hero">
            <div class="bk-b bk-main">
                <div class="bk-ov">
                    <i style="width:46%;height:44px"></i>
                    <i style="width:40%;height:44px"></i>
                    <i style="width:34%;height:14px"></i>
                    <i style="width:150px;height:48px"></i>
                </div>
            </div>
            <div class="bk-sides">
                <i class="bk-b bk-side"></i>
                <i class="bk-b bk-side"></i>
            </div>
        </div>
    </div>

    {{-- Trust strip --}}
    <div class="bk-wrap">
        <div class="bk-trust">
            @for ($i = 0; $i < 4; $i++)
                <div class="bk-cell">
                    <i class="bk-b bk-ico"></i>
                    <div class="bk-lines">
                        <i class="bk-b bk-l1"></i>
                        <i class="bk-b bk-l2"></i>
                    </div>
                </div>
            @endfor
        </div>
    </div>

    {{-- Categories --}}
    <div class="bk-wrap">
        <div class="bk-chead">
            <div>
                <i class="bk-b bk-ct"></i>
                <i class="bk-b bk-cu"></i>
            </div>
            <i class="bk-b bk-cb"></i>
        </div>

        <div class="bk-cats">
            @for ($i = 0; $i < 12; $i++)
                <div class="bk-cat">
                    <i class="bk-b bk-circ"></i>
                    <i class="bk-b bk-t"></i>
                    <i class="bk-b bk-s"></i>
                </div>
            @endfor
        </div>
    </div>
</div>
