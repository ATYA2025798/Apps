@php($bal = $balance_minor)
@php($fmt = fn ($v) => number_format(abs($v) / 100, 2))
<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="#1b2535">
<title>{{ __('dukkani.statement.title') }}، {{ $customer->shop->name }}</title>
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
<link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}">
<style>
    /* A page from the shop's debt book: ruled lines and a margin, under the shop's awning. */
    :root { color-scheme: light dark; --desk: #e4e8ed; --paper: #fbfaf6; --ink: #22262c; --mute: #5f615b; --rule: #dfe3e8; --margin: #dc8f86; --down: #17784a; }
    @media (prefers-color-scheme: dark) { :root { --desk: #10161f; --paper: #1d2531; --ink: #eef1f5; --mute: #a3adba; --rule: #303b4b; --margin: #8a4a46; --down: #5fcb98; } }
    * { box-sizing: border-box; margin: 0; }
    body { font-family: Tajawal, system-ui, sans-serif; background: var(--desk); color: var(--ink); line-height: 1.5; }
    header { background: #1b2535; color: #fff; padding: 1.25rem 1rem 3.25rem; }
    header div { max-width: 40rem; margin: auto; display: flex; align-items: center; gap: .75rem; }
    header img { width: 2.75rem; height: 2.75rem; padding: .25rem; border-radius: 6px; background: #fff; }
    header b { display: block; font-size: 1.125rem; }
    header span { font-size: .875rem; color: #c3ccd8; }
    .awning { height: 1.75rem; margin-top: -1.75rem; background: repeating-linear-gradient(90deg, #dd520e 0 2rem, #f4f1ec 2rem 4rem);
        -webkit-mask: radial-gradient(circle at 50% .75rem, #000 .98rem, #0000 1rem) 0 0 / 2rem 100%, linear-gradient(#000 0 0) top / 100% .75rem no-repeat; mask: radial-gradient(circle at 50% .75rem, #000 .98rem, #0000 1rem) 0 0 / 2rem 100%, linear-gradient(#000 0 0) top / 100% .75rem no-repeat; }
    main { max-width: 40rem; margin: 1rem auto 0; padding: 0 1rem; }
    .page { position: relative; background: var(--paper); box-shadow: 0 1px 3px rgb(27 37 53 / .18); }
    .page::before { content: ''; position: absolute; inset-block: 0; inset-inline-start: 2.25rem; width: 1px; background: var(--margin); }
    .bal { padding: 1.5rem 1.25rem 1.25rem 3.25rem; padding-inline: 3.25rem 1.25rem; }
    .bal p { color: var(--mute); }
    .bal strong { display: block; font-size: 2.75rem; line-height: 1.25; font-weight: 800; }
    ol { list-style: none; padding: 0; }
    li { display: grid; grid-template-columns: 1fr auto; gap: .125rem 1rem; padding: .75rem 1.25rem .75rem 3.25rem; padding-inline: 3.25rem 1.25rem; border-top: 1px solid var(--rule); }
    li b { font-weight: 700; }
    li small { grid-column: 1; font-size: .875rem; color: var(--mute); }
    .amt { text-align: end; font-weight: 700; white-space: nowrap; }
    .minus { color: var(--down); }
    li small.after { grid-column: 2; text-align: end; }
    .none { padding: 1rem 1.25rem 1.5rem; padding-inline: 3.25rem 1.25rem; border-top: 1px solid var(--rule); color: var(--mute); }
    footer { max-width: 40rem; margin: auto; padding: 1.25rem 1rem 2rem; font-size: .875rem; color: var(--mute); }
</style>
</head>
<body>
<header>
    <div>
        <img src="{{ asset('brand/logo-mark.svg') }}" alt="">
        <p><b>{{ $customer->shop->name }}</b><span>{{ __('dukkani.statement.title') }}، {{ $customer->name }}</span></p>
    </div>
</header>
<div class="awning" aria-hidden="true"></div>
<main>
    <article class="page">
        <section class="bal" aria-label="{{ __('dukkani.statement.balance') }}">
            <p>{{ $bal > 0 ? __('dukkani.statement.owes') : ($bal < 0 ? __('dukkani.statement.credit') : __('dukkani.statement.settled')) }}</p>
            <strong>{{ $fmt($bal) }} ₪</strong>
        </section>
        @if (count($entries))
            <ol>
                @foreach ($entries as $e)
                    <li>
                        <b>{{ $e['reverses_id'] ? __('dukkani.statement.reversal').'، ' : '' }}{{ $e['type_label'] }}</b>
                        <span class="amt {{ $e['amount_minor'] > 0 ? '' : 'minus' }}"><bdi dir="ltr">{{ $e['amount_minor'] > 0 ? '+' : '−' }}{{ $fmt($e['amount_minor']) }}</bdi> ₪</span>
                        <small>{{ \Illuminate\Support\Carbon::parse($e['occurred_at'])->setTimezone('Asia/Gaza')->format('Y-m-d H:i') }}@if ($e['sale_number'])، {{ __('dukkani.statement.receipt') }} {{ $e['sale_number'] }}@endif
                            @if ($e['foreign_amount_minor'])<br>{{ __('dukkani.statement.paid_usd', ['amount' => number_format($e['foreign_amount_minor'] / 100, 2), 'rate' => rtrim(rtrim($e['exchange_rate'], '0'), '.')]) }}@endif
                        </small>
                        <small class="after">{{ __('dukkani.statement.running') }} <bdi dir="ltr">{{ $e['balance_after_minor'] < 0 ? '−' : '' }}{{ $fmt($e['balance_after_minor']) }}</bdi></small>
                    </li>
                @endforeach
            </ol>
        @else
            <p class="none">{{ __('dukkani.statement.empty') }}</p>
        @endif
    </article>
</main>
<footer>{{ __('dukkani.statement.footer') }}</footer>
</body>
</html>