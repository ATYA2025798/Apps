@php
    // Arabic counts change shape with the number: one, two, 3 to 10, then the singular again.
    $say = fn (int $n, string $one, string $two, string $few, string $many) => match (true) {
        $n === 1 => $one,
        $n === 2 => $two,
        $n % 100 >= 3 && $n % 100 <= 10 => number_format($n).' '.$few,
        default => number_format($n).' '.$many,
    };
    $cost = $data['cost_per_portion_minor'];
@endphp
<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#3b1b12">
    <title>{{ $report->title }} | {{ $org }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}">
    <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}">
    <style>
        :root { --stage: #3b1b12; --line-n: #5a3022; --soft: #dcc3b8; --ground: #f3f3f4; --card: #fff; --line: #e1e0e1; --fill: #ecebec; --ink: #1d1715; --mute: #6b605d; --act: #c2410c }
        @media (prefers-color-scheme: dark) { :root { --ground: #141110; --card: #1f1a18; --line: #352d2a; --fill: #352d2a; --ink: #f5f0ee; --mute: #a59791; --act: #d2521c } }
        * { box-sizing: border-box }
        body { margin: 0; background: var(--ground); color: var(--ink); font: 400 1rem/1.7 Tajawal, system-ui, Tahoma, sans-serif; font-variant-numeric: tabular-nums }
        .in { max-width: 54rem; margin: 0 auto; padding-inline: 1.25rem }
        header { background: var(--stage); color: #fff; padding: 1.5rem 0 2.25rem }
        header img { display: block; height: 2.25rem; margin-bottom: 2.25rem }
        h1 { margin: 0; font-size: 1.125rem; font-weight: 500 }
        .period { margin: 0; color: var(--soft) }
        .answer { margin: 1.25rem 0 0; font-size: clamp(1.75rem, 6.4vw, 2.875rem); line-height: 1.35; font-weight: 700; text-wrap: balance }
        .how { margin: .875rem 0 0; max-width: 38rem; color: var(--soft); font-size: 1.0625rem }
        .how b { color: #fff; font-weight: 700 }
        h2 { margin: 2rem 0 .75rem; font-size: 1.25rem; line-height: 1.5 }
        .days { list-style: none; margin: 0; padding: 0; background: var(--card); border: 1px solid var(--line); border-radius: .625rem }
        .days li { display: grid; grid-template-columns: 1fr auto; gap: .125rem 1.5rem; padding: 1rem 1.125rem }
        .days li + li { border-top: 1px solid var(--line) }
        .days strong { font-weight: 700 }
        .days small { font-size: .9375rem; color: var(--mute) }
        .days .n { text-align: end }
        .bar { grid-column: 1 / -1; height: .375rem; margin-top: .5rem; background: var(--fill); border-radius: 2px; overflow: hidden }
        .bar i { display: block; height: 100%; background: var(--act) }
        .photos { grid-column: 1 / -1; display: grid; grid-template-columns: repeat(3, 1fr); gap: .5rem; margin-top: .75rem }
        .photos img { width: 100%; aspect-ratio: 4 / 3; object-fit: cover; border-radius: .375rem; background: var(--fill) }
        .none { margin: 0; padding: 2rem 1.125rem; color: var(--mute) }
        .privacy { margin: 1.5rem 0 3rem; max-width: 40rem; font-size: .9375rem; color: var(--mute) }
        bdi { white-space: nowrap }
    </style>
</head>
<body>
<header>
    <div class="in">
        <img src="{{ asset('brand/logo-on-dark.svg') }}" alt="تكية">
        <h1>{{ $report->title }}</h1>
        <p class="period">{{ $org }}، من <bdi dir="ltr">{{ $data['from'] }}</bdi> إلى <bdi dir="ltr">{{ $data['to'] }}</bdi></p>
        <p class="answer">{{ number_format($data['portions_distributed']) }} حصة موزّعة على {{ $say($data['households_served'], 'أسرة واحدة', 'أسرتين', 'أسر', 'أسرة') }}</p>
        <p class="how">طبخنا <b>{{ $say($data['portions_cooked'], 'حصة واحدة', 'حصتين', 'حصص', 'حصة') }}</b> خلال <b>{{ $say($data['cooking_days'], 'يوم واحد', 'يومين', 'أيام', 'يوماً') }}</b>، ووزّعناها من <b>{{ $say($data['points'], 'نقطة واحدة', 'نقطتين', 'نقاط', 'نقطة') }}</b>.@if ($cost !== null) كلّفت الحصة الواحدة <b><bdi dir="ltr">{{ number_format($cost / 100, 2) }} ₪</bdi></b>.@endif</p>
    </div>
</header>
<main class="in">
    <h2>أيام الطبخ</h2>
    @if (count($data['days']) === 0)
        <div class="days"><p class="none">لا توجد دفعات في هذه الفترة.</p></div>
    @else
        <ul class="days">
            @foreach ($data['days'] as $day)
                <li>
                    <strong>{{ $day['dish'] }}</strong>
                    <span class="n"><strong>{{ number_format($day['distributed']) }}</strong> من {{ number_format($day['cooked']) }}</span>
                    <small><bdi dir="ltr">{{ $day['date'] }}</bdi></small>
                    <small class="n">حصة وُزّعت</small>
                    <div class="bar"><i style="width: {{ $day['cooked'] > 0 ? min(100, round($day['distributed'] / $day['cooked'] * 100)) : 0 }}%"></i></div>
                    @if ($day['photos'])
                        <div class="photos">
                            @foreach (array_slice($day['photos'], 0, 3) as $i => $p)
                                <img loading="lazy" src="{{ route('report.photo', [$report->token, $day['id'], $i]) }}" alt="صورة توزيع {{ $day['date'] }}">
                            @endforeach
                        </div>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
    <p class="privacy">أرقام هذا التقرير مجمّعة. لا نعرض أسماء الأسر ولا هواتفها ولا بطاقاتها، حفاظاً على كرامتها وخصوصيتها.</p>
</main>
</body>
</html>
