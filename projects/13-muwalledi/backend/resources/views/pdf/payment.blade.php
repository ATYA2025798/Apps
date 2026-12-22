@php($s = $payment->subscriber)
<html><head><meta charset="utf-8">@include('pdf._style')</head><body>
@include('pdf._head', ['title' => __('muwalledi.receipt.title').' — '.$payment->receipt_no])
<table>
    @if ($payment->reversed_at)
<tr><td class="k">{{ __('admin.fields.status') }}</td><td><b>{{ __('admin.messages.reversed', ['reason' => $payment->reversal_reason]) }}</b></td></tr>
@endif
<tr><td class="k">{{ __('admin.fields.receipt_no') }}</td><td class="ltr">{{ $payment->receipt_no }}</td></tr>
    <tr><td class="k">{{ __('admin.fields.subscriber') }}</td><td>{{ $s->name }} ({{ $s->account_no }})</td></tr>
    <tr><td class="k">{{ __('admin.fields.line') }}</td><td>{{ $s->line?->name }}</td></tr>
    <tr><td class="k">{{ __('admin.fields.paid_at') }}</td><td class="ltr">{{ $payment->paid_at->setTimezone(config('muwalledi.display_timezone'))->format('Y-m-d H:i') }}</td></tr>
    <tr><td class="k">{{ __('admin.fields.method') }}</td><td>{{ $payment->method->label() }}</td></tr>
    <tr><td class="k">{{ __('admin.fields.amount') }}</td><td class="total">{{ $currency->format($payment->amount_minor) }}</td></tr>
    @if($payment->received_currency !== $payment->currency)
        <tr><td class="k">{{ __('admin.fields.received') }}</td><td>{{ $payment->received_currency->format($payment->received_amount_minor) }} ({{ __('admin.fields.exchange_rate') }} {{ $payment->exchange_rate }})</td></tr>
    @endif
    @if($payment->collector)
        <tr><td class="k">{{ __('admin.fields.collector') }}</td><td>{{ $payment->collector->name }}</td></tr>
    @endif
</table>
@if($payment->allocations->isNotEmpty())
    <h2>{{ __('admin.fields.applied_to') }}</h2>
    <table>
        <tr><th>{{ __('admin.fields.bill') }}</th><th>{{ __('admin.fields.period') }}</th><th>{{ __('admin.fields.amount') }}</th></tr>
        @foreach($payment->allocations as $a)
            <tr><td class="ltr">{{ $a->bill->number }}</td><td class="ltr">{{ $a->bill->period->ends_on->format('Y-m-d') }}</td><td>{{ $currency->format($a->amount_minor) }}</td></tr>
        @endforeach
    </table>
@endif
<div class="box">{{ __('admin.fields.balance_after') }}: <b class="{{ $balance > 0 ? 'debt' : 'paid' }}">{{ $currency->format($balance) }}</b></div>
<p class="muted">{{ __('muwalledi.receipt.thanks') }}</p>
</body></html>
