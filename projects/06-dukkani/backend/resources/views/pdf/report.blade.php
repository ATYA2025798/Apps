{{-- Tajawal has no ₪ glyph: the symbol is drawn with DejaVu Sans (bundled with mPDF). --}}
@php($m = fn ($v) => new \Illuminate\Support\HtmlString(e(number_format(((int) $v) / 100, 2)).' <span style="font-family:dejavusans">₪</span>'))
<html><head><meta charset="utf-8">@include('pdf._style')</head>
<body>
<div class="head">
    <span class="brand">دكاني</span> — <b>{{ $shop->name }}</b><br>
    <span class="muted">{{ __('admin.report.title') }}: {{ $from }} {{ __('admin.fields.to') }} {{ $to }} · {{ now('Asia/Gaza')->format('Y-m-d H:i') }}</span>
</div>

<h2>{{ __('admin.report.summary') }}</h2>
<table>
    <tr><td class="k">{{ __('admin.report.sales_count') }}</td><td>{{ number_format($summary['sales_count']) }}</td></tr>
    <tr><td class="k">{{ __('admin.report.revenue') }}</td><td class="total">{{ $m($summary['revenue_minor']) }}</td></tr>
    <tr><td class="k">{{ __('admin.report.cost') }}</td><td>{{ $m($summary['cost_minor']) }}</td></tr>
    <tr><td class="k">{{ __('admin.report.profit') }}</td><td class="total">{{ $m($summary['profit_minor']) }}</td></tr>
    <tr><td class="k">{{ __('admin.report.discount') }}</td><td>{{ $m($summary['discount_minor']) }}</td></tr>
    <tr><td class="k">{{ __('admin.report.cash') }}</td><td>{{ $m($summary['cash_minor']) }}</td></tr>
    <tr><td class="k">{{ __('admin.report.app') }}</td><td>{{ $m($summary['app_minor']) }}</td></tr>
    <tr><td class="k">{{ __('admin.report.debt') }}</td><td>{{ $m($summary['debt_minor']) }}</td></tr>
    <tr><td class="k">{{ __('admin.report.collected') }}</td><td>{{ $m($summary['debt_collected_minor']) }}</td></tr>
    <tr><td class="k">{{ __('admin.report.outstanding') }}</td><td>{{ $m($outstanding) }}</td></tr>
</table>

@if (count($days) > 1)
<h2>{{ __('admin.report.by_day') }}</h2>
<table>
    <tr><th>{{ __('admin.report.date') }}</th><th>{{ __('admin.report.sales_count') }}</th><th>{{ __('admin.report.revenue') }}</th><th>{{ __('admin.report.profit') }}</th></tr>
    @foreach ($days as $d)
        <tr><td class="ltr">{{ $d['date'] }}</td><td>{{ $d['sales_count'] }}</td><td>{{ $m($d['revenue_minor']) }}</td><td>{{ $m($d['profit_minor']) }}</td></tr>
    @endforeach
</table>
@endif

<h2>{{ __('admin.report.top_products') }}</h2>
<table>
    <tr><th>{{ __('admin.report.product') }}</th><th>{{ __('admin.report.qty') }}</th><th>{{ __('admin.report.revenue') }}</th><th>{{ __('admin.report.profit') }}</th></tr>
    @forelse ($top as $p)
        <tr><td>{{ $p['name'] }}</td><td>{{ \App\Support\Qty::display(\App\Support\Qty::fromMilli($p['qty_milli'])) }}</td><td>{{ $m($p['revenue_minor']) }}</td><td>{{ $m($p['profit_minor']) }}</td></tr>
    @empty
        <tr><td colspan="4">{{ __('admin.report.no_sales') }}</td></tr>
    @endforelse
</table>
</body></html>
