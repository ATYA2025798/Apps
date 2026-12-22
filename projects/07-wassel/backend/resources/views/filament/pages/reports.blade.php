@php($m = fn ($v) => \App\Support\Money::format($v))
@php($most = fn (array $rows, string $k) => max(1, ...array_column($rows, $k), ...[1]))
<x-filament-panels::page>
    <div class="wz-range">
        <label>{{ __('admin.filters.date_from') }}<input type="date" lang="en-GB" wire:model.live="from"></label>
        <label>{{ __('admin.filters.date_to') }}<input type="date" lang="en-GB" wire:model.live="to"></label>
    </div>

    <dl class="ui-card wz-sum" style="flex-direction: row; height: auto">
        <div class="wz-owed"><dt>{{ __('admin.reports.revenue') }}</dt><dd class="ui-n">{{ $m($totals['revenue']) }}</dd></div>
        <div><dt>{{ __('admin.reports.commission') }}</dt><dd class="ui-n">{{ $m($totals['commission']) }}</dd></div>
        <div><dt>{{ __('admin.reports.orders') }}</dt><dd>{{ number_format($totals['orders']) }}</dd></div>
        <div><dt>{{ __('admin.reports.delivered') }}</dt><dd>{{ number_format($totals['delivered']) }}</dd></div>
        <div><dt>{{ __('admin.reports.returned') }}</dt><dd>{{ number_format($totals['returned']) }}</dd></div>
    </dl>

    @php($top = $most($drivers, 'delivered'))
    <section class="ui-card" style="height: auto">
        <div class="ui-card-head"><h2>{{ __('admin.reports.by_driver') }}</h2></div>
        <div class="wz-scroll"><table class="wz-table">
            <thead><tr><th>{{ __('admin.fields.driver') }}</th><th>{{ __('admin.reports.delivered') }}</th><th>{{ __('admin.reports.failed_attempts') }}</th><th>{{ __('admin.reports.returned') }}</th><th>{{ __('admin.fields.collected_total') }}</th><th>{{ __('admin.fields.driver_commission') }}</th><th>{{ __('admin.reports.avg_minutes') }}</th><th>{{ __('admin.fields.difference') }}</th></tr></thead>
            <tbody>
            @forelse ($drivers as $r)
                <tr><td>{{ $r['name'] }}</td><td class="wz-bar-cell">{{ $r['delivered'] }}<i style="--f: {{ round($r['delivered'] / $top, 3) }}"></i></td><td>{{ $r['failed_attempts'] }}</td><td>{{ $r['returned'] }}</td><td class="ui-n">{{ $m($r['collected']) }}</td><td class="ui-n">{{ $m($r['commission']) }}</td><td>{{ $r['avg_minutes'] ?? '-' }}</td><td class="ui-n {{ $r['difference'] < 0 ? 'neg' : '' }}">{{ $m($r['difference']) }}</td></tr>
            @empty
                <tr><td colspan="8">{{ __('admin.reports.empty') }}</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </section>

    @php($top = $most($merchants, 'orders'))
    <section class="ui-card" style="height: auto">
        <div class="ui-card-head"><h2>{{ __('admin.reports.by_merchant') }}</h2></div>
        <div class="wz-scroll"><table class="wz-table">
            <thead><tr><th>{{ __('admin.fields.merchant') }}</th><th>{{ __('admin.reports.orders') }}</th><th>{{ __('admin.reports.delivered') }}</th><th>{{ __('admin.reports.returned') }}</th><th>{{ __('admin.fields.cod_collected') }}</th><th>{{ __('admin.reports.revenue') }}</th><th>{{ __('admin.fields.payable') }}</th></tr></thead>
            <tbody>
            @forelse ($merchants as $r)
                <tr><td>{{ $r['name'] }}</td><td class="wz-bar-cell">{{ $r['orders'] }}<i style="--f: {{ round($r['orders'] / $top, 3) }}"></i></td><td>{{ $r['delivered'] }}</td><td>{{ $r['returned'] }}</td><td class="ui-n">{{ $m($r['cod']) }}</td><td class="ui-n">{{ $m($r['company_revenue']) }}</td><td class="ui-n {{ $r['net'] < 0 ? 'neg' : '' }}">{{ $m($r['net']) }}</td></tr>
            @empty
                <tr><td colspan="7">{{ __('admin.reports.empty') }}</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </section>

    <section class="ui-card" style="height: auto">
        <div class="ui-card-head"><h2>{{ __('admin.reports.by_zone') }}</h2></div>
        <div class="wz-scroll"><table class="wz-table">
            <thead><tr><th>{{ __('admin.fields.zone') }}</th><th>{{ __('admin.reports.orders') }}</th><th>{{ __('admin.reports.delivered') }}</th><th>{{ __('admin.reports.success') }}</th><th>{{ __('admin.reports.avg_minutes') }}</th></tr></thead>
            <tbody>
            @forelse ($zones as $r)
                <tr><td>{{ $r['name'] }}</td><td>{{ $r['orders'] }}</td><td>{{ $r['delivered'] }}</td><td class="wz-bar-cell">@if ($r['success'] !== null){{ $r['success'] }}%<i style="--f: {{ round($r['success'] / 100, 3) }}"></i>@else - @endif</td><td>{{ $r['avg_minutes'] ?? '-' }}</td></tr>
            @empty
                <tr><td colspan="5">{{ __('admin.reports.empty') }}</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </section>
</x-filament-panels::page>
