@php($bal = $balance_minor)
@php($fmt = fn ($v) => number_format(abs($v) / 100, 2))
<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="#EA580C">
<title>{{ __('dukkani.statement.title') }} — {{ $customer->shop->name }}</title>
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
<style>
    @font-face { font-family: Tajawal; font-weight: 400; font-display: swap; src: url('{{ asset('fonts/Tajawal-Regular.ttf') }}'); }
    @font-face { font-family: Tajawal; font-weight: 800; font-display: swap; src: url('{{ asset('fonts/Tajawal-ExtraBold.ttf') }}'); }
    :root { --p: #EA580C; --ps: #B14514; --n: #1E293B; --s: #FFFAF5; --m: #57534E; --d: #B91C1C; --ok: #15803D; --line: #F3E3D6; --card: #fff; }
    @media (prefers-color-scheme: dark) { :root { --n: #F6EDE5; --s: #14100D; --m: #C8BBB0; --line: #3A2E26; --card: #1E1813; --d: #F87171; --ok: #4ADE80; } }
    * { box-sizing: border-box; }
    body { margin: 0; font-family: Tajawal, system-ui, sans-serif; background: var(--s); color: var(--n); }
    header { background: var(--n); color: #fff; padding: 16px; display: flex; align-items: center; gap: 12px; }
    @media (prefers-color-scheme: dark) { header { background: #000; } }
    header img { width: 40px; height: 40px; }
    header b { font-size: 18px; display: block; }
    header span { font-size: 13px; opacity: .8; }
    main { max-width: 640px; margin: 0 auto; padding: 16px; }
    .card { background: var(--card); border: 1px solid var(--line); border-radius: 16px; padding: 16px; margin-bottom: 16px; }
    .bal { text-align: center; }
    .bal .v { font-size: 40px; font-weight: 800; direction: ltr; }
    .owes { color: var(--d); } .credit { color: var(--ok); }
    .row { display: flex; justify-content: space-between; gap: 8px; padding: 10px 0; border-top: 1px solid var(--line); }
    .row:first-child { border-top: 0; }
    .t { font-weight: 800; } .sub { color: var(--m); font-size: 13px; }
    .amt { direction: ltr; font-weight: 800; white-space: nowrap; text-align: left; }
    .plus { color: var(--d); } .minus { color: var(--ok); }
    footer { color: var(--m); font-size: 12px; text-align: center; padding: 8px 16px 24px; }
</style>
</head>
<body>
<header>
    <img src="{{ asset('brand/logo-mark.svg') }}" alt="">
    <div><b>{{ $customer->shop->name }}</b><span>{{ __('dukkani.statement.title') }} · {{ $customer->name }}</span></div>
</header>
<main>
    <section class="card bal" aria-label="{{ __('dukkani.statement.balance') }}">
        <div class="sub">{{ __('dukkani.statement.balance') }}</div>
        <div class="v {{ $bal > 0 ? 'owes' : ($bal < 0 ? 'credit' : '') }}">{{ $fmt($bal) }} ₪</div>
        <div class="sub">{{ $bal > 0 ? __('dukkani.statement.owes') : ($bal < 0 ? __('dukkani.statement.credit') : __('dukkani.statement.settled')) }}</div>
    </section>
    <section class="card">
        @forelse ($entries as $e)
            <div class="row">
                <div>
                    <div class="t">{{ $e['reverses_id'] ? __('dukkani.statement.reversal').' — ' : '' }}{{ $e['type_label'] }}@if ($e['sale_number']) · {{ __('dukkani.statement.receipt') }} {{ $e['sale_number'] }}@endif</div>
                    <div class="sub">{{ \Illuminate\Support\Carbon::parse($e['occurred_at'])->setTimezone('Asia/Gaza')->format('Y-m-d H:i') }}
                        @if ($e['foreign_amount_minor']) · {{ __('dukkani.statement.paid_usd', ['amount' => number_format($e['foreign_amount_minor'] / 100, 2), 'rate' => rtrim(rtrim($e['exchange_rate'], '0'), '.')]) }}@endif
                    </div>
                </div>
                <div>
                    <div class="amt {{ $e['amount_minor'] > 0 ? 'plus' : 'minus' }}">{{ $e['amount_minor'] > 0 ? '+' : '−' }}{{ $fmt($e['amount_minor']) }} ₪</div>
                    <div class="sub amt">{{ __('dukkani.statement.running') }}: {{ $e['balance_after_minor'] < 0 ? '−' : '' }}{{ $fmt($e['balance_after_minor']) }}</div>
                </div>
            </div>
        @empty
            <p class="sub">{{ __('dukkani.statement.empty') }}</p>
        @endforelse
    </section>
</main>
<footer>{{ __('dukkani.statement.footer') }} · دكاني</footer>
</body>
</html>
