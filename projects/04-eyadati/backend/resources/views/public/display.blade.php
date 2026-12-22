<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ __('eyadati.public.display_title') }}، {{ $clinic->name }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}">
    <style>
        /* Read from the far wall: one lit box per door, the seats in serving order below it. Coral only while a number is being called. */
        :root { --night:#0a2a3c; --desk:#0e3a50; --line:#1d4a61; --mute:#a9c3d0; --called:#ff8a5c; }
        * { box-sizing:border-box; margin:0; }
        html, body { height:100%; background:var(--desk); color:#fff; font-family:'IBM Plex Sans Arabic', system-ui, sans-serif; font-variant-numeric:tabular-nums; overflow:hidden; }
        body { display:flex; flex-direction:column; }
        .top { display:flex; align-items:center; justify-content:space-between; gap:3vw; padding:2vh 2.5vw; background:var(--night); }
        .top h1 { font-size:3.2vh; font-weight:600; }
        .top div { display:flex; align-items:baseline; gap:2vw; }
        .clock { font-size:4.4vh; font-weight:700; direction:ltr; }
        .status { font-size:2vh; color:var(--mute); }
        .grid { flex:1; min-height:0; display:grid; grid-template-columns:repeat(var(--cols, 3), minmax(0, 1fr)); }
        .doc { display:flex; flex-direction:column; padding:3vh 2vw; border-inline-start:1px solid var(--line); }
        .doc:first-child { border-inline-start:0; }
        .doc h2 { font-size:4.2vh; line-height:1.3; font-weight:600; }
        .room { color:var(--mute); font-size:2.8vh; }
        .box { flex:1; min-height:0; display:grid; place-items:center; margin:2.5vh 0; border-radius:1.2vh; background:#06202e; font-size:min(20vw, 34vh); line-height:1; font-weight:700; transition:background-color .3s, color .3s; }
        .box.idle { font-size:3.4vh; font-weight:500; color:var(--mute); }
        .box.called { background:var(--called); color:#2a0d02; animation:lamp 1.6s ease-in-out infinite; }
        @keyframes lamp { 50% { background:#ffa680; } }
        .label { font-size:2.6vh; color:var(--mute); }
        .next { display:flex; gap:.8vw; margin-top:1vh; min-height:9vh; }
        .next span { flex:0 1 6vw; display:grid; place-items:center; height:9vh; border-radius:1vh 1vh .5vh .5vh; background:#e6eef1; color:var(--night); font-size:5vh; font-weight:700; }
        .overlay { position:fixed; inset:0; z-index:5; display:grid; align-content:center; justify-items:center; background:var(--called); color:#2a0d02; opacity:0; visibility:hidden; transition:opacity .25s, visibility .25s; }
        .overlay.show { opacity:1; visibility:visible; }
        .overlay .n { font-size:56vh; font-weight:700; line-height:1; }
        .overlay .t { font-size:7.5vh; font-weight:600; }
        #sound { position:fixed; top:1.9vh; left:50%; transform:translateX(-50%); z-index:6; padding:1.2vh 1.6vw; border:0; border-radius:.8vh; background:#fff; color:var(--night); font:inherit; font-size:2.2vh; font-weight:600; cursor:pointer; }
        @media (prefers-reduced-motion:reduce) { .box.called { animation:none; } }
        @media (max-width:48rem) { html, body { height:auto; overflow:auto; } .grid { grid-template-columns:1fr; } .doc { border-inline-start:0; border-top:1px solid var(--line); padding-inline:1.25rem; } .box { min-height:12rem; font-size:8rem; } .next span { flex-basis:3.5rem; } }
    </style>
</head>
<body>
<div class="top">
    <h1>{{ $clinic->name }}</h1>
    <div><span id="conn" class="status">{{ __('eyadati.public.polling') }}</span><span class="clock" id="clock"></span></div>
</div>
<div class="grid" id="grid" aria-live="polite"></div>
<div class="overlay" id="overlay" role="alert"><div class="n" id="ov-n"></div><div class="t" id="ov-t"></div></div>
<button id="sound" type="button">{{ __('eyadati.public.enable_sound') }}</button>

<script>
(function () {
    var STATE_URL = @json($stateUrl);
    var RT = @json($realtime);
    var L = { nobody: @json(__('eyadati.public.display_nobody')), next: @json(__('eyadati.public.display_next')), idle: @json(__('eyadati.public.display_idle')), live: @json(__('eyadati.public.live')), polling: @json(__('eyadati.public.polling')), room: 'غرفة' };
    var state = @json($state);
    var announced = {};   // doctorId -> "number:recalls" already spoken
    var soundOn = false, socket = null, socketOpen = false, queue = [];

    function esc(s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]; }); }

    function render() {
        var docs = state.doctors || [];
        var grid = document.getElementById('grid');
        grid.style.setProperty('--cols', Math.max(1, Math.min(docs.length, 4)));
        grid.innerHTML = docs.map(function (d) {
            var c = d.current;
            return '<section class="doc" id="doc-' + d.doctor.id + '">' +
                '<h2>' + esc(d.doctor.name) + '</h2>' + (d.doctor.room ? '<p class="room">' + L.room + ' ' + esc(d.doctor.room) + '</p>' : '') +
                (c ? '<div class="box' + (c.status === 'called' ? ' called' : '') + '">' + c.number + '</div>' : '<div class="box idle">' + L.idle + '</div>') +
                '<p class="label">' + ((d.next || []).length ? L.next : L.nobody) + '</p><div class="next">' +
                (d.next || []).slice(0, 5).map(function (n) { return '<span>' + n + '</span>'; }).join('') + '</div>' +
                '</section>';
        }).join('');
    }

    // Announce every newly called number (works for both the socket and the polling path).
    function detectCalls(first) {
        (state.doctors || []).forEach(function (d) {
            var c = d.current;
            if (!c || c.status !== 'called') return;
            var key = c.number + ':' + (c.recalls || 0);
            if (announced[d.doctor.id] === key) return;
            announced[d.doctor.id] = key;
            if (!first) announce(c.number, d.doctor.name);
        });
    }

    function announce(number, doctor) {
        var text = 'الرقم ' + number + ' إلى عيادة ' + doctor;
        document.getElementById('ov-n').textContent = number;
        document.getElementById('ov-t').textContent = doctor;
        var ov = document.getElementById('overlay');
        ov.classList.add('show');
        setTimeout(function () { ov.classList.remove('show'); }, 6000);
        if (soundOn) { chime(); setTimeout(function () { speak(text); setTimeout(function () { speak(text); }, 4500); }, 700); }
    }

    function speak(text) {
        if (!('speechSynthesis' in window)) return;
        var u = new SpeechSynthesisUtterance(text);
        u.lang = 'ar-SA'; u.rate = 0.9;
        var v = speechSynthesis.getVoices().filter(function (v) { return v.lang && v.lang.indexOf('ar') === 0; })[0];
        if (v) u.voice = v;
        speechSynthesis.speak(u);
    }

    function chime() {
        try {
            var ctx = new (window.AudioContext || window.webkitAudioContext)();
            [880, 660].forEach(function (f, i) {
                var o = ctx.createOscillator(), g = ctx.createGain();
                o.frequency.value = f; o.connect(g); g.connect(ctx.destination);
                g.gain.setValueAtTime(0.25, ctx.currentTime + i * 0.35);
                g.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + i * 0.35 + 0.3);
                o.start(ctx.currentTime + i * 0.35); o.stop(ctx.currentTime + i * 0.35 + 0.32);
            });
        } catch (e) {}
    }

    function refresh() {
        return fetch(STATE_URL, { headers: { Accept: 'application/json' }, cache: 'no-store' })
            .then(function (r) { if (!r.ok) throw r; return r.json(); })
            .then(function (j) { state = j; render(); detectCalls(false); })
            .catch(function () {});
    }

    // Minimal Pusher-protocol client for Laravel Reverb (public channel, no library needed).
    function connect() {
        if (!RT || !RT.key || !('WebSocket' in window)) return;
        var url = (RT.scheme === 'https' ? 'wss' : 'ws') + '://' + RT.host + ':' + RT.port + '/app/' + RT.key + '?protocol=7&client=js&version=8.4.0&flash=false';
        try { socket = new WebSocket(url); } catch (e) { return retry(); }
        socket.onmessage = function (m) {
            var msg; try { msg = JSON.parse(m.data); } catch (e) { return; }
            if (msg.event === 'pusher:connection_established') {
                socket.send(JSON.stringify({ event: 'pusher:subscribe', data: { channel: RT.channel } }));
            } else if (msg.event === 'pusher_internal:subscription_succeeded') {
                socketOpen = true; setConn(true); refresh();
            } else if (msg.event === 'pusher:ping') {
                socket.send(JSON.stringify({ event: 'pusher:pong', data: {} }));
            } else if (msg.event === 'queue.changed') {
                refresh(); // the event carries one doctor; reload the whole board (cheap, numbers only)
            }
        };
        socket.onclose = socket.onerror = function () { if (socketOpen || socket) { socketOpen = false; setConn(false); socket = null; retry(); } };
    }
    var retryTimer = null;
    function retry() { if (!retryTimer) retryTimer = setTimeout(function () { retryTimer = null; connect(); }, 10000); }
    function setConn(live) { var el = document.getElementById('conn'); el.textContent = live ? L.live : L.polling; }

    // Polling fallback: every 15 s while the socket is down, every 60 s as a safety net when it is up.
    var tick = 0;
    setInterval(function () { tick += 15; if (!socketOpen || tick % 60 === 0) refresh(); }, 15000);

    function clock() { document.getElementById('clock').textContent = new Date().toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit', timeZone: 'Asia/Gaza' }); }
    setInterval(clock, 1000); clock();

    document.getElementById('sound').addEventListener('click', function () {
        soundOn = true; this.style.display = 'none'; chime();
        if ('speechSynthesis' in window) speechSynthesis.getVoices();
        if (document.documentElement.requestFullscreen) document.documentElement.requestFullscreen().catch(function () {});
    });

    render(); detectCalls(true); connect();
})();
</script>
</body>
</html>
