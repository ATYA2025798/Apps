@php($m = fn ($v) => \App\Support\Money::format($v))
<x-filament-panels::page>
    <style>
        .wr-table { width:100%; border-collapse:collapse; font-size:.85rem; }
        .wr-table th, .wr-table td { padding:.45rem .5rem; border-bottom:1px solid rgb(120 113 108 / .2); text-align:start; }
        .wr-table th { font-weight:700; background: rgb(250 204 21 / .12); }
        .wr-table td.n { font-variant-numeric: tabular-nums; }
        .wr-filters { display:flex; gap:.75rem; flex-wrap:wrap; align-items:end; }
        .wr-filters label { display:flex; flex-direction:column; font-size:.8rem; gap:.2rem; }
        .wr-filters input { border:1px solid rgb(120 113 108 / .35); border-radius:.5rem; padding:.35rem .5rem; background:transparent; }
        .wr-kpis { display:grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap:.75rem; }
        .wr-kpi { border:1px solid rgb(120 113 108 / .25); border-radius:.8rem; padding:.7rem; }
        .wr-kpi b { display:block; font-size:1.35rem; font-weight:900; }
        .neg { color:#B91C1C; font-weight:700; }
    </style>

    <div class="wr-filters">
        <label>{{ __('admin.filters.date_from') }}<input type="date" wire:model.live="from"></label>
        <label>{{ __('admin.filters.date_to') }}<input type="date" wire:model.live="to"></label>
    </div>

    <div class="wr-kpis">
        <div class="wr-kpi">{{ __('admin.reports.orders') }}<b>{{ number_format($totals['orders']) }}</b></div>
        <div class="wr-kpi">{{ __('admin.reports.delivered') }}<b>{{ number_format($totals['delivered']) }}</b></div>
        <div class="wr-kpi">{{ __('admin.reports.returned') }}<b>{{ number_format($totals['returned']) }}</b></div>
        <div class="wr-kpi">{{ __('admin.reports.revenue') }}<b>{{ $m($totals['revenue']) }}</b></div>
        <div class="wr-kpi">{{ __('admin.reports.commission') }}<b>{{ $m($totals['commission']) }}</b></div>
    </div>

    <x-filament::section :heading="__('admin.reports.by_driver')">
        <div style="overflow-x:auto"><table class="wr-table">
            <thead><tr><th>{{ __('admin.fields.driver') }}</th><th>{{ __('admin.reports.delivered') }}</th><th>{{ __('admin.reports.failed_attempts') }}</th><th>{{ __('admin.reports.returned') }}</th><th>{{ __('admin.fields.collected_total') }}</th><th>{{ __('admin.fields.driver_commission') }}</th><th>{{ __('admin.reports.avg_minutes') }}</th><th>{{ __('admin.fields.difference') }}</th></tr></thead>
            <tbody>
            @forelse ($drivers as $r)
                <tr><td>{{ $r['name'] }}</td><td class="n">{{ $r['delivered'] }}</td><td class="n">{{ $r['failed_attempts'] }}</td><td class="n">{{ $r['returned'] }}</td><td class="n">{{ $m($r['collected']) }}</td><td class="n">{{ $m($r['commission']) }}</td><td class="n">{{ $r['avg_minutes'] ?? '—' }}</td><td class="n {{ $r['difference'] < 0 ? 'neg' : '' }}">{{ $m($r['difference']) }}</td></tr>
            @empty
                <tr><td colspan="8">{{ __('admin.reports.empty') }}</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </x-filament::section>

    <x-filament::section :heading="__('admin.reports.by_merchant')">
        <div style="overflow-x:auto"><table class="wr-table">
            <thead><tr><th>{{ __('admin.fields.merchant') }}</th><th>{{ __('admin.reports.orders') }}</th><th>{{ __('admin.reports.delivered') }}</th><th>{{ __('admin.reports.returned') }}</th><th>{{ __('admin.fields.cod_collected') }}</th><th>{{ __('admin.reports.revenue') }}</th><th>{{ __('admin.fields.payable') }}</th></tr></thead>
            <tbody>
            @forelse ($merchants as $r)
                <tr><td>{{ $r['name'] }}</td><td class="n">{{ $r['orders'] }}</td><td class="n">{{ $r['delivered'] }}</td><td class="n">{{ $r['returned'] }}</td><td class="n">{{ $m($r['cod']) }}</td><td class="n">{{ $m($r['company_revenue']) }}</td><td class="n {{ $r['net'] < 0 ? 'neg' : '' }}">{{ $m($r['net']) }}</td></tr>
            @empty
                <tr><td colspan="7">{{ __('admin.reports.empty') }}</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </x-filament::section>

    <x-filament::section :heading="__('admin.reports.by_zone')">
        <div style="overflow-x:auto"><table class="wr-table">
            <thead><tr><th>{{ __('admin.fields.zone') }}</th><th>{{ __('admin.reports.orders') }}</th><th>{{ __('admin.reports.delivered') }}</th><th>{{ __('admin.reports.success') }}</th><th>{{ __('admin.reports.avg_minutes') }}</th></tr></thead>
            <tbody>
            @forelse ($zones as $r)
                <tr><td>{{ $r['name'] }}</td><td class="n">{{ $r['orders'] }}</td><td class="n">{{ $r['delivered'] }}</td><td class="n">{{ $r['success'] !== null ? $r['success'].'%' : '—' }}</td><td class="n">{{ $r['avg_minutes'] ?? '—' }}</td></tr>
            @empty
                <tr><td colspan="5">{{ __('admin.reports.empty') }}</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </x-filament::section>
</x-filament-panels::page>
