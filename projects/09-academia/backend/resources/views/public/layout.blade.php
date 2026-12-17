<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') — {{ config('academia.academy_name') }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}">
    {{-- Brand tokens (brand/tokens.json). Kept inline: these pages must stay light for weak connections. --}}
    <style>
        :root { --primary:#3730A3; --on-primary:#fff; --accent:#F59E0B; --on-accent:#1F1300; --surface:#F5F5FF; --on-surface:#15133A; --muted:#55537A; --danger:#B91C1C; --success:#15803D; --warning:#B45309; --radius:12px; }
        * { box-sizing: border-box; }
        body { margin:0; font-family:'IBM Plex Sans Arabic', system-ui, sans-serif; background:var(--surface); color:var(--on-surface); line-height:1.6; }
        header { background:var(--primary); color:var(--on-primary); padding:12px 16px; display:flex; align-items:center; gap:12px; }
        header a { color:inherit; text-decoration:none; display:flex; align-items:center; gap:12px; }
        header img { height:36px; background:#fff; border-radius:8px; padding:2px; }
        header h1 { font-size:1.05rem; margin:0; font-weight:600; }
        main { max-width:880px; margin:0 auto; padding:16px; }
        .card { background:#fff; border-radius:var(--radius); padding:16px; margin-bottom:16px; box-shadow:0 1px 3px rgba(21,19,58,.08); }
        .cards { display:grid; gap:16px; grid-template-columns:repeat(auto-fill, minmax(250px, 1fr)); }
        .cards .card { margin:0; display:flex; flex-direction:column; }
        .cards .card h3 { margin:.25rem 0; font-size:1.05rem; }
        .cards .card .grow { flex:1; }
        label { display:block; font-weight:500; margin:12px 0 4px; }
        input, select, textarea { width:100%; font:inherit; padding:12px; border:1px solid #C7C9E0; border-radius:10px; background:#fff; min-height:48px; }
        button, .btn { display:inline-flex; justify-content:center; align-items:center; width:100%; min-height:48px; margin-top:12px; border:0; border-radius:10px; background:var(--primary); color:var(--on-primary); font:inherit; font-weight:600; cursor:pointer; text-decoration:none; }
        .btn-accent { background:var(--accent); color:var(--on-accent); }
        .chip { display:inline-block; padding:2px 10px; border-radius:99px; background:rgba(55,48,163,.08); color:var(--primary); font-size:.8rem; text-decoration:none; margin:0 0 6px 6px; }
        .chip.on { background:var(--primary); color:#fff; }
        .muted { color:var(--muted); font-size:.9rem; }
        .price { font-weight:700; color:var(--primary); font-size:1.1rem; }
        .error { background:#FEE2E2; color:#7F1D1D; padding:12px; border-radius:10px; margin-bottom:12px; }
        .ok { background:#DCFCE7; color:#14532D; padding:12px; border-radius:10px; margin-bottom:12px; }
        .ltr { direction:ltr; unicode-bidi:embed; }
        /* Honeypot: visually hidden in place (no off-screen offset, which widened the RTL page). */
        .hp { position:absolute; width:1px; height:1px; min-height:0; padding:0; margin:-1px; border:0; overflow:hidden; clip:rect(0 0 0 0); clip-path:inset(50%); white-space:nowrap; opacity:0; }
        table { width:100%; border-collapse:collapse; }
        td { padding:8px 4px; border-top:1px solid #E5E7F5; }
        footer { text-align:center; padding:16px; }
    </style>
    @stack('head')
</head>
<body>
<header>
    <a href="{{ route('catalog.index') }}">
        <img src="{{ asset('brand/logo-mark.svg') }}" alt="" width="36" height="36">
        <h1>@yield('heading', config('academia.academy_name'))</h1>
    </a>
</header>
<main>
    @yield('content')
</main>
<footer class="muted">{{ config('academia.academy_name') }}</footer>
</body>
</html>
