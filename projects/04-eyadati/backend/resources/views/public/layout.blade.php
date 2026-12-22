<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0a2a3c">
    <title>@yield('title')، عيادتي</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}">
    {{-- Same colours as the panel (docs/DESIGN.md). Kept inline: these pages must stay light for weak connections. --}}
    <style>
        :root { --night:#0a2a3c; --desk:#0e3a50; --night-text:#b7cdd8; --action:#0369a1; --called:#ff8a5c; --ground:#f2f4f5; --card:#fff; --line:#dde3e6; --soft:#eaeef0; --ink:#0c1c26; --text:#2d3b44; --mute:#5b6a74; --bad:#b3261e; }
        * { box-sizing:border-box; margin:0; }
        body { min-height:100vh; display:flex; flex-direction:column; font-family:'IBM Plex Sans Arabic', system-ui, sans-serif; font-variant-numeric:tabular-nums; background:var(--ground); color:var(--text); line-height:1.65; }
        .top { background:var(--night); color:#fff; }
        .top > div { max-width:35rem; margin:0 auto; padding:.875rem 1.25rem; display:flex; align-items:center; gap:.75rem; }
        .top img { width:2rem; height:2rem; }
        .top h1 { font-size:1rem; font-weight:600; }
        main { width:100%; max-width:35rem; margin:0 auto; padding:1.5rem 1.25rem; flex:1; }
        h2 { font-size:1.375rem; line-height:1.4; font-weight:700; color:var(--ink); }
        .card { background:var(--card); border-radius:10px; box-shadow:0 0 0 1px var(--line); padding:1.25rem; margin-top:1.25rem; }
        label, .label { display:block; margin:1.125rem 0 .375rem; font-size:.875rem; font-weight:500; color:var(--ink); }
        .card > label:first-of-type { margin-top:0; }
        input, select { width:100%; min-height:3rem; padding:.625rem .75rem; border:1px solid #bcc8ce; border-radius:7px; background:#fff; color:var(--ink); font:inherit; }
        input:focus-visible, select:focus-visible { outline:2px solid var(--action); outline-offset:0; border-color:var(--action); }
        ::placeholder { color:#6a7982; opacity:1; }
        button { width:100%; min-height:3.25rem; margin-top:1.5rem; border:0; border-radius:7px; background:var(--action); color:#fff; font:inherit; font-size:1.0625rem; font-weight:600; cursor:pointer; }
        button:hover { background:#075985; }
        button:focus-visible, a:focus-visible { outline:2px solid var(--action); outline-offset:3px; }
        .quiet { background:none; box-shadow:inset 0 0 0 1px #d9b3b0; color:var(--bad); }
        .quiet:hover { background:#fbf1f0; }
        .slots { display:grid; grid-template-columns:repeat(auto-fill, minmax(4.75rem, 1fr)); gap:.5rem; }
        .slots > .muted { grid-column:1 / -1; }
        .slots label { margin:0; position:relative; }
        .slots input { position:absolute; opacity:0; width:1px; height:1px; min-height:0; }
        .slots label span { display:grid; place-items:center; min-height:2.875rem; border-radius:7px; box-shadow:inset 0 0 0 1px #bcc8ce; color:var(--ink); font-weight:500; direction:ltr; cursor:pointer; }
        .slots label span:hover { background:var(--soft); }
        .slots input:checked + span { background:var(--action); box-shadow:none; color:#fff; }
        .slots input:focus-visible + span { outline:2px solid var(--action); outline-offset:2px; }
        .muted { color:var(--mute); font-size:.875rem; }
        .say { margin-top:1.25rem; padding:.875rem 1.25rem; border-radius:10px; background:#e7f3ec; color:#14502d; font-size:.9375rem; }
        .say.bad { background:#fbeae8; color:#7d1b15; }
        dl.facts > div { display:flex; justify-content:space-between; gap:1rem; padding:.625rem 0; border-top:1px solid var(--soft); }
        dl.facts > div:first-child { border-top:0; padding-top:0; }
        dl.facts dt { color:var(--mute); font-size:.875rem; }
        dl.facts dd { color:var(--ink); font-weight:600; text-align:end; }
        .ltr { direction:ltr; unicode-bidi:isolate; }
        /* The hall from the patient's seat: the lit box over the door, the seats before me, mine. */
        .turn { border-radius:10px; overflow:hidden; background:var(--desk); color:#fff; padding:1.25rem; }
        .turn h2 { color:#fff; font-size:1.0625rem; font-weight:600; }
        .turn .muted { color:var(--night-text); }
        .boxes { display:grid; grid-template-columns:1fr 1fr; gap:.875rem; margin-top:1rem; }
        .boxes p { font-size:.875rem; color:var(--night-text); margin-bottom:.375rem; }
        .boxes b { display:grid; place-items:center; height:7rem; border-radius:6px; background:#06202e; font-size:4.25rem; line-height:1; font-weight:700; }
        .boxes .mine { background:#e6eef1; color:var(--night); }
        .turn[data-called] .mine { background:var(--called); color:#2a0d02; }
        .seats { display:flex; flex-wrap:wrap; gap:.375rem; margin-top:1rem; }
        .seats i { width:1.625rem; height:1.625rem; border-radius:4px 4px 2px 2px; background:#2f6b86; }
        .seats i:last-child { background:#e6eef1; }
        .turn .sum { margin-top:1rem; font-size:1.0625rem; font-weight:600; }
        .turn[data-called] .sum { color:var(--called); }
        footer { max-width:35rem; margin:0 auto; padding:0 1.25rem 1.5rem; }
    </style>
</head>
<body>
<header class="top"><div>
    <img src="{{ asset('brand/logo-mark-on-dark.svg') }}" alt="" width="32" height="32">
    <h1>@yield('heading')</h1>
</div></header>
<main>
    @yield('content')
</main>
<footer class="muted">{{ __('eyadati.public.no_medical') }}</footer>
</body>
</html>
