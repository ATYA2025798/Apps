<x-filament-widgets::widget>
    <section class="ui-card">
        <div class="ui-card-head"><h2>{{ __('admin.widgets.units_by_damage') }}</h2></div>
        <div class="ui-card-body">
            <div class="im-harm">
                @foreach ($levels as $d)
                    <div>{{ $d->label() }}<i style="width: {{ round($by[$d->value] / $top * 100, 1) }}%; background: {{ $d->hex() }}"></i><b>{{ number_format($by[$d->value]) }}</b></div>
                @endforeach
            </div>
        </div>
    </section>
</x-filament-widgets::widget>
