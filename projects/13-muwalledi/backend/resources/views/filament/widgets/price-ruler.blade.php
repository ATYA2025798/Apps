@php
    use App\Filament\Support\Fmt;
@endphp
<x-filament-widgets::widget>
    <section class="mw-card">
        <div class="mw-card-head">
            <h2>{{ __('admin.price.title') }}</h2>
            <p>{{ __('admin.reports.last_4_weeks') }}</p>
        </div>
        <div class="mw-card-body">
            @if ($cost === null || $sale === null)
                <p class="mw-sub">{{ __('admin.price.empty') }}</p>
            @else
                <div class="mw-ruler">
                    <div class="mw-ruler-bar" aria-hidden="true">
                        <i style="height: {{ $at(min($cost, $sale)) }}%"></i>
                        @if ($sale > $cost)
                            <b style="bottom: {{ $at($cost) }}%; height: {{ $at($sale - $cost) }}%"></b>
                        @endif
                    </div>
                    <div class="mw-ruler-cap" style="bottom: {{ $at($cap) }}%" aria-hidden="true"></div>
                    <p class="mw-ruler-mark" data-side="start" @if ($sale > $cap) data-over @endif style="bottom: {{ $marks['sale'] }}%">{{ __('admin.price.sale') }} <strong><span class="mw-n">{{ Fmt::money($sale) }}</span></strong></p>
                    <p class="mw-ruler-mark" data-side="end" style="bottom: {{ $marks['cap'] }}%">{{ __('admin.price.cap') }} <strong><span class="mw-n">{{ Fmt::money($cap) }}</span></strong></p>
                    <p class="mw-ruler-mark" data-side="{{ $marks['side'] }}" style="bottom: {{ $marks['cost'] }}%">{{ __('admin.price.cost') }} <strong><span class="mw-n">{{ Fmt::money($cost) }}</span></strong></p>
                </div>
                <p class="mw-verdict">
                    @if ($sale > $cap)
                        {{ __('admin.price.over_cap') }}
                    @elseif ($cost >= $sale)
                        {{ __('admin.price.loss') }}
                    @else
                        {!! __('admin.price.keeps', ['amount' => '<b class="mw-n">'.e(Fmt::money($sale - $cost)).'</b>']) !!}
                    @endif
                </p>
            @endif
        </div>
    </section>
</x-filament-widgets::widget>
