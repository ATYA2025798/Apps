<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title')، {{ config('academia.academy_name') }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}">
    {{-- Kept inline and without scripts: these pages must stay light for weak connections. Rules in docs/DESIGN.md. --}}
    <style>
        :root { --night:#262354; --hall:#37337f; --action:#3730a3; --here:#f59e0b; --ground:#eeeef3; --card:#fff; --line:#d9d9e4; --ink:#1c1a3d; --text:#3c3b58; --mute:#64637f; --bad:#b3261e; --good:#17784a; }
        * { box-sizing:border-box; }
        body { margin:0; font-family:'IBM Plex Sans Arabic', system-ui, sans-serif; font-variant-numeric:tabular-nums; background:var(--ground); color:var(--text); line-height:1.7; min-height:100vh; display:flex; flex-direction:column; }
        a { color:var(--action); }
        a, button, input, select, textarea { font:inherit; }
        :focus-visible { outline:2px solid var(--action); outline-offset:2px; }
        .wrap { width:100%; max-width:70rem; margin:0 auto; padding-inline:clamp(1rem, 4vw, 2rem); }
        .top { background:var(--card); border-bottom:1px solid var(--line); }
        .top .wrap { display:flex; align-items:center; min-height:4.25rem; }
        .top img { display:block; height:2.5rem; }
        main { flex:1; padding-block:clamp(1.5rem, 4vw, 2.75rem) 3.5rem; }
        h1, h2, h3 { color:var(--ink); line-height:1.35; margin:0; }
        h1 { font-size:clamp(1.75rem, 4.5vw, 2.625rem); font-weight:700; }
        h2 { font-size:1.25rem; }
        p { margin:0; }
        .mute { color:var(--mute); }
        .panel { background:var(--card); border:1px solid var(--line); border-radius:6px; }
        .btn { display:inline-flex; justify-content:center; align-items:center; min-height:3rem; padding:0 1.5rem; border:0; border-radius:5px; background:var(--action); color:#fff; font-weight:600; cursor:pointer; text-decoration:none; }
        .btn:hover { background:#2a2580; }
        .btn:active { transform:scale(.985); }
        label { display:block; font-weight:500; margin:1rem 0 .25rem; color:var(--ink); }
        input, select, textarea { width:100%; padding:.625rem .75rem; border:1px solid #b9b8cd; border-radius:5px; background:#fff; color:var(--ink); min-height:3rem; }
        .error, .ok { padding:.75rem 1rem; border-radius:5px; margin-bottom:1rem; }
        .error { background:#fbe6e4; color:#8b1c15; }
        .ok { background:#dff3e7; color:#0f5a36; }
        /* Honeypot: visually hidden in place (no off-screen offset, which widened the RTL page). */
        .hp { position:absolute; width:1px; height:1px; min-height:0; padding:0; margin:-1px; border:0; overflow:hidden; clip:rect(0 0 0 0); clip-path:inset(50%); white-space:nowrap; opacity:0; }
        .bottom { border-top:1px solid var(--line); padding-block:1.25rem; font-size:.875rem; color:var(--mute); }
    </style>
    @stack('head')
</head>
<body>
<header class="top"><div class="wrap"><a href="{{ route('catalog.index') }}"><img src="{{ asset('brand/logo.svg') }}" alt="{{ config('academia.academy_name') }}"></a></div></header>
@yield('hero')
<main class="wrap">
    @yield('content')
</main>
<footer class="bottom"><div class="wrap">{{ config('academia.academy_name') }}</div></footer>
</body>
</html>
