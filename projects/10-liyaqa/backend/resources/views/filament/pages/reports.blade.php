<x-filament-panels::page>
    @php($fmt = fn (int $minor) => number_format($minor / 100))
    <div class="lq-tools">
        <div class="lq-pick" role="group" aria-label="{{ __('admin.reports.months') }}">
            @foreach ([3, 6, 12] as $n)
                <button type="button" aria-pressed="{{ (int) $this->months === $n ? 'true' : 'false' }}" wire:click="$set('months', {{ $n }})">{{ trans_choice('admin.reports.last', $n) }}</button>
            @endforeach
        </div>
    </div>

    <section class="ui-card" style="height: auto">
        <header class="ui-card-head"><h2>{{ __('admin.reports.revenue_by_plan') }}</h2></header>
        <div class="lq-scroll">
            <table class="lq-table">
                <thead><tr><th>{{ __('admin.fields.plan') }}</th>@foreach ($revenue['months'] as $m)<th><bdi dir="ltr">{{ $m }}</bdi></th>@endforeach<th>{{ __('admin.reports.total') }}</th></tr></thead>
                <tbody>
                    @forelse ($revenue['rows'] as $plan => $row)
                        <tr><td>{{ $plan }}</td>@foreach ($row as $v)<td @if (! $v) data-nil @endif>{{ $fmt($v) }}</td>@endforeach<td>{{ $fmt(array_sum($row)) }}</td></tr>
                    @empty
                        <tr><td colspan="{{ count($revenue['months']) + 2 }}">{{ __('admin.widgets.empty') }}</td></tr>
                    @endforelse
                </tbody>
                <tfoot><tr><td>{{ __('admin.reports.total') }}</td>@foreach ($revenue['totals'] as $v)<td>{{ $fmt($v) }}</td>@endforeach<td>{{ $fmt(array_sum($revenue['totals'])) }}</td></tr></tfoot>
            </table>
        </div>
    </section>

    <div class="lq-two">
        <section class="ui-card">
            <header class="ui-card-head"><h2>{{ __('admin.reports.renewal_rate') }}</h2></header>
            <ul class="lq-renew">
                @foreach ($renewal as $m => $r)
                    <li>
                        <bdi dir="ltr">{{ $m }}</bdi>
                        <i aria-hidden="true"><u style="inline-size: {{ $r['rate'] ?? 0 }}%"></u></i>
                        <b>{{ $r['rate'] === null ? '' : round($r['rate']).'%' }}</b>
                        <small>{{ $r['ended'] ? __('admin.reports.renewed_of', ['renewed' => $r['renewed'], 'ended' => $r['ended']]) : __('admin.reports.none_ended') }}</small>
                    </li>
                @endforeach
            </ul>
            <p class="lq-empty">{{ __('admin.reports.renewal_desc') }}</p>
        </section>

        <section class="ui-card">
            @php($max = max(1, max(array_column($peak, 'visits'))))
            @php($busy = array_filter($peak, fn (array $p) => $p['visits'] > 0))
            <header class="ui-card-head"><h2>{{ __('admin.reports.peak_hours') }}</h2><p>{{ __('admin.reports.peak_unit') }}</p></header>
            @if ($busy)
                <div class="lq-peak">
                    @foreach (range(min(array_keys($busy)), max(array_keys($busy))) as $h)
                        <div @if ($peak[$h]['visits'] === $max) data-top @endif title="{{ __('admin.reports.peak_hour', ['h' => sprintf('%02d:00', $h), 'n' => $peak[$h]['visits']]) }}">
                            <b>{{ $peak[$h]['avg'] }}</b><i style="height: {{ round($peak[$h]['visits'] * 72 / $max, 1) }}%"></i>{{ $h }}
                        </div>
                    @endforeach
                </div>
            @else
                <p class="lq-empty">{{ __('admin.widgets.empty') }}</p>
            @endif
        </section>
    </div>
</x-filament-panels::page>