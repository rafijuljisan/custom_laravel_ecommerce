@php
    $ga4Id      = \App\Models\Setting::get('ga4_measurement_id');
    $ga4Enabled = \App\Models\Setting::get('ga4_enabled', '0');
    $pixelId    = \App\Models\Setting::get('facebook_pixel_id');
    $pixelEnabled = \App\Models\Setting::get('facebook_pixel_enabled', '0');
@endphp

{{-- ─── Google Analytics 4 ──────────────────────────────────────────────── --}}
@if($ga4Enabled && $ga4Id)
<script async src="https://www.googletagmanager.com/gtag/js?id={{ $ga4Id }}"></script>
<script>
    window.dataLayer = window.dataLayer || [];
    function gtag(){ dataLayer.push(arguments); }
    gtag('js', new Date());
    gtag('config', '{{ $ga4Id }}', {
        page_path: window.location.pathname,
        send_page_view: true,
    });
</script>
@endif

{{-- ─── Facebook Pixel ───────────────────────────────────────────────────── --}}
@if($pixelEnabled && $pixelId)
<script>
    !function(f,b,e,v,n,t,s)
    {if(f.fbq)return;n=f.fbq=function(){n.callMethod?
    n.callMethod.apply(n,arguments):n.queue.push(arguments)};
    if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
    n.queue=[];t=b.createElement(e);t.async=!0;
    t.src=v;s=b.getElementsByTagName(e)[0];
    s.parentNode.insertBefore(t,s)}(window, document,'script',
    'https://connect.facebook.net/en_US/fbevents.js');

    fbq('init', '{{ $pixelId }}');
    fbq('track', 'PageView');
</script>
<noscript>
    <img height="1" width="1" style="display:none"
         src="https://www.facebook.com/tr?id={{ $pixelId }}&ev=PageView&noscript=1"/>
</noscript>
@endif

{{-- ─── TikTok Pixel + ttclid capture + ttqTrack() helper ───────────────── --}}
<x-tiktok-pixel />

{{-- ─── fbclid → _fbc cookie capture (needed for CAPI match quality) ─────── --}}
<script>
(function() {
    try {
        const params = new URLSearchParams(window.location.search);
        const fbclid = params.get('fbclid');
        if (fbclid && !document.cookie.includes('_fbc=')) {
            const fbc = `fb.1.${Date.now()}.${fbclid}`;
            document.cookie = `_fbc=${fbc}; path=/; max-age=7776000; SameSite=Lax`;
        }
    } catch (e) {}
})();
</script>

{{-- ─── Unified tracking helper: fires GA4 + Pixel with shared event_id ──── --}}
<script>
window.trackEvent = function(eventName, params = {}, eventId = null) {
    eventId = eventId || (self.crypto?.randomUUID ? crypto.randomUUID() : (Date.now() + '-' + Math.random().toString(36).slice(2)));

    if (typeof gtag !== 'undefined') {
        gtag('event', eventName, params);
    }

    if (typeof fbq !== 'undefined') {
        // Map GA4-style event names to Pixel standard events where they differ
        const fbEventMap = {
            'view_item': 'ViewContent',
            'add_to_cart': 'AddToCart',
            'begin_checkout': 'InitiateCheckout',
            'purchase': 'Purchase',
        };
        const fbEventName = fbEventMap[eventName] || eventName;

        // Purchase is sent server-side only, after admin confirmation.
        if (fbEventName !== 'Purchase') {
            fbq('track', fbEventName, params, { eventID: eventId });
        }
    }

    // TikTok: same event id, so the server-side Events API copy dedupes.
    // Purchase is server-only (after admin confirmation), so it is not mapped.
    if (typeof window.ttqTrack === 'function') {
        const ttEventMap = {
            'view_item': 'ViewContent',
            'add_to_cart': 'AddToCart',
            'begin_checkout': 'InitiateCheckout',
        };
        const ttEventName = ttEventMap[eventName];
        if (ttEventName) {
            window.ttqTrack(ttEventName, params, eventId);
        }
    }

    return eventId; // caller reuses this for the server-side CAPI call
};
</script>
