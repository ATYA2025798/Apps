<html><head><meta charset="utf-8">@include('pdf._style')</head><body>
@include('pdf._head', ['title' => __('admin.reports.title').' — '.$from.' — '.$to])
<h2>{{ __('admin.reports.by_source') }}</h2>
<table>
    <tr><th>{{ __('admin.fields.power_source') }}</th><th>{{ __('admin.reports.revenue') }}</th><th>{{ __('admin.reports.kwh') }}</th><th>{{ __('admin.reports.fuel') }}</th><th>{{ __('admin.reports.expenses') }}</th><th>{{ __('admin.reports.cost_per_kwh') }}</th><th>{{ __('admin.reports.sale_per_kwh') }}</th><th>{{ __('admin.reports.margin') }}</th></tr>
    @foreach($report['rows'] as $r)
        <tr>
            <td>{{ $r['name'] }}</td>
            <td>{{ $currency->format($r['revenue_minor']) }}</td>
            <td>{{ number_format($r['kwh_billed']) }}</td>
            <td>{{ $currency->format($r['fuel_minor']) }}</td>
            <td>{{ $currency->format($r['expenses_minor']) }}</td>
            <td>{{ $r['cost_per_kwh_minor'] === null ? '-' : $currency->format($r['cost_per_kwh_minor']) }}</td>
            <td class="{{ ($r['sale_per_kwh_minor'] ?? 0) > $cap ? 'warn' : '' }}">{{ $r['sale_per_kwh_minor'] === null ? '-' : $currency->format($r['sale_per_kwh_minor']) }}</td>
            <td class="{{ $r['margin_minor'] < 0 ? 'debt' : 'paid' }}">{{ $currency->format($r['margin_minor']) }}</td>
        </tr>
    @endforeach
    @php($t = $report['totals'])
    <tr>
        <th>{{ __('admin.reports.total') }}</th><th>{{ $currency->format($t['revenue_minor']) }}</th><th>{{ number_format($t['kwh_billed']) }}</th>
        <th>{{ $currency->format($t['fuel_minor']) }}</th><th>{{ $currency->format($t['expenses_minor']) }}</th>
        <th>{{ $t['cost_per_kwh_minor'] === null ? '-' : $currency->format($t['cost_per_kwh_minor']) }}</th>
        <th>{{ $t['sale_per_kwh_minor'] === null ? '-' : $currency->format($t['sale_per_kwh_minor']) }}</th>
        <th>{{ $currency->format($t['margin_minor']) }}</th>
    </tr>
</table>
<p class="muted">{{ __('admin.reports.shared_note', ['amount' => $currency->format($report['shared_expenses_minor'])]) }}</p>
<h2>{{ __('admin.reports.by_line') }}</h2>
<table>
    <tr><th>{{ __('admin.fields.line') }}</th><th>{{ __('admin.fields.power_source') }}</th><th>{{ __('admin.reports.subscribers') }}</th><th>{{ __('admin.reports.kwh') }}</th><th>{{ __('admin.reports.revenue') }}</th></tr>
    @foreach($byLine as $l)
        <tr><td>{{ $l['line'] }}</td><td>{{ $l['source'] }}</td><td>{{ $l['subscribers'] }}</td><td>{{ number_format($l['kwh']) }}</td><td>{{ $currency->format($l['revenue_minor']) }}</td></tr>
    @endforeach
</table>
</body></html>
