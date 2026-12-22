@use('App\Filament\Support\Fmt')
<x-filament-widgets::widget wire:poll.60s>
    <section class="ui-card dw-figures">
        <a href="{{ $urls['sales'] }}"><span>{{ __('admin.widgets.sales_today') }}</span><b>{{ Fmt::money($today['total_minor']) }}</b>{{ trans_choice('admin.widgets.dispenses_n', $today['count']) }}</a>
        <a href="{{ $urls['stock'] }}"><span>{{ __('admin.widgets.stock_value') }}</span><b>{{ Fmt::whole($stock) }}</b>{{ __('admin.widgets.at_cost') }}</a>
        <a href="{{ $urls['risk'] }}"><span>{{ __('admin.widgets.at_risk_90') }}</span><b>{{ Fmt::whole($risk) }}</b>{{ __('admin.widgets.at_risk_desc', ['p' => $stock ? number_format($risk / $stock * 100, 1) : 0]) }}</a>
        <a href="{{ $urls['transfers'] }}"><span>{{ __('admin.widgets.pending_transfers') }}</span><b>{{ $transfers }}</b>{{ __('admin.widgets.pending_desc') }}</a>
        <a href="{{ $urls['conflicts'] }}" @if ($conflicts) data-bad @endif><span>{{ __('admin.widgets.open_conflicts') }}</span><b>{{ $conflicts }}</b>{{ __('admin.widgets.conflicts_desc') }}</a>
    </section>
</x-filament-widgets::widget>
