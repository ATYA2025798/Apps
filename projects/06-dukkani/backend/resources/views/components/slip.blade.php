@props(['title', 's', 'outstanding'])
@php($m = fn (int $v) => App\Filament\Support\Fmt::money($v))
{{-- A till slip: what came in, what it was worth, what is still owed. --}}
<div class="dk-slip-wrap">
    <section class="dk-slip">
        <header>
            <h2>{{ $title }}</h2>
            <p>{{ trans_choice('admin.stage.receipts', $s['sales_count']) }}</p>
        </header>
        <dl>
            <div><dt>{{ __('admin.report.cash') }}</dt><dd>{{ $m($s['cash_minor']) }}</dd></div>
            <div><dt>{{ __('admin.report.app') }}</dt><dd>{{ $m($s['app_minor']) }}</dd></div>
            <div><dt>{{ __('admin.report.debt') }}</dt><dd>{{ $m($s['debt_minor']) }}</dd></div>
            <div class="dk-total"><dt>{{ __('admin.report.revenue') }}</dt><dd>{{ $m($s['revenue_minor']) }}</dd></div>
            @if ($s['discount_minor'])
                <div><dt>{{ __('admin.report.after_discount') }}</dt><dd>{{ $m($s['discount_minor']) }}</dd></div>
            @endif
            <div><dt>{{ __('admin.report.cost') }}</dt><dd>{{ $m($s['cost_minor']) }}</dd></div>
            <div class="dk-total"><dt>{{ __('admin.report.profit') }} @if ($s['revenue_minor'])<small>{{ round($s['profit_minor'] * 100 / $s['revenue_minor']) }}%</small>@endif</dt><dd>{{ $m($s['profit_minor']) }}</dd></div>
            <div><dt>{{ __('admin.report.collected') }}</dt><dd>{{ $m($s['debt_collected_minor']) }}</dd></div>
            <div class="dk-plain"><dt>{{ __('admin.report.outstanding') }}</dt><dd>{{ $m($outstanding) }}</dd></div>
        </dl>
    </section>
</div>