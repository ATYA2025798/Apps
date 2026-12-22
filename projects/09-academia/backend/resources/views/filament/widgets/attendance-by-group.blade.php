<x-filament-widgets::widget>
    <section class="ui-card">
        <header class="ui-card-head"><h2>{{ __('admin.widgets.attendance_by_group') }}</h2><p class="ac-key">{{ __('admin.widgets.attendance_key') }}</p></header>
        <ul class="ui-card-body ac-groups">
            @forelse ($rows as $r)
                @php($low = $r['held'] > 0 && $r['pct'] < $r['min'])
                <li>
                    <a href="{{ $r['url'] }}" @if ($low) data-low @endif>
                        <span><strong>{{ $r['title'] }}</strong><small><bdi>{{ $r['label'] }}</bdi>{{ __('admin.widgets.held', ['held' => $r['held'], 'all' => $r['all']]) }}</small></span>
                        <i aria-hidden="true"><u style="inline-size: {{ $r['pct'] }}%"></u><s style="inset-inline-start: {{ $r['min'] }}%"></s></i>
                        <b>{{ $r['held'] ? round($r['pct']).'%' : '—' }}</b>
                        <em>@if ($low){{ __('admin.widgets.below', ['min' => $r['min']]) }}@endif</em>
                    </a>
                </li>
            @empty
                <li class="ac-empty">{{ __('admin.widgets.no_running') }}</li>
            @endforelse
        </ul>
    </section>
</x-filament-widgets::widget>
