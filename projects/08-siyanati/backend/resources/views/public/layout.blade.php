<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="no-referrer">
    <title>@yield('title')، {{ config('siyanati.shop.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}">
    {{-- Brand tokens (brand/tokens.json). Kept inline: the page must stay light for weak connections. --}}
    <style>
        :root { --night:#232e3a; --desk:#2d5870; --lit:#22d3ee; --ground:#eef1f3; --ink:#1b2530; --text:#38444f; --muted:#5d6b78; --line:#e1e7ec; --bad:#b3261e; --good:#17784a; }
        * { box-sizing:border-box; }
        body { margin:0; font-family:'IBM Plex Sans Arabic', system-ui, sans-serif; background:var(--ground); color:var(--text); line-height:1.65; font-variant-numeric:tabular-nums; }
        header { max-width:560px; margin:0 auto; padding:14px 16px; display:flex; align-items:center; gap:10px; }
        header img { height:32px; width:32px; }
        header h1 { font-size:1rem; margin:0; font-weight:600; color:var(--ink); }
        main { max-width:560px; margin:0 auto; padding:0 16px 16px; }
        .now { background:var(--night); color:#c6d0da; border-radius:7px; overflow:hidden; margin-bottom:14px; }
        .now > div:first-child { display:flex; align-items:center; gap:20px; padding:20px; background:var(--desk) linear-gradient(#ffffff14 1px, #0000 1px) 0 0/100% 24px; color:#dbe8ef; }
        .now svg { flex:none; }
        .now h2 { margin:0; font-size:1.5rem; line-height:1.45; color:#fff; }
        .now p { margin:0; }
        .steps { display:grid; grid-template-columns:repeat(6,1fr); gap:3px; }
        .steps i { height:7px; background:#475969; }
        .steps i.on { background:#c6d0da; }
        .ready .steps i.on { background:var(--lit); }
        .now dl { display:flex; flex-wrap:wrap; gap:8px 32px; margin:0; padding:14px 20px 18px; }
        .now dt { font-size:.85rem; } .now dd { margin:0; font-weight:600; color:#fff; }
        .card { background:#fff; border-radius:7px; padding:18px 20px; margin-bottom:14px; box-shadow:0 0 0 1px #d6dde3; }
        .card h2 { font-size:1.05rem; margin:0 0 6px; color:var(--ink); }
        .card p { margin:6px 0 0; }
        label { display:block; font-weight:500; margin:16px 0 4px; }
        textarea { width:100%; font:inherit; padding:10px; border:1px solid #9aa8b4; border-radius:6px; min-height:64px; }
        button { width:100%; min-height:52px; margin-top:12px; border:0; border-radius:6px; background:var(--good); color:#fff; font:inherit; font-weight:600; font-size:1.05rem; cursor:pointer; }
        button.reject { margin-top:8px; background:none; color:var(--bad); }
        :focus-visible { outline:3px solid #1f5c85; outline-offset:2px; }
        .muted { color:var(--muted); font-size:.9rem; }
        .error, .ok, .warn { padding:11px 14px; border-radius:6px; margin:0 0 14px; font-weight:500; }
        .error { background:#fbe3e1; color:#7d1812; } .ok { background:#dbf0e4; color:#0e5232; } .warn { background:#f8ead0; color:#6d4503; }
        .card .ok, .card .warn { margin:14px 0 0; }
        .row { display:flex; justify-content:space-between; gap:12px; padding:8px 0; border-top:1px solid var(--line); }
        .row:first-of-type { border-top:0; }
        .row span:last-child { white-space:nowrap; unicode-bidi:isolate; }
        .total { font-weight:700; font-size:1.25rem; color:var(--ink); border-top:2px solid var(--ink); }
        ol { list-style:none; padding:0; margin:8px 0 0; }
        li { position:relative; padding-inline-start:24px; padding-bottom:14px; }
        li::before { content:''; position:absolute; inset-inline-start:0; top:8px; width:10px; height:10px; border-radius:2px; background:#4c6178; }
        li::after { content:''; position:absolute; inset-inline-start:4px; top:18px; bottom:-8px; width:2px; background:var(--line); }
        li:last-child { padding-bottom:0; } li:last-child::after { display:none; }
        .ready li:first-child::before { background:var(--lit); }
        li b { color:var(--ink); }
        .ltr { direction:ltr; unicode-bidi:isolate; }
        footer { text-align:center; padding:8px 16px 24px; }
        a { color:#1f5c85; font-weight:600; }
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
