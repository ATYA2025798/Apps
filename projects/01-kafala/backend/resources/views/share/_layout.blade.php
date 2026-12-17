<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="#0F766E">
<title>@yield('title') — كفالة</title>
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
<style>
:root{--p:#0F766E;--a:#D4A72C;--s:#FFFBF2;--t:#1C2422;--m:#5B6B68;--c:#fff;--b:#E5E0D3}
@media (prefers-color-scheme:dark){:root{--s:#0B1412;--t:#E8F0EE;--m:#A3B5B1;--c:#13201D;--b:#22322E;--p:#3A948B}}
*{box-sizing:border-box}body{margin:0;background:var(--s);color:var(--t);font:16px/1.7 "IBM Plex Sans Arabic",system-ui,-apple-system,"Segoe UI",Tahoma,sans-serif}
header{background:#0F766E;color:#fff;padding:14px 16px;display:flex;align-items:center;gap:10px}
header img{height:34px;width:34px;background:#FFFBF2;border-radius:10px;padding:3px}
header b{font-size:20px}
main{max-width:640px;margin:0 auto;padding:16px}
.card{background:var(--c);border:1px solid var(--b);border-radius:20px;padding:16px;margin-bottom:14px}
.muted{color:var(--m);font-size:14px}
.row{display:flex;gap:12px;align-items:center}
.avatar{width:64px;height:64px;border-radius:50%;object-fit:cover;background:#D3EFEB;display:flex;align-items:center;justify-content:center;font-size:26px;color:#0F766E;flex:none}
video{width:100%;border-radius:12px;background:#000;max-height:70vh}
.badge{display:inline-block;background:#E0FCF8;color:#0F4F4A;border-radius:999px;padding:2px 10px;font-size:13px}
.star{color:var(--a)}
footer{text-align:center;padding:16px;color:var(--m);font-size:13px}
dl{display:grid;grid-template-columns:auto 1fr;gap:4px 12px;margin:0}dt{color:var(--m)}dd{margin:0}
</style>
</head>
<body>
<header><img src="{{ asset('brand/logo-mark.svg') }}" alt=""><b>كفالة</b></header>
<main>@yield('content')</main>
<footer>{{ $org }}</footer>
</body>
</html>
