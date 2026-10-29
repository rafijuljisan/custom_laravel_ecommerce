@php
    $ttPixelId = trim((string) \App\Models\Setting::get('tiktok_pixel_id'));
    $ttEnabled = \App\Models\Setting::get('tiktok_pixel_enabled', '1') === '1';
@endphp

{{-- ─── TikTok Pixel (loads only when a Pixel ID is saved and enabled) ───── --}}
@if($ttEnabled && $ttPixelId !== '')
<script>
!function (w, d, t) {
  w.TiktokAnalyticsObject=t;var ttq=w[t]=w[t]||[];ttq.methods=["page","track","identify","instances","debug","on","off","once","ready","alias","group","enableCookie","disableCookie","holdConsent","revokeConsent","grantConsent"],ttq.setAndDefer=function(t,e){t[e]=function(){t.push([e].concat(Array.prototype.slice.call(arguments,0)))}};for(var i=0;i<ttq.methods.length;i++)ttq.setAndDefer(ttq,ttq.methods[i]);ttq.instance=function(t){for(var e=ttq._i[t]||[],n=0;n<ttq.methods.length;n++)ttq.setAndDefer(e,ttq.methods[n]);return e},ttq.load=function(e,n){var r="https://analytics.tiktok.com/i18n/pixel/events.js",o=n&&n.partner;ttq._i=ttq._i||{},ttq._i[e]=[],ttq._i[e]._u=r,ttq._t=ttq._t||{},ttq._t[e]=+new Date,ttq._o=ttq._o||{},ttq._o[e]=n||{};n=document.createElement("script");n.type="text/javascript",n.async=!0,n.src=r+"?sdkid="+e+"&lib="+t;e=document.getElementsByTagName("script")[0];e.parentNode.insertBefore(n,e)};

  ttq.load(@json($ttPixelId));
  ttq.page();
}(window, document, 'ttq');
</script>
@endif

{{-- ─── ttclid capture (read by Laravel for server-side matching) ───────── --}}
<script>
(function () {
    try {
        var ttclid = new URLSearchParams(window.location.search).get('ttclid');
        if (ttclid) {
            document.cookie = 'ttclid=' + encodeURIComponent(ttclid) + '; path=/; max-age=7776000; SameSite=Lax';
        }
    } catch (e) {}
})();

/**
 * Safe TikTok event helper. Accepts Facebook-style params
 * (content_ids, content_type, value, currency, ...) and does nothing when
 * the TikTok pixel is not loaded. $eventId must match the server-side event id.
 */
window.ttqTrack = function (eventName, params, eventId) {
    try {
        if (!window.ttq || typeof window.ttq.track !== 'function') return;

        params = params || {};
        var ids = params.content_ids || [];
        var data = {};

        if (params.value !== undefined && params.value !== null) data.value = params.value;
        if (params.currency) data.currency = params.currency;
        if (params.content_name) data.content_name = params.content_name;
        if (params.num_items) data.quantity = params.num_items;

        if (ids.length) {
            data.content_type = 'product';
            data.contents = ids.map(function (id) {
                return { content_id: String(id), content_type: 'product' };
            });
        }

        window.ttq.track(eventName, data, eventId ? { event_id: String(eventId) } : undefined);
    } catch (e) {}
};
</script>
