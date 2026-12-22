@use('App\Filament\Support\Fmt')
<html dir="rtl" lang="ar">
<head><meta charset="utf-8">@include('pdf._style')
<style>
    .band td { background: #0F766E; color: #FFFFFF; padding: 7mm 8mm; vertical-align: middle; line-height: 1.7; }
    .band .soft { color: #D3EFEB; font-size: 9pt; }
    .who td { padding: 6mm 0 7mm; line-height: 1.8; }
    .who .k { color: #5A6B6F; font-size: 9pt; }
    .items th { padding: 2.6mm 2mm; color: #5A6B6F; font-size: 9pt; font-weight: normal; border-bottom: .4mm solid #13211F; }
    .items td { padding: 3.2mm 2mm; border-bottom: .2mm solid #D8DFE1; }
    .items .sub { color: #5A6B6F; font-size: 9pt; }
    .sum td { padding: 6mm 2mm 0; vertical-align: bottom; }
    .sum .amount { font-size: 24pt; font-weight: bold; line-height: 1.1; text-align: left; }
    .note { margin-top: 7mm; padding: 3mm 4mm; border-right: 1mm solid #B3261E; color: #B3261E; }
</style></head>
<body>
<table class="band"><tr>
    <td><span style="font-size:17pt; font-weight:bold">{{ $d->pharmacy->name }}</span><br><span class="soft">{{ implode('، ', array_filter([$d->pharmacy->address, $d->pharmacy->district])) }}@if ($d->pharmacy->phone)، &#8234;{{ $d->pharmacy->phone }}&#8236;@endif</span></td>
    <td style="width:36%; text-align:left"><span style="font-size:14pt; font-weight:bold">{{ __('dawai.invoice.title') }}</span><br><span class="soft">&#8234;{{ $d->number }}&#8236;</span></td>
</tr></table>
<table class="who"><tr>
    <td><span class="k">{{ __('dawai.invoice.date') }}</span><br>&#8234;{{ Fmt::local($d->dispensed_at) }}&#8236;</td>
    <td><span class="k">{{ __('dawai.invoice.pharmacist') }}</span><br>{{ $d->pharmacist?->name ?? __('admin.fields.system') }}</td>
    <td><span class="k">{{ __('dawai.invoice.payment') }}</span><br>{{ $d->payment_method->label() }}@if ($d->with_prescription)، {{ __('dawai.invoice.prescription') }}@endif</td>
</tr></table>
<table class="items">
    <thead><tr>
        <th style="width:48%">{{ __('dawai.invoice.medicine') }}</th><th>{{ __('dawai.invoice.qty') }}</th>
        <th>{{ __('dawai.invoice.price') }}</th><th style="text-align:left">{{ __('dawai.invoice.total') }}</th>
    </tr></thead>
    <tbody>
    @foreach ($d->items as $i)
        <tr>
            <td><b>{{ str_replace(["\u{2066}", "\u{2069}"], ["\u{202A}", "\u{202C}"], (string) Fmt::medicine($i->medicine)) }}</b>@if ($i->batch)<br><span class="sub">{{ __('dawai.invoice.batch') }} &#8234;{{ $i->batch->batch_no }}&#8236;، {{ __('dawai.invoice.expiry') }} &#8234;{{ $i->batch->expiry_date->toDateString() }}&#8236;</span>@endif</td>
            <td>{{ $i->quantity }}</td>
            <td>{{ Fmt::plain((int) $i->unit_price_minor) }}</td>
            <td style="text-align:left">{{ Fmt::plain((int) $i->line_total_minor) }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
<table class="sum"><tr>
    <td>{{ __('dawai.invoice.grand_total') }}</td>
    <td class="amount">{{ Fmt::plain((int) $d->total_minor) }}</td>
</tr></table>
@if ($d->has_conflict)
    <p class="note">{{ __('dawai.invoice.conflict') }}</p>
@endif
<p class="mute" style="font-size:9pt; margin-top:12mm">{{ $network }}@if ($footer)<br>{{ $footer }}@endif</p>
</body>
</html>
