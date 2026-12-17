<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ __('admin.actions.print_labels') }} — {{ $shop->name }}</title>
<link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}">
<style>
    body { font-family: Tajawal, sans-serif; margin: 0; padding: 12px; color: #1E293B; }
    .bar { display: flex; gap: 8px; align-items: center; margin-bottom: 12px; }
    .bar button { background: #B14514; color: #fff; border: 0; border-radius: 8px; padding: 8px 16px; font: inherit; cursor: pointer; }
    .grid { display: grid; grid-template-columns: repeat(auto-fill, 62mm); gap: 4mm; }
    .label { width: 62mm; height: 38mm; border: 1px dashed #cbd5e1; border-radius: 2mm; padding: 2mm 3mm; box-sizing: border-box;
             display: flex; flex-direction: column; justify-content: space-between; overflow: hidden; break-inside: avoid; }
    /* Arabic marks (hamza on «أ», shadda…) rise ~0.4em above Tajawal's 0.64em ascent: a tight line-height plus
       overflow:hidden clipped them. Give the clip box room on top (padding) and each line enough leading,
       and cut long names at two lines with line-clamp instead of a hard max-height. */
    .name { font-size: 11pt; font-weight: 700; line-height: 1.55; padding-top: .2em; box-sizing: content-box;
            display: -webkit-box; -webkit-box-orient: vertical; -webkit-line-clamp: 2; line-clamp: 2;
            max-height: 3.1em; overflow: hidden; }
    .price { font-size: 16pt; font-weight: 800; color: #B14514; line-height: 1.25; }
    .price small { font-size: 9pt; color: #57534E; font-weight: 500; }
    .code svg { display: block; width: 100%; height: 14mm; }
    @media print { .bar { display: none; } body { padding: 0; } .label { border-color: #e2e8f0; } }
</style>
</head>
<body>
<div class="bar"><button onclick="window.print()">🖨 {{ __('admin.actions.print') }}</button><span>{{ count($labels) }}</span></div>
<div class="grid">
@foreach ($labels as $l)
    <div class="label">
        <div class="name">{{ $l['name'] }}</div>
        <div class="price">{{ $l['price'] }} ₪ <small>/ {{ $l['unit'] }}</small></div>
        <div class="code">{!! $l['svg'] ?? '<span dir="ltr">'.e($l['code']).'</span>' !!}</div>
    </div>
@endforeach
</div>
</body>
</html>
