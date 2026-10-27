{{--
    First-party visitor tracker. Place once before </body> in every public layout.
    Skipped for logged-in admins so staff browsing the store never inflate the numbers.
--}}
@unless (auth()->check() && auth()->user()->is_admin)
<script data-navigate-once>
(function () {
    if (window.__vtBound) return;
    window.__vtBound = true;

    var PV_URL   = @json(route('track.pageview', [], false));
    var PING_URL = @json(route('track.ping', [], false));
    var PING_MS  = 30000;

    var pageLoadRef = document.referrer || '';
    var prevUrl     = '';
    var last        = { key: '', at: 0 };
    var timer       = null;

    function post(url, data) {
        return fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            keepalive: true,
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify(data || {})
        });
    }

    function startPings() {
        if (timer) return;
        timer = setInterval(ping, PING_MS);
    }

    function ping() {
        if (document.visibilityState !== 'visible') return;

        post(PING_URL).then(function (res) {
            // Session expired (long idle / cookie gone): count this as a fresh visit.
            if (res.status === 410) {
                last = { key: '', at: 0 };
                trackPage();
            }
        }).catch(function () {});
    }

    function trackPage() {
        var key = location.pathname + location.search;
        var now = Date.now();

        // Initial load fires both our call and livewire:navigated: count once.
        if (last.key === key && now - last.at < 1500) return;
        last = { key: key, at: now };

        // First view of this page load uses the real referrer; later wire:navigate
        // views use the previous in-site URL so a restarted session is not misattributed.
        var ref = prevUrl ? location.origin + prevUrl : pageLoadRef;
        prevUrl = key;

        post(PV_URL, {
            path:  location.pathname,
            qs:    location.search,
            ref:   ref,
            title: document.title
        }).then(startPings).catch(function () {});
    }

    document.addEventListener('livewire:navigated', trackPage);

    document.addEventListener('visibilitychange', function () {
        if (document.visibilityState === 'visible') ping();
    });

    // Back/forward cache restore counts as a view.
    window.addEventListener('pageshow', function (e) {
        if (e.persisted) trackPage();
    });

    if (document.prerendering) {
        document.addEventListener('prerenderingchange', trackPage, { once: true });
    } else {
        trackPage();
    }
})();
</script>
@endunless
