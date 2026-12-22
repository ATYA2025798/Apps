@php($done = max(0, collect($data['steps'])->where('done', true)->count() - 1) / max(1, count($data['steps']) - 1))
<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#cbdde4">
    <title>{{ __('wassel.public.title') }} {{ $data['number'] }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}">
    {{-- Inline and small: this page must load on weak connections. The road is plain CSS, no library. --}}
    <style>
        :root { --go:#facc15; --sky:#cbdde4; --ink:#1d2022; --text:#3b4145; --mute:#5d666b; --line:#e0e4e4; --road:#3a3e42; --bad:#b3261e; }
        * { box-sizing:border-box; }
        body { margin:0; font-family:'Cairo', system-ui, sans-serif; background:#fff; color:var(--text); line-height:1.6; }
        h1, p, dl, dd { margin:0; }
        .sky { background:var(--sky); color:var(--ink); overflow:hidden; }
        .sky > div:first-child, main { max-width:560px; margin:0 auto; padding-inline:20px; }
        .top { display:flex; align-items:center; justify-content:space-between; padding-block:16px 20px; }
        .top img { height:30px; width:auto; display:block; }
        .num { font-weight:700; font-size:.95rem; direction:ltr; unicode-bidi:isolate; padding:0 9px; border-radius:3px; background:#fff; box-shadow:inset 0 0 0 1.5px var(--ink); }
        h1 { font-size:clamp(1.6rem, 7vw, 2.1rem); line-height:1.45; font-weight:700; }
        /* Cairo glyphs are 1.874em tall: the badge's line height must cover them or Arabic labels spill out of the pill. */
        .badge { display:inline-block; padding:0 10px; line-height:1.9; white-space:nowrap; border-radius:3px; font-weight:600; font-size:.9rem; background:var(--go); color:var(--ink); }
        .badge.new { background:var(--ink); color:#fff; } .badge.delivered { background:#17743a; color:#fff; } .badge.failed, .badge.returned, .badge.cancelled { background:var(--bad); color:#fff; }
        .road { --size:46px; position:relative; height:128px; margin-top:4px; perspective:420px; perspective-origin:50% -40%; }
        .road::before { content:''; position:absolute; inset:58px -30% -60px; background:repeating-linear-gradient(90deg, #dfe2e2 0 34px, transparent 34px 68px) 0 46% / 68px 4px repeat-x, linear-gradient(#e4e5e2 0 5px, transparent 5px), var(--road); transform:rotateX(48deg); transform-origin:50% 0; }
        .stops { position:absolute; inset:0; max-width:560px; margin:0 auto; }
        .box { position:absolute; top:44px; inset-inline-start:calc(20px + (100% - 40px - var(--size)) * var(--at)); width:var(--size); height:var(--size); transform-style:preserve-3d; transform:rotateX(-24deg) rotateY(32deg); transition:inset-inline-start 1s cubic-bezier(.22,1,.36,1); }
        .box i { position:absolute; inset:0; background:linear-gradient(90deg, transparent 40%, #e7d2a8 40% 60%, transparent 60%), #bf9258; transform:translateZ(calc(var(--size) / 2)); }
        .box i:nth-child(2) { background-color:#a27842; transform:rotateY(-90deg) translateZ(calc(var(--size) / 2)); }
        .box i:nth-child(3) { background-color:#d3a96f; transform:rotateX(90deg) translateZ(calc(var(--size) / 2)); }
        .road.failed .box i:first-child::after, .road.returned .box i:first-child::after { content:''; position:absolute; inset:9px 8px 14px 24px; background:var(--bad); }
        @media (prefers-reduced-motion:no-preference) { .road.on_the_way .box { animation:ride .55s ease-in-out infinite alternate; } @keyframes ride { to { translate:0 -2px; } } }
        @media (prefers-reduced-motion:reduce) { .box { transition:none; } }
        main { padding-block:20px 8px; }
        section + section { margin-top:22px; padding-top:20px; border-top:1px solid var(--line); }
        .pay { font-weight:700; font-size:1.15rem; color:var(--ink); }
        .muted { color:var(--mute); font-size:.9rem; }
        .msg { background:#fcebe9; color:#7d1a14; border-radius:5px; padding:10px 14px; margin-bottom:18px; }
        ol { list-style:none; margin:0; padding:0; }
        ol li { display:flex; gap:14px; align-items:baseline; padding:0 0 14px; position:relative; color:var(--mute); }
        ol li i { flex:0 0 14px; height:14px; border-radius:50%; border:2px solid #b9c0c3; background:#fff; position:relative; top:2px; z-index:1; }
        ol li:not(:last-child)::before { content:''; position:absolute; inset-inline-start:6px; top:16px; bottom:-10px; width:2px; background:#d3d8da; }
        ol li b { font-weight:500; }
        ol li.done { color:var(--ink); } ol li.done b { font-weight:600; }
        ol li.done i { background:var(--ink); border-color:var(--ink); } ol li.done:has(+ li.done)::before { background:var(--ink); }
        ol li small { margin-inline-start:auto; color:var(--mute); direction:ltr; font-size:.85rem; }
        [hidden] { display:none !important; } /* E2E: a.call {display:flex} overrode the hidden attribute */
        a.call { display:flex; justify-content:center; align-items:center; gap:10px; min-height:52px; border-radius:5px; background:var(--go); color:var(--ink); font-weight:700; text-decoration:none; font-size:1.05rem; margin-top:12px; }
        a.call:focus-visible { outline:3px solid var(--ink); outline-offset:2px; }
        #driverName b { font-size:1.1rem; color:var(--ink); font-weight:600; } #driverName span { margin-inline-start:4px; }
        #map { height:260px; border-radius:5px; margin-top:10px; background:#e9eced; }
        h2 { margin:0; font-size:1rem; font-weight:600; color:var(--ink); }
        .live { display:inline-flex; align-items:center; gap:6px; margin-inline-start:12px; }
        .live::before { content:''; width:8px; height:8px; border-radius:50%; background:#93999d; }
        .live.on::before { background:#1f9d50; }
        footer { text-align:center; padding:20px 20px 28px; }
    </style>
</head>
<body>
<header class="sky">
    <div>
        <div class="top"><img src="{{ asset('brand/logo.svg') }}" alt="{{ __('wassel.public.powered') }}" height="30"><span class="num" id="number">{{ $data['number'] }}</span></div>
        <span id="badge" class="badge {{ $data['status'] }}">{{ $data['status_label'] }}</span>
        <h1 id="merchant">{{ __('wassel.public.from', ['merchant' => $data['merchant']]) }}</h1>
        <p>{{ __('wassel.public.zone', ['zone' => $data['zone']]) }}</p>
    </div>
    <div id="road" class="road {{ $data['status'] }}" style="--at: {{ round($done, 3) }}" aria-hidden="true"><div class="stops"><div class="box"><i></i><i></i><i></i></div></div></div>
</header>
<main id="app">
    <div id="message" class="msg" @if (! $data['message']) hidden @endif>{{ $data['message'] }}</div>

    <section>
        <p class="pay" id="pay">{{ $data['amount_to_pay_label'] }}</p>
    </section>

    <section id="driverCard" @if (! $data['driver']) hidden @endif>
        <div id="driverName"><b>{{ $data['driver'] ? __('wassel.public.driver', ['name' => $data['driver']['first_name']]) : '' }}</b> <span class="muted">{{ $data['driver']['vehicle'] ?? '' }}</span></div>
        <a id="call" class="call" href="tel:{{ $data['driver']['phone'] ?? '' }}" @if (empty($data['driver']['phone'])) hidden @endif><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true"><path d="M5 3h4l2 5-2.5 1.7a11 11 0 0 0 5.8 5.8L16 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 5a2 2 0 0 1 2-2Z"/></svg>{{ __('wassel.public.call') }}</a>
    </section>

    <section id="mapCard">
        <h2>{{ __('wassel.public.map_title') }}</h2>
        <div id="map" @if (! $data['location']) hidden @endif></div>
        <p class="muted" id="mapHidden" @if ($data['location']) hidden @endif>{{ __('wassel.public.map_hidden') }}</p>
    </section>

    <section>
        <ol id="steps">
            @foreach ($data['steps'] as $s)
                <li class="{{ $s['done'] ? 'done' : '' }}"><i></i><b>{{ $s['label'] }}</b><small>{{ $s['at'] }}</small></li>
            @endforeach
        </ol>
        <p class="muted"><span id="updated">{{ __('wassel.public.last_update', ['time' => $data['updated_at_label']]) }}</span><span id="conn" class="live">{{ __('wassel.public.auto_refresh') }}</span></p>
    </section>
</main>
<footer class="muted">{{ __('wassel.public.privacy') }}</footer>

<script>
(function () {
    var DATA = @json($data);
    var RT = @json($realtime);
    var STATE_URL = @json(url('/api/v1/track/'.$token));
    var T = { driver: @json(__('wassel.public.driver', ['name' => '__N__'])), updated: @json(__('wassel.public.last_update', ['time' => '__T__'])), live: @json(__('wassel.public.live')), auto: @json(__('wassel.public.auto_refresh')) };
    var map = null, marker = null, leafletLoading = false, socket = null, socketOpen = false;

    function $(id) { return document.getElementById(id); }
    function render(d) {
        DATA = d;
        $('badge').textContent = d.status_label; $('badge').className = 'badge ' + d.status;
        $('message').hidden = !d.message; $('message').textContent = d.message || '';
        place(d);
        var ol = $('steps'); ol.innerHTML = '';
        d.steps.forEach(function (s) {
            var li = document.createElement('li'); if (s.done) li.className = 'done';
            li.innerHTML = '<i></i><b></b><small></small>';
            li.querySelector('b').textContent = s.label; li.querySelector('small').textContent = s.at || '';
            ol.appendChild(li);
        });
        $('updated').textContent = T.updated.replace('__T__', d.updated_at_label || '');
        $('driverCard').hidden = !d.driver;
        if (d.driver) {
            $('driverName').querySelector('b').textContent = T.driver.replace('__N__', d.driver.first_name);
            $('driverName').querySelector('span').textContent = d.driver.vehicle;
            $('call').hidden = !d.driver.phone; if (d.driver.phone) $('call').href = 'tel:' + d.driver.phone;
        }
        $('pay').textContent = d.amount_to_pay_label;
        showMap(d.location);
    }

    // The parcel stands on the road where the order stands.
    function place(d) {
        var done = d.steps.filter(function (s) { return s.done; }).length;
        $('road').style.setProperty('--at', Math.max(0, done - 1) / Math.max(1, d.steps.length - 1)); $('road').className = 'road ' + d.status;
    }

    // Leaflet (~150 KB) is loaded only when there is a position to show.
    function showMap(loc) {
        $('map').hidden = !loc; $('mapHidden').hidden = !!loc;
        if (!loc) return;
        if (!window.L) {
            if (leafletLoading) return; leafletLoading = true;
            var css = document.createElement('link'); css.rel = 'stylesheet'; css.href = @json(asset('vendor/leaflet/leaflet.css')); document.head.appendChild(css);
            var js = document.createElement('script'); js.src = @json(asset('vendor/leaflet/leaflet.js'));
            js.onload = function () { showMap(DATA.location); }; document.body.appendChild(js);
            return;
        }
        var ll = [loc.lat, loc.lng];
        if (!map) {
            map = L.map('map', { zoomControl: false, attributionControl: true }).setView(ll, 15);
            L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 18, attribution: '&copy; OpenStreetMap' }).addTo(map);
            marker = L.circleMarker(ll, { radius: 11, color: '#26292c', weight: 3, fillColor: '#FACC15', fillOpacity: 1 }).addTo(map);
        } else { marker.setLatLng(ll); map.panTo(ll); }
    }

    function refresh() {
        return fetch(STATE_URL, { headers: { Accept: 'application/json', 'Accept-Language': document.documentElement.lang }, cache: 'no-store' })
            .then(function (r) { if (!r.ok) throw r; return r.json(); })
            .then(function (j) { render(j.data); }).catch(function () {});
    }

    // Minimal Pusher-protocol client for Laravel Reverb (public channel track.{token}; payloads hold no personal data).
    function connect() {
        if (!RT || !RT.key || !('WebSocket' in window)) return;
        var url = (RT.scheme === 'https' ? 'wss' : 'ws') + '://' + RT.host + ':' + RT.port + '/app/' + RT.key + '?protocol=7&client=js&version=8.4.0&flash=false';
        try { socket = new WebSocket(url); } catch (e) { return retry(); }
        socket.onmessage = function (m) {
            var msg; try { msg = JSON.parse(m.data); } catch (e) { return; }
            if (msg.event === 'pusher:connection_established') socket.send(JSON.stringify({ event: 'pusher:subscribe', data: { channel: RT.channel } }));
            else if (msg.event === 'pusher_internal:subscription_succeeded') { socketOpen = true; setConn(true); }
            else if (msg.event === 'pusher:ping') socket.send(JSON.stringify({ event: 'pusher:pong', data: {} }));
            else if (msg.event === 'order.changed') refresh();
            else if (msg.event === 'driver.moved' && DATA.status === 'on_the_way') {
                var p = typeof msg.data === 'string' ? JSON.parse(msg.data) : msg.data;
                showMap({ lat: Math.round(p.lat * 1e4) / 1e4, lng: Math.round(p.lng * 1e4) / 1e4 });
            }
        };
        socket.onclose = socket.onerror = function () { socketOpen = false; setConn(false); socket = null; retry(); };
    }
    var retryTimer = null;
    function retry() { if (!retryTimer) retryTimer = setTimeout(function () { retryTimer = null; connect(); }, 15000); }
    function setConn(live) { var el = $('conn'); el.textContent = live ? T.live : T.auto; el.className = live ? 'live on' : 'live'; }

    // Polling fallback: every 20 s without the socket, every 2 min as a safety net with it. Stops once final.
    var tick = 0;
    setInterval(function () {
        if (DATA.status === 'delivered' || DATA.status === 'returned' || DATA.status === 'cancelled') return;
        tick += 20; if (!socketOpen || tick % 120 === 0) refresh();
    }, 20000);

    showMap(DATA.location); connect();
})();
</script>
</body>
</html>
