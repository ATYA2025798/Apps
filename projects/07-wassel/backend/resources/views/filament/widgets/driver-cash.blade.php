<x-filament-widgets::widget style="height: 100%">
    <section class="ui-card">
        <div class="ui-card-head"><h2>{{ __('admin.widgets.cash_with_drivers') }}</h2><a href="{{ $all }}">{{ __('admin.widgets.receive') }}</a></div>
        <div style="padding: 1rem 1.25rem .25rem"><p class="ui-figure ui-n">{{ \App\Support\Money::format($total) }}</p></div>
        @if ($rows->isEmpty())
            <p class="wz-none">{{ __('admin.widgets.no_cash') }}</p>
        @else
            <ul class="wz-cash">
                @foreach ($rows as $r)
                    <li><a href="{{ \App\Filament\Resources\DriverSettlements\DriverSettlementResource::getUrl('view', ['record' => $r]) }}">
                        <x-vehicle :type="$r->driver?->vehicle_type?->value" />
                        <strong>{{ $r->driver?->name }}</strong>
                        <b class="ui-n">{{ \App\Support\Money::format($r->expected_handover) }}</b>
                        <i style="--f: {{ round($r->expected_handover / $most, 3) }}"></i>
                    </a></li>
                @endforeach
            </ul>
        @endif
    </section>
</x-filament-widgets::widget>
