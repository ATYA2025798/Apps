@php
    /** @var \App\Models\Order $o */
    $o = $getRecord()->loadMissing(['merchant', 'customer', 'address', 'zone', 'driver', 'proof', 'events.actor', 'events.driver', 'driverSettlement', 'merchantSettlement']);
    $m = fn ($v) => \App\Support\Money::format($v);
    $staff = auth()->user()->isStaff();
    $maps = $o->address?->mapsUrl();
@endphp
<div class="wz-order">
    <div class="wz-stack">
        <article class="wz-label">
            <header><span class="wz-plate">{{ $o->number }}</span><x-status-word :status="$o->status" /></header>
            <div>
                <section>
                    <p class="wz-zone-name">{{ $o->zone?->name }}</p>
                    <p class="wz-address">@if ($maps)<a href="{{ $maps }}" target="_blank" rel="noopener">{{ $o->address?->description }}</a>@else{{ $o->address?->description }}@endif</p>
                    <p style="margin-top: 1rem"><strong>{{ $o->customer?->name }}</strong> <a class="ui-u" href="tel:{{ $o->customer?->phone }}">{{ $o->customer?->phone }}</a></p>
                </section>
                <section>
                    <small>{{ __('admin.fields.amount_to_collect') }}</small>
                    <p class="wz-cod ui-n">{{ $o->amountToCollect() ? $m($o->amountToCollect()) : __('admin.fields.prepaid') }}</p>
                    <small style="margin-top: 1rem">{{ __('admin.fields.merchant') }}</small>
                    <strong>{{ $o->merchant?->name }}</strong>
                    <small style="margin-top: .5rem">{{ __('admin.fields.driver') }}</small>
                    <strong>{{ $o->driver?->name ?? __('admin.fields.no_driver') }}</strong>
                </section>
            </div>
            @if ($o->notes)<footer>{{ $o->notes }}</footer>@endif
        </article>

        <section class="ui-card">
            <div class="ui-card-head"><h2>{{ __('admin.sections.money') }}</h2></div>
            <div class="ui-card-body">
                <dl class="ui-lines">
                    <div><dt>{{ __('admin.fields.cod_amount') }}</dt><dd class="ui-n">{{ $m($o->cod_amount) }}</dd></div>
                    <div><dt>{{ __('admin.fields.delivery_fee_on', ['payer' => $o->fee_payer->label()]) }}</dt><dd class="ui-n">{{ $m($o->delivery_fee) }}</dd></div>
                    @if ($o->collected_amount !== null)<div><dt>{{ __('admin.fields.collected_amount') }}</dt><dd class="ui-n">{{ $m($o->collected_amount) }}</dd></div>@endif
                    @if ($o->return_fee > 0)<div><dt>{{ __('admin.fields.return_fee') }}</dt><dd class="ui-n">{{ $m($o->return_fee) }}</dd></div>@endif
                    @if ($staff && $o->status->isFinal() && $o->driver_commission !== null)<div><dt>{{ __('admin.fields.driver_commission') }}</dt><dd class="ui-n">{{ $m($o->driver_commission) }}</dd></div>@endif
                    @if ($o->status->isFinal())<div><dt>{{ __('admin.fields.merchant_net') }}</dt><dd class="ui-n">{{ $m($o->merchantNet()) }}</dd></div>@endif
                    @if ($staff && $o->driverSettlement)
                        <div><dt>{{ __('admin.fields.driver_settlement') }}</dt><dd><a class="ui-link" href="{{ \App\Filament\Resources\DriverSettlements\DriverSettlementResource::getUrl('view', ['record' => $o->driverSettlement]) }}">{{ $o->driverSettlement->id }}، {{ $o->driverSettlement->status->label() }}</a></dd></div>
                    @endif
                    @if ($o->merchantSettlement)
                        <div><dt>{{ __('admin.fields.merchant_settlement') }}</dt><dd><a class="ui-link" href="{{ \App\Filament\Resources\MerchantSettlements\MerchantSettlementResource::getUrl('view', ['record' => $o->merchantSettlement]) }}">{{ $o->merchantSettlement->id }}، {{ $o->merchantSettlement->status->label() }}</a></dd></div>
                    @endif
                </dl>
            </div>
        </section>
    </div>

    <section class="ui-card">
        <div class="ui-card-head"><h2>{{ __('admin.sections.timeline') }}</h2>@if ($o->attempts)<p>{{ __('admin.board.attempt', ['n' => $o->attempts]) }}</p>@endif</div>
        <ol class="wz-way">
            @foreach ($o->events as $e)
                <li @if ($e->status->value === 'failed') data-failed @elseif ($e->status->value === 'delivered') data-done @endif>
                    <div><strong>{{ $e->status->label() }}</strong><time>{{ $e->happened_at->setTimezone(\App\Support\Clock::TZ)->format('m-d H:i') }}</time></div>
                    @if ($who = $e->actor?->name ?? $e->driver?->name)<p>{{ $who }}</p>@endif
                    @if ($e->reason)<p style="color: var(--ui-bad)">{{ $e->reason->label() }}</p>@endif
                    @if ($e->note)<p>{{ $e->note }}</p>@endif
                    @if ($e->status->value === 'delivered' && $o->proof?->recipient_name)<p>{{ __('admin.fields.recipient_name') }}: {{ $o->proof->recipient_name }}</p>@endif
                    @if ($e->photo_path)<a href="{{ route('media.event', $e) }}" target="_blank" rel="noopener"><img src="{{ route('media.event', $e) }}" alt="{{ __('admin.fields.photo') }}" loading="lazy"></a>@endif
                </li>
            @endforeach
        </ol>
    </section>
</div>
