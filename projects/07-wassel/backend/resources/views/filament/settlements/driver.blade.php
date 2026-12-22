@php
    /** @var \App\Models\DriverSettlement $s */
    $s = $getRecord()->loadMissing(['driver', 'closer', 'orders.merchant', 'orders.events']);
    $m = fn ($v) => \App\Support\Money::format($v);
@endphp
<div class="wz-stack">
    <section class="ui-card" style="height: auto">
        <dl class="wz-sum">
            <div><dt>{{ __('admin.fields.collected_total') }}</dt><dd class="ui-n">{{ $m($s->collected_total) }}</dd></div>
            <div><dt><i>−</i>{{ __('admin.fields.driver_commission') }}</dt><dd class="ui-n">{{ $m($s->driver_commission) }}</dd></div>
            <div class="wz-owed"><dt><i>=</i>{{ __('admin.fields.expected_handover') }}</dt><dd class="ui-n">{{ $m($s->expected_handover) }}</dd></div>
            @if ($s->received_amount !== null)
                <div><dt>{{ __('admin.fields.received_amount') }}</dt><dd class="ui-n">{{ $m($s->received_amount) }}</dd></div>
                <div><dt>{{ __('admin.fields.difference') }}</dt><dd class="ui-n {{ $s->difference < 0 ? 'neg' : ($s->difference > 0 ? 'pos' : '') }}">{{ $s->difference ? $m($s->difference) : __('admin.settlement.exact') }}</dd></div>
            @endif
        </dl>
        <div class="wz-facts">
            <p><span>{{ __('admin.fields.status') }}</span> {{ $s->status->label() }}</p>
            <p><span>{{ __('admin.fields.orders_count') }}</span> {{ $s->orders_count }}</p>
            <p><span>{{ __('admin.fields.fees_total') }}</span> {{ $m($s->fees_total) }}</p>
            @if ($s->closer)<p><span>{{ __('admin.fields.closed_by') }}</span> {{ $s->closer->name }}</p>@endif
            @if ($s->notes)<p><span>{{ __('admin.fields.notes') }}</span> {{ $s->notes }}</p>@endif
        </div>
    </section>
    <section class="ui-card" style="height: auto">
        <div class="ui-card-head"><h2>{{ __('admin.resources.order.many') }}</h2></div>
        <div class="wz-scroll"><table class="wz-table">
            <thead><tr><th>{{ __('admin.fields.number') }}</th><th>{{ __('admin.fields.status') }}</th><th>{{ __('admin.fields.merchant') }}</th><th>{{ __('admin.fields.collected_total') }}</th><th>{{ __('admin.fields.driver_commission') }}</th></tr></thead>
            <tbody>
            @forelse ($s->orders as $o)
                <tr><td><a class="wz-plate" href="{{ route('filament.admin.resources.orders.view', $o) }}">{{ $o->number }}</a></td><td>{{ $o->status->label() }}</td><td>{{ $o->merchant?->name }}</td><td class="ui-n">{{ $m($o->collected_amount ?? 0) }}@if ($o->status === \App\Enums\OrderStatus::Delivered && $o->collected_amount !== $o->amountToCollect())<p class="neg">{{ __('admin.settlement.was_due', ['amount' => $m($o->amountToCollect())]) }} {{ $o->events->firstWhere('status', $o->status)?->note }}</p>@endif</td><td class="ui-n">{{ $m($o->driver_commission ?? 0) }}</td></tr>
            @empty
                <tr><td colspan="5">{{ __('admin.settlement.no_orders') }}</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </section>
</div>
