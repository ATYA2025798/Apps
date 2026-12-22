@php($max = max(1, ...array_column($rows, 'count')))
<x-filament-widgets::widget>
    <section class="ui-card">
        <header class="ui-card-head">
            <h2>{{ __('admin.widgets.by_status') }}</h2>
            @if ($low)<a href="{{ $parts }}">{{ trans_choice('admin.bench.low_stock', $low) }}</a>@endif
        </header>
        <ul class="ui-card-body sy-status">
            @foreach ($rows as $r)
                <li>
                    <a href="{{ $r['url'] }}">
                        <span>{{ $r['label'] }}</span>
                        <i aria-hidden="true"><u style="inline-size: {{ round($r['count'] * 100 / $max) }}%"><s style="inline-size: {{ $r['count'] ? round($r['late'] * 100 / $r['count']) : 0 }}%"></s></u></i>
                        <b>{{ $r['count'] }}</b>
                        <small>@if ($r['late']){{ trans_choice('admin.bench.late_here', $r['late']) }}@endif</small>
                    </a>
                </li>
            @endforeach
        </ul>
    </section>
</x-filament-widgets::widget>
