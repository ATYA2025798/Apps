<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ __('eyadati.public.display_title') }} — {{ $clinic->name }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}">
    <style>
        :root { --bg:#08141D; --card:#0F2433; --text:#E3F1FA; --muted:#8FB3CC; --primary:#0369A1; --accent:#14B8A6; --called:#C2410C; }
        * { box-sizing:border-box; }
        html, body { margin:0; height:100%; background:var(--bg); color:var(--text); font-family:'IBM Plex Sans Arabic', system-ui, sans-serif; overflow:hidden; }
        .top { display:flex; align-items:center; justify-content:space-between; padding:1.2vh 2vw; background:var(--primary); }
        .top h1 { margin:0; font-size:3.2vh; font-weight:600; }
        .top .clock { font-size:3.6vh; font-weight:700; direction:ltr; }
        .status { font-size:1.8vh; padding:.3vh 1vw; border-radius:99px; background:rgba(255,255,255,.15); margin-inline-start:1vw; }
        .grid { display:grid; gap:1.5vw; padding:1.5vw; height:calc(100% - 8vh); grid-template-columns:repeat(var(--cols, 3), 1fr); }
        .doc { background:var(--card); border-radius:2vh; padding:2vh 1.5vw; display:flex; flex-direction:column; align-items:center; justify-content:space-between; border:.4vh solid transparent; transition:border-color .3s; }
        .doc.flash { border-color:var(--called); animation:pulse 1s ease-in-out 3; }
        @keyframes pulse { 50% { transform:scale(1.02); } }
        .doc h2 { margin:0; font-size:3.4vh; text-align:center; }
        .room { color:var(--muted); font-size:2.4vh; }
        .label { color:var(--muted); font-size:2.6vh; margin-top:1vh; }
        .num { font-size:min(22vw, 30vh); font-weight:700; line-height:1; color:#fff; font-variant-numeric:tabular-nums; }
        .num.called { color:#FDBA74; }
        .idle { font-size:3vh; color:var(--muted); }
        .next { display:flex; gap:1vw; flex-wrap:wrap; justify-content:center; }
        .next span { background:rgba(20,184,166,.18); color:#99F6E4; border-radius:1vh; padding:.6vh 1.2vw; font-size:3.6vh; font-weight:600; min-width:6vw; text-align:center; }
        .overlay { position:fixed; inset:0; background:rgba(8,20,29,.92); display:none; align-items:center; justify-content:center; flex-direction:column; z-index:5; }
        .overlay.show { display:flex; }
        .overlay .n { font-size:40vh; font-weight:700; color:#FDBA74; line-height:1; }
        .overlay .t { font-size:6vh; }
        #sound { position:fixed; bottom:2vh; left:2vw; z-index:6; font:inherit; font-size:2.2vh; padding:1vh 2vw; border-radius:1vh; border:0; background:var(--accent); color:#062925; cursor:pointer; }
    </style>
</head>
<body>
<div class="top">
    <h1>{{ $clinic->name }} <span id="conn" class="status">{{ __('eyadati.public.polling') }}</span></h1>
    <div class="clock" id="clock"></div>
</div>
<div class="grid" id="grid" aria-live="polite"></div>
<div class="overlay" id="overlay" role="alert"><div class="n" id="ov-n"></div><div class="t" id="ov-t"></div></div>
<button id="sound" type="button">🔊 {{ __('eyadati.public.enable_sound') }}</button>

<script>
(function () {
    var STATE_URL = @json($stateUrl);
    var RT = @json($realtime);
    var L = { now: @json(__('eyadati.public.display_now')), next: @json(__('eyadati.public.display_next')), idle: @json(__('eyadati.public.display_idle')), live: @json(__('eyadati.public.live')), polling: @json(__('eyadati.public.polling')), room: 'غرفة' };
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
                '<div><h2>' + esc(d.doctor.name) + '</h2>' + (d.doctor.room ? '<div class="room" style="text-align:center">' + L.room + ' ' + esc(d.doctor.room) + '</div>' : '') + '</div>' +
                '<div style="text-align:center"><div class="label">' + L.now + '</div>' +
                (c ? '<div class="num' + (c.status === 'called' ? ' called' : '') + '">' + c.number + '</div>' : '<div class="idle">' + L.idle + '</div>') + '</div>' +
                '<div style="text-align:center"><div class="label">' + L.next + '</div><div class="next">' +
                (d.next || []).slice(0, 4).map(function (n) { return '<span>' + n + '</span>'; }).join('') + '</div></div>' +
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
            if (!first) announce(c.number, d.doctor.name, d.doctor.id);
        });
    }

    function announce(number, doctor, doctorId) {
        var text = 'الرقم ' + number + ' إلى عيادة ' + doctor;
        var el = document.getElementById('doc-' + doctorId);
        if (el) { el.classList.remove('flash'); void el.offsetWidth; el.classList.add('flash'); }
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
