<x-filament-widgets::widget>
    <section class="ui-card">
        <div class="ui-card-head"><h2>{{ __('admin.widgets.cases_by_stage') }}</h2><p>{{ __('admin.widgets.cases_total', ['n' => number_format(array_sum($by))]) }}</p></div>
        <div class="ui-card-body">
            <div class="im-road">
                @foreach ($stages as $s)
                    <a href="{{ $url($s) }}" data-stuff="{{ $s->stuff() }}">
                        <b>{{ number_format($by[$s->value]) }}</b>
                        <i style="height: {{ round($by[$s->value] / $top * 9, 2) }}rem; --part: {{ round($by[$s->value] / $top * 100) }}%"></i>
                        <span>{{ $s->label() }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>
</x-filament-widgets::widget>
