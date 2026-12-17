<x-filament-panels::page>
    <style>
        .rp-card { border-radius:.8rem; background:var(--color-white, #fff); box-shadow:0 1px 3px rgba(0,0,0,.08); padding:1rem; overflow-x:auto; }
        .dark .rp-card { background:rgb(255 255 255 / .04); }
        .rp-card h2 { font-weight:700; font-size:1.05rem; margin:0 0 .25rem; }
        .rp-card p.d { font-size:.8rem; opacity:.7; margin:0 0 .5rem; }
        .rp-t { width:100%; border-collapse:collapse; font-size:.85rem; font-variant-numeric:tabular-nums; }
        .rp-t th, .rp-t td { padding:.4rem .5rem; border-bottom:1px solid rgb(100 116 139 / .18); text-align:start; white-space:nowrap; }
        .rp-t th { font-weight:600; opacity:.8; }
        .rp-t tfoot td { font-weight:700; }
        .rp-bar { height:.65rem; border-radius:99px; background:#15803D; min-width:2px; }
        .rp-sel { display:flex; gap:.5rem; align-items:center; font-size:.9rem; }
    </style>
    @php($fmt = fn ($minor) => number_format($minor / 100))

    <div class="rp-sel">
        <label for="rp-months">{{ __('admin.reports.months') }}</label>
        <select id="rp-months" wire:model.live="months" class="fi-input" style="width:auto; border-radius:.5rem; padding:.2rem 1.6rem .2rem .5rem;">
            @foreach ([3, 6, 12] as $n)<option value="{{ $n }}">{{ $n }}</option>@endforeach
        </select>
    </div>

    <section class="rp-card">
        <h2>{{ __('admin.reports.revenue_by_plan') }}</h2>
        <table class="rp-t">
            <thead><tr><th>{{ __('admin.fields.plan') }}</th>@foreach ($revenue['months'] as $m)<th dir="ltr">{{ $m }}</th>@endforeach<th>{{ __('admin.reports.total') }}</th></tr></thead>
            <tbody>
                @forelse ($revenue['rows'] as $plan => $row)
                    <tr><td>{{ $plan }}</td>@foreach ($row as $v)<td>{{ $fmt($v) }}</td>@endforeach<td><b>{{ $fmt(array_sum($row)) }}</b></td></tr>
                @empty
                    <tr><td colspan="{{ count($revenue['months']) + 2 }}">—</td></tr>
                @endforelse
            </tbody>
            <tfoot><tr><td>{{ __('admin.reports.total') }}</td>@foreach ($revenue['totals'] as $v)<td>{{ $fmt($v) }}</td>@endforeach<td>{{ $fmt(array_sum($revenue['totals'])) }}</td></tr></tfoot>
        </table>
    </section>

    <div style="display:grid; gap:1rem; grid-template-columns:repeat(auto-fit, minmax(320px, 1fr));">
        <section class="rp-card">
            <h2>{{ __('admin.reports.renewal_rate') }}</h2>
            <p class="d">{{ __('admin.reports.renewal_desc') }}</p>
            <table class="rp-t">
                <thead><tr><th>{{ __('admin.reports.month') }}</th><th>{{ __('admin.reports.ended') }}</th><th>{{ __('admin.reports.renewed') }}</th><th>{{ __('admin.reports.rate') }}</th></tr></thead>
                <tbody>
                    @foreach ($renewal as $m => $r)
                        <tr><td dir="ltr" style="text-align:end">{{ $m }}</td><td>{{ $r['ended'] }}</td><td>{{ $r['renewed'] }}</td><td>{{ $r['rate'] === null ? '—' : $r['rate'].'%' }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </section>

        <section class="rp-card">
            <h2>{{ __('admin.reports.peak_hours') }}</h2>
            @php($max = max(1, max(array_column($peak, 'visits'))))
            <table class="rp-t">
                <thead><tr><th>{{ __('admin.reports.hour') }}</th><th>{{ __('admin.reports.visits') }}</th><th>{{ __('admin.reports.avg_per_day') }}</th><th style="width:45%"></th></tr></thead>
                <tbody>
                    @foreach ($peak as $h => $p)
                        @continue($p['visits'] === 0)
                        <tr><td dir="ltr" style="text-align:end">{{ sprintf('%02d:00', $h) }}</td><td>{{ $p['visits'] }}</td><td>{{ $p['avg'] }}</td>
                            <td><div class="rp-bar" style="width: {{ round($p['visits'] * 100 / $max) }}%"></div></td></tr>
                    @endforeach
                </tbody>
            </table>
        </section>
    </div>
</x-filament-panels::page>
