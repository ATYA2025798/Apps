@php
    use App\Filament\Resources\Bills\BillResource;
    use App\Filament\Resources\Payments\PaymentResource;
    use App\Filament\Resources\Subscribers\SubscriberResource;
    use App\Filament\Support\Fmt;
    [$owed, $symbol] = explode(' ', Fmt::money($outstanding), 2);
    $latest = $cycles->first();
@endphp
<x-filament-widgets::widget wire:poll.120s>
    <section class="mw-card">
        <div class="mw-card-head">
            <h2>{{ __('admin.widgets.outstanding') }}</h2>
            <a href="{{ SubscriberResource::getUrl('index', ['filters' => ['in_debt' => ['isActive' => true]]]) }}">{{ __('admin.widgets.who_owes') }}</a>
        </div>
        <div class="mw-card-body">
            <p class="mw-owed"><span class="mw-n">{{ $owed }} <small>{{ $symbol }}</small></span></p>

            @if ($latest)
                <div class="mw-cycles">
                    <h3>{{ __('admin.widgets.cycles') }}</h3>
                    @foreach ($cycles as $c)
                        <div class="mw-cycle" @if ($loop->first) data-latest @endif title="{{ Fmt::money($c['paid']) }} / {{ Fmt::money($c['billed']) }}">
                            <span class="mw-n">{{ $c['from']->format('d/m') }} – {{ $c['to']->format('d/m') }}</span>
                            <span class="mw-track"><i style="width: {{ min(100, $c['rate']) }}%"></i></span>
                            <b>{{ $c['rate'] }}%</b>
                        </div>
                    @endforeach
                </div>
            @endif

            <dl class="mw-facts">
                <div>
                    <dt>{{ __('admin.widgets.collected_week') }}</dt>
                    <dd><a href="{{ PaymentResource::getUrl('index') }}"><span class="mw-n">{{ Fmt::money($collected) }}</span></a></dd>
                </div>
                @if ($latest)
                    <div>
                        <dt>{{ __('admin.widgets.left_latest') }}</dt>
                        <dd><a href="{{ BillResource::getUrl('index') }}"><span class="mw-n">{{ Fmt::money($latest['billed'] - $latest['paid']) }}</span></a></dd>
                    </div>
                @endif
            </dl>
        </div>
    </section>
</x-filament-widgets::widget>
