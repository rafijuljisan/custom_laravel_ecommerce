@php
    $ga4Id      = \App\Models\Setting::get('ga4_measurement_id');
    $ga4Enabled = \App\Models\Setting::get('ga4_enabled', '0');
    $pixelId    = \App\Models\Setting::get('facebook_pixel_id');
    $pixelEnabled = \App\Models\Setting::get('facebook_pixel_enabled', '0');
@endphp

{{-- ─── Google Analytics 4 ──────────────────────────────────────────────── --}}
@if($ga4Enabled && $ga4Id)
<!-- Google tag (gtag.js) -->
<script async src="https://www.googletagmanager.com/gtag/js?id={{ $ga4Id }}"></script>
<script>
    window.dataLayer = window.dataLayer || [];
    function gtag(){ dataLayer.push(arguments); }
    gtag('js', new Date());
    gtag('config', '{{ $ga4Id }}', {
        page_path: window.location.pathname,
        send_page_view: true,
    });

    // Helper: track events easily from Blade/JS
    window.trackEvent = function(eventName, params) {
        if (typeof gtag !== 'undefined') {
            gtag('event', eventName, params || {});
        }
    };
</script>
@endif

{{-- ─── Facebook Pixel ───────────────────────────────────────────────────── --}}
@if($pixelEnabled && $pixelId)
<!-- Facebook Pixel Code -->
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
