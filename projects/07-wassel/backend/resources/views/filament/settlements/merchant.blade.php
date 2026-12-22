@php
    /** @var \App\Models\MerchantSettlement $s */
    $s = $getRecord()->loadMissing(['merchant', 'orders']);
    $m = fn ($v) => \App\Support\Money::format($v);
@endphp
<div class="wz-stack">
    <section class="ui-card" style="height: auto">
        <dl class="wz-sum">
            <div><dt>{{ __('admin.fields.cod_collected') }}</dt><dd class="ui-n">{{ $m($s->cod_collected) }}</dd></div>
            <div><dt><i>−</i>{{ __('admin.fields.fees_deducted') }}</dt><dd class="ui-n">{{ $m($s->fees_deducted) }}</dd></div>
            <div><dt><i>−</i>{{ __('admin.fields.return_fees') }}</dt><dd class="ui-n">{{ $m($s->return_fees) }}</dd></div>
            <div class="wz-owed"><dt><i>=</i>{{ __('admin.fields.payable') }}</dt><dd class="ui-n {{ $s->payable < 0 ? 'neg' : '' }}">{{ $m($s->payable) }}</dd></div>
        </dl>
        <div class="wz-facts">
            <p><span>{{ __('admin.fields.status') }}</span> {{ $s->status->label() }}</p>
            <p><span>{{ __('admin.fields.period') }}</span> {{ __('admin.settlement.period', ['from' => $s->period_from->format('Y-m-d'), 'to' => $s->period_to->format('Y-m-d')]) }}</p>
            @if ($s->paid_at)<p><span>{{ __('admin.fields.paid_at') }}</span> {{ $s->paid_at->setTimezone(\App\Support\Clock::TZ)->format('Y-m-d H:i') }}</p>@endif
            @if ($s->payment_reference)<p><span>{{ __('admin.fields.payment_reference') }}</span> {{ $s->payment_reference }}</p>@endif
        </div>
    </section>
    <section class="ui-card" style="height: auto">
        <div class="ui-card-head"><h2>{{ __('admin.resources.order.many') }}</h2></div>
        <div class="wz-scroll"><table class="wz-table">
            <thead><tr><th>{{ __('admin.fields.number') }}</th><th>{{ __('admin.fields.status') }}</th><th>{{ __('admin.fields.cod_amount') }}</th><th>{{ __('admin.fields.delivery_fee') }}</th><th>{{ __('admin.fields.fee_payer') }}</th><th>{{ __('admin.fields.merchant_net') }}</th></tr></thead>
            <tbody>
            @forelse ($s->orders as $o)
                <tr><td><a class="wz-plate" href="{{ route('filament.admin.resources.orders.view', $o) }}">{{ $o->number }}</a></td><td>{{ $o->status->label() }}</td><td class="ui-n">{{ $m($o->cod_amount) }}</td><td class="ui-n">{{ $m($o->delivery_fee) }}</td><td>{{ $o->fee_payer->label() }}</td><td class="ui-n {{ $o->merchantNet() < 0 ? 'neg' : '' }}">{{ $m($o->merchantNet()) }}</td></tr>
            @empty
                <tr><td colspan="6">{{ __('admin.settlement.no_orders') }}</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </section>
</div>
