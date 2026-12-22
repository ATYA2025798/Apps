<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('admin.live.title') }}، {{ $s->group->code }}</title>
    <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}">
    <style>
        * { box-sizing:border-box; }
        html, body { margin:0; height:100%; }
        body { font-family:'IBM Plex Sans Arabic', system-ui, sans-serif; font-variant-numeric:tabular-nums; background:#262354; color:#fff; display:flex; flex-direction:column; }
        header { display:flex; align-items:center; justify-content:space-between; gap:2rem; padding:3vh 4vw 0; }
        header img { height:6.5vh; }
        header h1 { margin:0; font-size:4vh; font-weight:700; line-height:1.4; }
        header .sub { color:#cfcdea; font-size:2.5vh; }
        .stage { flex:1; min-height:0; display:grid; grid-template-columns:auto minmax(0, 1fr); gap:5vw; padding:3vh 4vw 4vh; align-items:center; }
        .code { width:min(74vh, 46vw); perspective:160vh; }
        .qr { background:#fff; border-radius:1vh; padding:2.5vh; aspect-ratio:1; display:grid; place-items:center; box-shadow:0 2.5vh 6vh rgb(12 10 40 / .45); }
        .qr svg { display:block; width:100%; height:100%; }
        .qr.turn { animation:turn .5s cubic-bezier(.3, 0, .2, 1); }
        @keyframes turn { from { transform:rotateY(-88deg); } }
        .qr.closed { background:#35316d; box-shadow:none; font-size:4vh; text-align:center; }
        .left { height:.9vh; margin-top:2vh; background:#423e7d; overflow:hidden; }
        .left i { display:block; height:100%; width:100%; background:#cfcdea; transition:width 1s linear; }
        .count { margin:0; font-size:4vh; line-height:1.15; }
        .count b { font-size:17vh; font-weight:700; line-height:1; color:#f59e0b; }
        .seats { display:flex; flex-wrap:wrap; gap:1vh; margin:3vh 0; }
        .seats i { width:4.2vh; height:4.2vh; border-radius:.7vh; background:#4b4792; transition:background-color .3s; }
        .seats i.on { background:#f59e0b; animation:sit .45s cubic-bezier(.2, 1.4, .4, 1); }
        @keyframes sit { from { transform:translateY(-3vh) scale(.6); } }
        .hint { margin:0; font-size:3vh; line-height:1.5; }
        ul { list-style:none; padding:0; margin:2.5vh 0 0; font-size:2.5vh; }
        li { display:flex; justify-content:space-between; gap:2rem; padding:.9vh 0; border-top:1px solid #423e7d; }
        li span { color:#cfcdea; }
        .offline { position:fixed; inset-block-end:2vh; inset-inline-start:4vw; background:#b3261e; padding:1vh 2vh; border-radius:.6vh; font-size:2.4vh; display:none; }
        @media (max-aspect-ratio:1/1) { .stage { grid-template-columns:1fr; align-content:start; } .code { width:min(100%, 60vh); margin:0 auto; } .count b { font-size:9vh; } }
        @media (prefers-reduced-motion:reduce) { .qr.turn, .seats i.on { animation:none; } }
    </style>
</head>
<body>
<header>
    <div>
        <h1>{{ $s->group->course->title }}</h1>
        <div class="sub">{{ collect([$s->group->code, $s->group->room?->name, $s->topic])->filter()->implode('، ') }}</div>
    </div>
    <img src="{{ asset('brand/logo-on-dark.svg') }}" alt="">
</header>
<div class="stage">
    <div class="code">
        <div id="qr" class="qr" role="img" aria-label="QR"></div>
        <div class="left" aria-hidden="true"><i id="bar"></i></div>
    </div>
    <div>
        <p class="count"><b id="present">0</b> {{ __('admin.live.present') }} {{ __('admin.live.of') }} <span id="enrolled">0</span></p>
        <div id="seats" class="seats" aria-hidden="true"></div>
        <p class="hint">{{ __('admin.live.scan_hint') }}</p>
        <ul id="recent"></ul>
    </div>
</div>
<div id="offline" class="offline" role="status">{{ __('admin.live.offline') }}</div>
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
            const seats = document.getElementById('seats');
            const wanted = Math.min(60, d.enrolled);
            while (seats.children.length < wanted) seats.appendChild(document.createElement('i'));
            while (seats.children.length > wanted) seats.lastChild.remove();
            [...seats.children].forEach((el, i) => el.classList.toggle('on', i < d.present));
            const ul = document.getElementById('recent');
            ul.innerHTML = '';
            (d.recent || []).forEach(r => { const li = document.createElement('li'); li.textContent = r.name; const t = document.createElement('span'); t.textContent = r.time || ''; t.dir = 'ltr'; li.appendChild(t); ul.appendChild(li); });
            const qr = document.getElementById('qr');
            if (!d.open) { qr.className = 'qr closed'; qr.textContent = closedText; return; }
            if (d.svg) { qr.className = 'qr'; qr.innerHTML = d.svg; void qr.offsetWidth; qr.className = 'qr turn'; lastQr = Date.now(); }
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
