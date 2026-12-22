@php
    use App\Filament\Resources\Orphans\OrphanResource;
    use App\Filament\Resources\Payments\PaymentResource;
    use App\Filament\Resources\Sponsorships\SponsorshipResource;
    use App\Filament\Support\Fmt;
@endphp
<x-filament-widgets::widget>
    <section class="ui-card">
        <div class="ui-card-head"><h2>{{ __('admin.widgets.standing') }}</h2></div>
        <div class="ui-card-body">
            <dl class="ka-facts">
                <div>
                    <dt>{{ __('admin.widgets.waiting_orphans') }}</dt>
                    <dd>{{ $stats['waiting'] }}</dd>
                    <a href="{{ OrphanResource::getUrl('index', ['tab' => 'awaiting_sponsor']) }}">{{ __('admin.widgets.see_waiting') }}</a>
                </div>
                <div>
                    <dt>{{ __('admin.widgets.active_sponsorships') }}</dt>
                    <dd>{{ $stats['active'] }}</dd>
                    <a href="{{ SponsorshipResource::getUrl('index') }}">{{ __('admin.widgets.see_active') }}</a>
                </div>
                @if ($stats['unpaid'])
                    <div>
                        <dt>{{ __('admin.widgets.unpaid_month') }}</dt>
                        <dd>{{ $stats['unpaid'] }}</dd>
                        <a href="{{ SponsorshipResource::getUrl('index', ['filters' => ['unpaid' => ['isActive' => true]]]) }}">{{ __('admin.widgets.see_unpaid') }}</a>
                    </div>
                @endif
                <div>
                    <dt>{{ __('admin.widgets.paid_month') }}</dt>
                    <dd><span class="ui-n">{{ Fmt::money($paid, 'ILS') }}</span></dd>
                    <a href="{{ PaymentResource::getUrl('index') }}">{{ __('admin.widgets.see_payments') }}</a>
                </div>
            </dl>
        </div>
    </section>
</x-filament-widgets::widget>