<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="no-referrer">
    <title>@yield('title') — {{ config('siyanati.shop.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}">
    {{-- Brand tokens (brand/tokens.json). Kept inline: the page must stay light for weak connections. --}}
    <style>
        :root { --primary:#334155; --on-primary:#fff; --accent:#06B6D4; --accent-text:#0E7490; --surface:#F8FAFC; --on-surface:#0F172A; --muted:#526077; --danger:#B91C1C; --success:#15803D; --warning:#B45309; --radius:12px; }
        * { box-sizing: border-box; }
        body { margin:0; font-family:'IBM Plex Sans Arabic', system-ui, sans-serif; background:var(--surface); color:var(--on-surface); line-height:1.6; }
        header { background:var(--primary); color:var(--on-primary); padding:12px 16px; display:flex; align-items:center; gap:12px; border-bottom:3px solid var(--accent); }
        header img { height:36px; background:#fff; border-radius:8px; padding:2px; }
        header h1 { font-size:1.05rem; margin:0; font-weight:600; }
        main { max-width:560px; margin:0 auto; padding:16px; }
        .card { background:#fff; border-radius:var(--radius); padding:16px; margin-bottom:16px; box-shadow:0 1px 3px rgba(15,23,42,.08); }
        h2 { font-size:1.1rem; margin:0 0 8px; }
        label { display:block; font-weight:500; margin:12px 0 4px; }
        textarea { width:100%; font:inherit; padding:10px; border:1px solid #CBD5E1; border-radius:10px; min-height:64px; }
        button { display:inline-flex; justify-content:center; align-items:center; width:100%; min-height:52px; margin-top:12px; border:0; border-radius:10px; background:var(--success); color:#fff; font:inherit; font-weight:600; font-size:1.05rem; cursor:pointer; }
        button.reject { background:#fff; color:var(--danger); border:2px solid var(--danger); }
        button:focus-visible { outline:3px solid var(--accent); outline-offset:2px; }
        .muted { color:var(--muted); font-size:.9rem; }
        .error { background:#FEE2E2; color:#7F1D1D; padding:12px; border-radius:10px; margin-bottom:12px; }
        .ok { background:#DCFCE7; color:#14532D; padding:12px; border-radius:10px; margin-bottom:12px; }
        .warn { background:#FEF3C7; color:#78350F; padding:12px; border-radius:10px; margin-bottom:12px; }
        .badge { display:inline-block; padding:4px 12px; border-radius:99px; color:#fff; font-weight:600; }
        .steps { display:grid; grid-template-columns:repeat(6,1fr); gap:4px; margin:12px 0 4px; }
        .steps i { height:8px; border-radius:99px; background:#E2E8F0; }
        .steps i.on { background:var(--accent); }
        .row { display:flex; justify-content:space-between; gap:8px; padding:6px 0; border-bottom:1px dashed #E2E8F0; }
        .row:last-child { border-bottom:0; }
        .total { font-weight:700; font-size:1.1rem; }
        ol.timeline { list-style:none; padding:0; margin:0; }
        ol.timeline li { position:relative; padding:0 18px 14px 0; border-right:2px solid #E2E8F0; }
        ol.timeline li::before { content:''; position:absolute; right:-7px; top:6px; width:12px; height:12px; border-radius:50%; background:var(--c, var(--primary)); }
        ol.timeline li:last-child { border-right-color:transparent; }
        .ltr { direction:ltr; unicode-bidi:embed; }
        footer { text-align:center; padding:16px; }
        a { color:var(--accent-text); }
    </style>
</head>
<body>
<header>
    <img src="{{ asset('brand/logo-mark.svg') }}" alt="" width="36" height="36">
    <h1>@yield('heading')</h1>
</header>
<main>
    @yield('content')
</main>
<footer class="muted">{{ __('siyanati.track.privacy') }}</footer>
</body>
</html>
