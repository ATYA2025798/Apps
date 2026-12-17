@php($s = $bill->subscriber)
<html><head><meta charset="utf-8">@include('pdf._style')</head><body>
@include('pdf._head', ['title' => __('muwalledi.receipt.bill_title').' — '.$bill->number])
<table>
    <tr><td class="k">{{ __('admin.fields.subscriber') }}</td><td>{{ $s->name }} ({{ $s->account_no }})</td></tr>
    <tr><td class="k">{{ __('admin.fields.line') }}</td><td>{{ $s->line?->name }} — {{ $s->line?->powerSource?->name }}</td></tr>
    <tr><td class="k">{{ __('admin.fields.period') }}</td><td>{{ $bill->period->type->label() }}: <span class="ltr">{{ $bill->period->starts_on->format('Y-m-d') }} — {{ $bill->period->ends_on->format('Y-m-d') }}</span></td></tr>
    <tr><td class="k">{{ __('admin.fields.billing_type') }}</td><td>{{ $bill->billing_type->label() }}</td></tr>
    @if($bill->consumption_kwh !== null)
        <tr><td class="k">{{ __('admin.fields.previous_reading') }} / {{ __('admin.fields.current_reading') }}</td><td class="ltr">{{ $bill->previous_reading ?? '-' }} — {{ $bill->current_reading }}</td></tr>
        <tr><td class="k">{{ __('admin.fields.consumption_kwh') }}</td><td class="ltr">{{ number_format($bill->consumption_kwh) }} kWh × {{ $currency->format($bill->unit_price_minor) }}</td></tr>
    @elseif($bill->amperes !== null)
        <tr><td class="k">{{ __('admin.fields.contracted_amperes') }}</td><td class="ltr">{{ $bill->amperes }} A × {{ $currency->format($bill->unit_price_minor) }}</td></tr>
    @endif
    <tr><td class="k">{{ __('admin.fields.amount') }}</td><td class="total">{{ $currency->format($bill->amount_minor) }}</td></tr>
    <tr><td class="k">{{ __('admin.fields.previous_balance') }}</td><td>{{ $currency->format($bill->previous_balance_minor) }}</td></tr>
    <tr><td class="k">{{ __('admin.fields.total_due') }}</td><td class="total">{{ $currency->format($bill->total_minor) }}</td></tr>
    <tr><td class="k">{{ __('admin.fields.paid') }}</td><td class="paid">{{ $currency->format($bill->paid_minor) }}</td></tr>
    <tr><td class="k">{{ __('admin.fields.status') }}</td><td>{{ $bill->status->label() }}</td></tr>
    <tr><td class="k">{{ __('admin.fields.due_date') }}</td><td class="ltr">{{ $bill->due_date->format('Y-m-d') }}</td></tr>
</table>
@if($bill->above_cap)
    <p class="warn">{{ __('admin.cap.bill_note') }}</p>
@endif
<p class="muted">{{ __('muwalledi.receipt.thanks') }}</p>
</body></html>
