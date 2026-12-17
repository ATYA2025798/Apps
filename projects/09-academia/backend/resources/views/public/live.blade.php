<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('admin.live.title') }} — {{ $s->group->code }}</title>
    <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}">
    <style>
        * { box-sizing:border-box; }
        html, body { margin:0; height:100%; }
        body { font-family:'IBM Plex Sans Arabic', system-ui, sans-serif; background:#0E0D24; color:#E7E6FF; display:flex; flex-direction:column; }
        header { display:flex; align-items:center; justify-content:space-between; gap:16px; padding:2vh 3vw; }
        header img { height:6vh; }
        header h1 { margin:0; font-size:3.2vh; font-weight:600; }
        header .sub { opacity:.75; font-size:2.2vh; }
        .stage { flex:1; display:grid; grid-template-columns: minmax(0, 1.2fr) minmax(0, 1fr); gap:3vw; padding:0 3vw 3vh; align-items:center; }
        .qr { background:#fff; border-radius:3vh; padding:2vh; aspect-ratio:1; width:min(72vh, 100%); justify-self:center; display:flex; align-items:center; justify-content:center; position:relative; }
        .qr svg { width:100%; height:100%; }
        .qr.closed { background:#26244A; color:#E7E6FF; font-size:4vh; text-align:center; }
        .ring { height:1.2vh; background:#26244A; border-radius:99px; overflow:hidden; width:min(72vh, 100%); justify-self:center; margin-top:2vh; }
        .ring i { display:block; height:100%; background:#F59E0B; width:100%; transition: width 1s linear; }
        .count { font-size:16vh; font-weight:700; line-height:1; color:#F59E0B; font-variant-numeric:tabular-nums; }
        .count small { font-size:5vh; color:#A3B0FF; }
        .hint { font-size:3vh; margin-top:2vh; }
        ul { list-style:none; padding:0; margin:3vh 0 0; font-size:2.6vh; }
        li { padding:.6vh 0; border-bottom:1px solid #26244A; display:flex; justify-content:space-between; }
        .offline { position:fixed; bottom:2vh; left:2vh; background:#B91C1C; color:#fff; padding:1vh 2vh; border-radius:1vh; display:none; }
        @media (max-aspect-ratio: 1/1) { .stage { grid-template-columns:1fr; } }
    </style>
</head>
<body>
<header>
    <div>
        <h1>{{ $s->group->course->title }}</h1>
        <div class="sub">{{ collect([$s->group->code, $s->group->room?->name, $s->topic])->filter()->implode(' · ') }}</div>
    </div>
    <img src="{{ asset('brand/logo-on-dark.svg') }}" alt="">
</header>
<div class="stage">
    <div>
        <div id="qr" class="qr" aria-label="QR"></div>
        <div class="ring"><i id="bar"></i></div>
    </div>
    <div>
        <div class="count"><span id="present">0</span> <small>/ <span id="enrolled">0</span> {{ __('admin.live.present') }}</small></div>
        <div class="hint">📱 {{ __('admin.live.scan_hint') }}</div>
        <ul id="recent"></ul>
    </div>
</div>
<div id="offline" class="offline">⚠︎ offline</div>
<script>
(() => {
    const frameUrl = @json(route('live.frame', $s));
    const rotate = {{ $rotate }} * 1000;
    const closedText = @json(__('admin.live.closed'));
    let lastQr = 0;
    async function tick() {
        const fresh = Date.now() - lastQr >= rotate;
        try {
            const res = await fetch(frameUrl + '?fresh=' + (fresh ? 1 : 0), { headers: { 'Accept': 'application/json' }, credentials: 'same-origin', cache: 'no-store' });
            if (!res.ok) throw new Error(res.status);
            const d = await res.json();
            document.getElementById('offline').style.display = 'none';
            document.getElementById('present').textContent = d.present;
            document.getElementById('enrolled').textContent = d.enrolled;
            const ul = document.getElementById('recent');
            ul.innerHTML = '';
            (d.recent || []).forEach(r => { const li = document.createElement('li'); li.textContent = r.name; const t = document.createElement('span'); t.textContent = r.time || ''; t.dir = 'ltr'; li.appendChild(t); ul.appendChild(li); });
            const qr = document.getElementById('qr');
            if (!d.open) { qr.className = 'qr closed'; qr.textContent = closedText; return; }
            if (d.svg) { qr.className = 'qr'; qr.innerHTML = d.svg; lastQr = Date.now(); }
        } catch (e) {
            document.getElementById('offline').style.display = 'block';
        }
    }
    function bar() {
        const left = Math.max(0, rotate - (Date.now() - lastQr));
        document.getElementById('bar').style.width = (left / rotate * 100) + '%';
    }
    tick(); setInterval(tick, 3000); setInterval(bar, 1000);
})();
</script>
</body>
</html>
