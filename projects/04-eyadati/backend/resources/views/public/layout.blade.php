<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') — عيادتي</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}">
    {{-- Brand tokens (brand/tokens.json). Kept inline: these pages must stay light for weak connections. --}}
    <style>
        :root { --primary:#0369A1; --on-primary:#fff; --accent:#14B8A6; --surface:#F0F9FF; --on-surface:#0C1E2C; --muted:#4B6072; --danger:#B91C1C; --success:#15803D; --warning:#B45309; --radius:12px; }
        * { box-sizing: border-box; }
        body { margin:0; font-family:'IBM Plex Sans Arabic', system-ui, sans-serif; background:var(--surface); color:var(--on-surface); line-height:1.6; }
        header { background:var(--primary); color:var(--on-primary); padding:12px 16px; display:flex; align-items:center; gap:12px; }
        header img { height:36px; background:#fff; border-radius:8px; padding:2px; }
        header h1 { font-size:1.05rem; margin:0; font-weight:600; }
        main { max-width:560px; margin:0 auto; padding:16px; }
        .card { background:#fff; border-radius:var(--radius); padding:16px; margin-bottom:16px; box-shadow:0 1px 3px rgba(12,30,44,.08); }
        label { display:block; font-weight:500; margin:12px 0 4px; }
        input, select { width:100%; font:inherit; padding:12px; border:1px solid #CBD5E1; border-radius:10px; background:#fff; min-height:48px; }
        button, .btn { display:inline-flex; justify-content:center; align-items:center; width:100%; min-height:52px; margin-top:16px; border:0; border-radius:10px; background:var(--primary); color:var(--on-primary); font:inherit; font-weight:600; font-size:1.05rem; cursor:pointer; text-decoration:none; }
        .btn-danger { background:var(--danger); }
        .slots { display:grid; grid-template-columns:repeat(auto-fill, minmax(84px, 1fr)); gap:8px; margin-top:8px; }
        .slots label { margin:0; }
        .slots input { position:absolute; opacity:0; width:1px; height:1px; }
        .slots span { display:flex; justify-content:center; align-items:center; min-height:48px; border:1px solid #CBD5E1; border-radius:10px; background:#fff; direction:ltr; cursor:pointer; }
        .slots input:checked + span { background:var(--primary); color:#fff; border-color:var(--primary); }
        .slots input:focus-visible + span { outline:3px solid var(--accent); }
        .muted { color:var(--muted); font-size:.9rem; }
        .error { background:#FEE2E2; color:#7F1D1D; padding:12px; border-radius:10px; margin-bottom:12px; }
        .ok { background:#DCFCE7; color:#14532D; padding:12px; border-radius:10px; margin-bottom:12px; }
        .big { font-size:4.5rem; font-weight:700; color:var(--primary); line-height:1; text-align:center; }
        .grid2 { display:grid; grid-template-columns:1fr 1fr; gap:12px; text-align:center; }
        .grid2 b { display:block; font-size:1.6rem; color:var(--primary); }
        .bar { height:10px; background:#E2E8F0; border-radius:99px; overflow:hidden; margin-top:12px; }
        .bar i { display:block; height:100%; background:var(--accent); }
        .ltr { direction:ltr; unicode-bidi:embed; }
        footer { text-align:center; padding:16px; }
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
<footer class="muted">{{ __('eyadati.public.no_medical') }}</footer>
</body>
</html>
