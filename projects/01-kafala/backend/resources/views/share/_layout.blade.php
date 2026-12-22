<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="#0D3B37">
<title>@yield('title') | كفالة</title>
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
<link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}">
<style>
/* One idea: the sponsor opens the envelope. Its flap lifts, and the video is the letter inside. */
:root{--desk:#0d3b37;--deep:#0a2926;--soft:#b5cfcb;--paper:#fbfaf6;--edge:#e3ded1;--ink:#0e1b19;--mute:#576866;--gold:#d4a72c;--act:#0f766e}
*{box-sizing:border-box}
html{background:var(--desk)}
body{margin:0;min-height:100vh;min-height:100dvh;display:flex;flex-direction:column;background:var(--desk);color:#fff;font:400 1rem/1.75 "IBM Plex Sans Arabic",system-ui,Tahoma,sans-serif;font-variant-numeric:tabular-nums}
main{width:100%;max-width:38rem;margin:0 auto;padding:1.5rem 1.25rem 2.5rem;flex:1}
.brand{display:block;height:2.125rem;margin-bottom:2.25rem}
h1{margin:0;font-size:clamp(1.625rem,6vw,2.125rem);line-height:1.45;font-weight:700;text-wrap:balance}
h1+p{margin:.5rem 0 0;color:var(--soft)}
.envelope{position:relative;margin-top:7.25rem;perspective:60rem}
.flap{position:absolute;inset-inline:0;bottom:calc(100% - 1px);height:5.75rem;transform-origin:bottom;clip-path:polygon(50% 0,100% 100%,0 100%);background:linear-gradient(#e6bd49,#c79a22);animation:lift .9s cubic-bezier(.2,.75,.25,1) .25s both}
@keyframes lift{from{transform:rotateX(-178deg);background:#efeadd}to{transform:rotateX(0)}}
.letter{position:relative;background:var(--paper);color:var(--ink);border-radius:0 0 .75rem .75rem;border-top:3px solid var(--gold);padding:1rem 1rem 1.25rem;box-shadow:0 1.25rem 2.5rem rgb(3 20 18/.35)}
video{display:block;width:100%;max-height:70vh;background:#0a1513;border-radius:.375rem}
.novideo{margin:0;padding:4rem 1rem;text-align:center;background:#f0ede4;border-radius:.375rem;color:var(--mute)}
.child{display:flex;align-items:center;gap:1rem;margin:1.25rem .25rem 0}
.child img{width:4rem;height:4rem;border-radius:.5rem;object-fit:cover;flex:none}
.child h2{margin:0;font-size:1.25rem;line-height:1.5;font-weight:700}
.child p{margin:0;color:var(--mute);font-size:.9375rem}
dl{margin:1.125rem .25rem 0}
dl div{display:flex;justify-content:space-between;gap:1rem;padding:.625rem 0;border-top:1px solid var(--edge)}
dt{color:var(--mute)}dd{margin:0;font-weight:600}
bdi{white-space:nowrap}
.private{margin:1.5rem .25rem 0;color:var(--soft);font-size:.9375rem}
.en{margin-top:1.25rem;padding-top:1.25rem;border-top:1px solid #1f4d48;color:var(--soft);font-size:.9375rem;text-align:left}
footer{padding:1.25rem;text-align:center;font-size:.875rem;color:var(--soft);background:var(--deep)}
@media (prefers-reduced-motion:reduce){.flap{animation:none}}
</style>
</head>
<body>
<main>
<img class="brand" src="{{ asset('brand/logo-on-dark.svg') }}" alt="كفالة">
@yield('content')
</main>
<footer>{{ $org }}</footer>
</body>
</html>
