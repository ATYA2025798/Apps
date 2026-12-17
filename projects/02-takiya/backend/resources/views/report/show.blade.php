@php
    $fmt = fn (int $minor) => number_format($minor / 100, 2).' ₪';
@endphp
<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $report->title }} — {{ $org }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}">
    <style>
        @font-face { font-family: Tajawal; font-weight: 400; font-display: swap; src: url('{{ asset('fonts/Tajawal-Regular.ttf') }}'); }
        @font-face { font-family: Tajawal; font-weight: 700; font-display: swap; src: url('{{ asset('fonts/Tajawal-Bold.ttf') }}'); }
        :root { --primary: #C2410C; --accent: #92400E; --surface: #FFF7ED; --on: #2A1A12; --muted: #6B5B52; --card: #FFFFFF; --line: #F1DCCB; }
        @media (prefers-color-scheme: dark) { :root { --surface: #1A0F0A; --on: #F5E9E0; --muted: #CDB8AA; --card: #2A1A12; --line: #4A2F22; --primary: #FF8E62; } }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: Tajawal, system-ui, sans-serif; background: var(--surface); color: var(--on); line-height: 1.6; }
        header { background: #C2410C; color: #fff; padding: 20px 16px; }
        header img { height: 40px; vertical-align: middle; }
        main { max-width: 860px; margin: 0 auto; padding: 16px; }
        h1 { font-size: 1.5rem; margin: 8px 0 0; }
        .period { opacity: .9; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 12px; margin: 16px 0; }
        .stat { background: var(--card); border: 1px solid var(--line); border-radius: 12px; padding: 14px; }
        .stat b { display: block; font-size: 1.6rem; color: var(--primary); }
        .stat span { color: var(--muted); font-size: .9rem; }
        table { width: 100%; border-collapse: collapse; background: var(--card); border-radius: 12px; overflow: hidden; }
        th, td { padding: 10px; border-bottom: 1px solid var(--line); text-align: right; }
        th { color: var(--muted); font-weight: 700; font-size: .85rem; }
        .photos { display: flex; gap: 6px; flex-wrap: wrap; }
        .photos img { width: 72px; height: 72px; object-fit: cover; border-radius: 8px; }
        .privacy { margin-top: 20px; font-size: .85rem; color: var(--muted); }
        .ltr { direction: ltr; unicode-bidi: embed; white-space: nowrap; }
    </style>
</head>
<body>
<header>
    <img src="{{ asset('brand/logo-on-dark.svg') }}" alt="تكية">
    <h1>{{ $report->title }}</h1>
    <div class="period">{{ $org }} · من <span class="ltr">{{ $data['from'] }}</span> إلى <span class="ltr">{{ $data['to'] }}</span></div>
</header>
<main>
    <section class="grid" aria-label="الأرقام">
        <div class="stat"><b>{{ number_format($data['portions_cooked']) }}</b><span>حصة مطبوخة</span></div>
        <div class="stat"><b>{{ number_format($data['portions_distributed']) }}</b><span>حصة موزّعة</span></div>
        <div class="stat"><b>{{ number_format($data['households_served']) }}</b><span>أسرة استفادت</span></div>
        <div class="stat"><b>{{ $data['cooking_days'] }}</b><span>يوم طبخ</span></div>
        <div class="stat"><b>{{ $data['points'] }}</b><span>نقطة توزيع</span></div>
        <div class="stat"><b>{{ $data['cost_per_portion_minor'] !== null ? $fmt($data['cost_per_portion_minor']) : '—' }}</b><span>تكلفة الحصة</span></div>
    </section>

    <table>
        <thead><tr><th>التاريخ</th><th>الطبق</th><th>مطبوخ</th><th>موزّع</th><th>صور</th></tr></thead>
        <tbody>
        @forelse ($data['days'] as $day)
            <tr>
                <td class="ltr">{{ $day['date'] }}</td>
                <td>{{ $day['dish'] }}</td>
                <td>{{ $day['cooked'] }}</td>
                <td>{{ $day['distributed'] }}</td>
                <td class="photos">
                    @foreach (array_slice($day['photos'], 0, 3) as $i => $p)
                        <img loading="lazy" src="{{ route('report.photo', [$report->token, $day['id'], $i]) }}" alt="صورة توزيع {{ $day['date'] }}">
                    @endforeach
                </td>
            </tr>
        @empty
            <tr><td colspan="5">لا توجد دفعات في هذه الفترة.</td></tr>
        @endforelse
        </tbody>
    </table>

    <p class="privacy">هذا التقرير يعرض أرقاماً مجمّعة فقط. لا يحتوي على أسماء المستفيدين أو أرقام هواتفهم أو بطاقاتهم حفاظاً على كرامتهم وخصوصيتهم.</p>
</main>
</body>
</html>
