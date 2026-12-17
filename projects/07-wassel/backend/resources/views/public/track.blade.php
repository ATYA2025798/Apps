<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ __('wassel.public.title') }} — {{ $data['number'] }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}">
    {{-- Brand tokens (brand/tokens.json). Inline and small: this page must load on weak connections. --}}
    <style>
        :root { --primary:#FACC15; --on-primary:#0A0A0A; --primary-text:#7E5200; --accent:#0A0A0A; --surface:#FFFDF0; --on-surface:#1A1708; --muted:#5B5643; --line:#E8E2C4; --success:#15803D; --danger:#B91C1C; --warning:#A16207; }
        * { box-sizing:border-box; }
        body { margin:0; font-family:'Cairo', system-ui, sans-serif; background:var(--surface); color:var(--on-surface); line-height:1.6; }
        header { background:var(--accent); color:#fff; padding:10px 16px; display:flex; align-items:center; gap:10px; }
        header img { height:34px; }
        header b { font-weight:900; font-size:1.15rem; color:var(--primary); }
        header span { margin-inline-start:auto; font-size:.8rem; opacity:.85; }
        main { max-width:560px; margin:0 auto; padding:16px; }
        .card { background:#fff; border:1px solid var(--line); border-radius:16px; padding:16px; margin-bottom:14px; }
        .num { font-weight:900; font-size:1.6rem; direction:ltr; unicode-bidi:isolate; }
        /* Cairo glyphs are 1.874em tall: the badge's line height must cover them or Arabic labels spill out of the pill. */
        .badge { display:inline-block; padding:2px 12px; line-height:1.9; white-space:nowrap; border-radius:99px; font-weight:700; background:var(--primary); color:var(--on-primary); }
        .badge.delivered { background:var(--success); color:#fff; } .badge.failed, .badge.returned { background:var(--danger); color:#fff; }
        .muted { color:var(--muted); font-size:.9rem; }
        ol { list-style:none; margin:0; padding:0; }
        ol li { display:flex; gap:12px; align-items:flex-start; padding:6px 0; position:relative; }
        ol li i { flex:0 0 22px; height:22px; border-radius:50%; border:3px solid var(--line); background:#fff; margin-top:3px; }
        ol li.done i { background:var(--primary); border-color:var(--accent); }
        ol li.current b { font-weight:900; }
        ol li small { margin-inline-start:auto; color:var(--muted); direction:ltr; }
        .msg { background:#FEF2F2; color:#7F1D1D; border-radius:12px; padding:12px; margin-top:10px; }
        .pay { font-weight:700; font-size:1.05rem; color:var(--primary-text); }
        [hidden] { display:none !important; } /* E2E: a.call {display:flex} overrode the hidden attribute */
        a.call { display:flex; justify-content:center; align-items:center; gap:8px; min-height:52px; border-radius:12px; background:var(--primary); color:var(--on-primary); font-weight:900; text-decoration:none; font-size:1.1rem; margin-top:12px; }
        #map { height:260px; border-radius:12px; margin-top:8px; background:#EEE9CF; }
        .live { display:inline-flex; align-items:center; gap:6px; font-size:.8rem; }
        .live::before { content:''; width:8px; height:8px; border-radius:50%; background:var(--muted); }
        .live.on::before { background:var(--success); }
        footer { text-align:center; padding:8px 16px 24px; }
    </style>
</head>
<body>
<header>
    <img src="{{ asset('brand/logo-mark.svg') }}" alt="" width="34" height="34">
    <b>وصّل</b>
    <span>{{ __('wassel.public.title') }}</span>
</header>
<main id="app">
    <section class="card">
        <div class="muted">{{ __('wassel.public.order', ['number' => '']) }}</div>
        <div class="num" id="number">{{ $data['number'] }}</div>
        <div style="margin-top:6px"><span id="badge" class="badge {{ $data['status'] }}">{{ $data['status_label'] }}</span></div>
        <p class="muted" style="margin:.5rem 0 0">
            <span id="merchant">{{ __('wassel.public.from', ['merchant' => $data['merchant']]) }}</span> ·
            <span>{{ __('wassel.public.zone', ['zone' => $data['zone']]) }}</span>
        </p>
        <div id="message" class="msg" @if (! $data['message']) hidden @endif>{{ $data['message'] }}</div>
    </section>

    <section class="card">
        <ol id="steps">
            @foreach ($data['steps'] as $s)
                <li class="{{ $s['done'] ? 'done' : '' }}"><i></i><b>{{ $s['label'] }}</b><small>{{ $s['at'] }}</small></li>
            @endforeach
        </ol>
        <p class="muted" style="margin:.5rem 0 0">
            <span id="updated">{{ __('wassel.public.last_update', ['time' => $data['updated_at_label']]) }}</span> ·
            <span id="conn" class="live">{{ __('wassel.public.auto_refresh') }}</span>
        </p>
    </section>

    <section class="card" id="driverCard" @if (! $data['driver']) hidden @endif>
        <div id="driverName"><b>{{ $data['driver'] ? __('wassel.public.driver', ['name' => $data['driver']['first_name']]) : '' }}</b>
            <span class="muted">{{ $data['driver']['vehicle'] ?? '' }}</span></div>
        <a id="call" class="call" href="tel:{{ $data['driver']['phone'] ?? '' }}" @if (empty($data['driver']['phone'])) hidden @endif>📞 {{ __('wassel.public.call') }}</a>
    </section>

    <section class="card" id="mapCard">
        <b>{{ __('wassel.public.map_title') }}</b>
        <div id="map" @if (! $data['location']) hidden @endif></div>
        <p class="muted" id="mapHidden" @if ($data['location']) hidden @endif>{{ __('wassel.public.map_hidden') }}</p>
    </section>

    <section class="card">
        <div class="pay" id="pay">{{ $data['amount_to_pay_label'] }}</div>
        <p class="muted" style="margin:.25rem 0 0">{{ __('wassel.public.privacy') }}</p>
    </section>
</main>
<footer class="muted">{{ __('wassel.public.powered') }}</footer>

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
            marker = L.circleMarker(ll, { radius: 11, color: '#0A0A0A', weight: 3, fillColor: '#FACC15', fillOpacity: 1 }).addTo(map);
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
        if (DATA.status === 'delivered' || DATA.status === 'returned') return;
        tick += 20; if (!socketOpen || tick % 120 === 0) refresh();
    }, 20000);

    showMap(DATA.location); connect();
})();
</script>
</body>
</html>
