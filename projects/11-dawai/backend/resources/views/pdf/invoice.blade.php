@php($m = fn ($v) => \App\Filament\Support\Fmt::money((int) $v))
<html dir="rtl" lang="ar">
<head><meta charset="utf-8">@include('pdf._style')</head>
<body>
<table class="head" style="border:0">
    <tr>
        <td style="border:0;width:60%">
            <div class="brand">{{ $d->pharmacy->name }}</div>
            <div class="muted">{{ $d->pharmacy->address }} — {{ $d->pharmacy->district }}</div>
            <div class="muted ltr" style="text-align:right">{{ $d->pharmacy->phone }}</div>
        </td>
        <td style="border:0;text-align:left">
            <img src="{{ public_path('brand/logo.svg') }}" style="height:46px">
            <div class="muted">{{ $network }}</div>
        </td>
    </tr>
</table>

<h2>{{ __('dawai.invoice.title') }}</h2>
<table>
    <tr><td class="k">{{ __('dawai.invoice.number') }}</td><td class="ltr" style="text-align:right">{{ $d->number }}</td></tr>
    <tr><td class="k">{{ __('dawai.invoice.date') }}</td><td>{{ \App\Filament\Support\Fmt::local($d->dispensed_at) }}</td></tr>
    <tr><td class="k">{{ __('dawai.invoice.pharmacist') }}</td><td>{{ $d->pharmacist?->name ?? '-' }}</td></tr>
    <tr><td class="k">{{ __('dawai.invoice.payment') }}</td><td>{{ $d->payment_method->label() }}@if ($d->with_prescription) — {{ __('dawai.invoice.prescription') }}@endif</td></tr>
</table>

<h2>&nbsp;</h2>
<table>
    <thead><tr>
        <th>{{ __('dawai.invoice.medicine') }}</th><th>{{ __('dawai.invoice.batch') }}</th><th>{{ __('dawai.invoice.expiry') }}</th>
        <th>{{ __('dawai.invoice.qty') }}</th><th>{{ __('dawai.invoice.price') }}</th><th>{{ __('dawai.invoice.total') }}</th>
    </tr></thead>
    <tbody>
    @foreach ($d->items as $i)
        <tr>
            <td>{{ $i->medicine?->displayName() }}</td>
            <td class="ltr" style="text-align:right">{{ $i->batch?->batch_no ?? '—' }}</td>
            <td>{{ $i->batch?->expiry_date?->toDateString() ?? '—' }}</td>
            <td>{{ $i->quantity }}</td>
            <td>{{ $m($i->unit_price_minor) }}</td>
            <td>{{ $m($i->line_total_minor) }}</td>
        </tr>
    @endforeach
    <tr><td colspan="5" class="total">{{ __('dawai.invoice.grand_total') }}</td><td class="total">{{ $m($d->total_minor) }}</td></tr>
    </tbody>
</table>
@if ($d->has_conflict)
    <p class="warn">{{ __('dawai.invoice.conflict') }}</p>
@endif
<p class="muted" style="text-align:center;margin-top:24px">{{ $footer }}</p>
</body>
</html>
