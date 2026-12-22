@php
    use App\Enums\CheckResult;
    use App\Support\Clock;
    use App\Support\Money;
@endphp
<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('siyanati.receipt.title') }} {{ $ticket->number }}</title>
    <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}">
    {{--
      80 mm thermal paper: printable width ≈ 72 mm. Black only, no backgrounds (thermal heads ignore colour).
      Arabic is shaped by the browser with the bundled IBM Plex Sans Arabic font, so ligatures print correctly
      on any printer driver (the page is printed as an image by the OS driver).
    --}}
    <style>
        @page { size: 80mm auto; margin: 0; }
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; background: #fff; color: #000; }
        body { width: 80mm; padding: 3mm 4mm; font-family: 'IBM Plex Sans Arabic', 'Arial', sans-serif; font-size: 12.5px; line-height: 1.45; }
        .c { text-align: center; }
        .shop { font-size: 16px; font-weight: 700; }
        .num { font-size: 22px; font-weight: 700; letter-spacing: .5px; direction: ltr; unicode-bidi: embed; }
        .ltr { direction: ltr; unicode-bidi: embed; }
        hr { border: 0; border-top: 1px dashed #000; margin: 6px 0; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 1px 0; vertical-align: top; }
        td.k { width: 34%; font-weight: 600; }
        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0 8px; }
        .qr svg { width: 34mm; height: 34mm; }
        .qr svg path, .qr svg rect { fill: #000; }
        .sig { max-width: 60mm; max-height: 22mm; }
        .terms { font-size: 10.5px; }
        .terms li { margin-bottom: 2px; }
        .noprint { margin: 8px 0; }
        .noprint button { font: inherit; font-weight: 600; padding: 8px 18px; }
        @media screen { body { box-sizing: border-box; margin: 2rem auto; } .noprint button { padding: .6rem 1.75rem; margin-bottom: 1rem; font: inherit; font-weight: 600; color: #fff; background: #334155; border: 0; border-radius: 4px; cursor: pointer; } }
        @media print { .noprint { display: none; } }
    </style>
</head>
<body @if ($autoprint) onload="window.print()" @endif>
<div class="noprint c"><button type="button" onclick="window.print()">{{ __('siyanati.receipt.print') }}</button></div>

<div class="c">
    <img src="{{ asset('brand/logo-mark.svg') }}" alt="" width="40" height="40" style="filter: grayscale(1) contrast(2)">
    <div class="shop">{{ $shop['name'] }}</div>
    <div>{{ $shop['address'] }}، <span class="ltr">{{ $shop['phone'] }}</span></div>
    <hr>
    <div>{{ __('siyanati.receipt.title') }}</div>
    <div class="num">{{ $ticket->number }}</div>
    <div class="ltr">{{ Clock::show($ticket->created_at) }}</div>
</div>
<hr>
<table>
    <tr><td class="k">{{ __('siyanati.receipt.customer') }}</td><td>{{ $ticket->customer->name }}</td></tr>
    <tr><td class="k">{{ __('siyanati.receipt.phone') }}</td><td class="ltr" style="text-align:right">{{ $ticket->customer->phone }}</td></tr>
    <tr><td class="k">{{ __('siyanati.receipt.device') }}</td><td>{{ $ticket->device->type->label() }}، {{ $ticket->device->title() }}@if ($ticket->device->color) ({{ $ticket->device->color }})@endif</td></tr>
    @if ($ticket->device->imei || $ticket->device->serial)
        <tr><td class="k">{{ __('siyanati.receipt.imei') }}</td><td class="ltr" style="text-align:right">{{ $ticket->device->imei ?? $ticket->device->serial }}</td></tr>
    @endif
    <tr><td class="k">{{ __('siyanati.receipt.problem') }}</td><td>{{ $ticket->problem }}</td></tr>
</table>
@if ($ticket->warranty_claim_of)<div class="c" style="font-weight:700;border:1px solid #000;margin-top:4px">{{ __('siyanati.track.under_warranty') }}</div>@endif
<hr>
<div style="font-weight:600">{{ __('siyanati.receipt.inspection') }}</div>
<div class="grid">
    @foreach ($ticket->intake_check ?? [] as $item => $result)
        <div>{{ __('enums.check_item.'.$item) }}: {{ $result === 'ok' ? '✓' : ($result === 'damaged' ? '✗' : '—') }} {{ CheckResult::tryFrom($result)?->label() }}</div>
    @endforeach
</div>
<div style="margin-top:4px"><b>{{ __('siyanati.receipt.accessories') }}:</b> {{ $ticket->accessories ? implode('، ', $ticket->accessories) : __('siyanati.receipt.none') }}</div>
<div><b>{{ __('admin.fields.lock_type') }}:</b> {{ $ticket->lock_type->label() }}</div>
<hr>
<table>
    @if ($ticket->estimate !== null)<tr><td class="k">{{ __('siyanati.receipt.estimate') }}</td><td>{{ Money::format($ticket->estimate, $ticket->currency) }}</td></tr>@endif
    @if ($ticket->deposit)<tr><td class="k">{{ __('siyanati.receipt.deposit') }}</td><td>{{ Money::format($ticket->deposit, $ticket->currency) }}</td></tr>@endif
    @if ($ticket->due_at)<tr><td class="k">{{ __('siyanati.receipt.due') }}</td><td class="ltr" style="text-align:right">{{ Clock::show($ticket->due_at) }}</td></tr>@endif
    @if ($ticket->receiver)<tr><td class="k">{{ __('siyanati.receipt.received_by') }}</td><td>{{ $ticket->receiver->name }}</td></tr>@endif
</table>
<hr>
<div class="c qr">
    {!! $qr !!}
    <div style="font-weight:600">{{ __('siyanati.receipt.scan') }}</div>
</div>
@if ($ticket->signature_path)
    <hr>
    <div>{{ __('siyanati.receipt.signature') }}:</div>
    <div class="c"><img class="sig" src="{{ route('signature.show', $ticket) }}" alt="{{ __('siyanati.receipt.signature') }}"></div>
@endif
<hr>
<div class="terms">
    <b>{{ __('siyanati.receipt.terms') }}</b>
    <ol style="margin:2px 16px 0 0;padding:0">@foreach ($terms as $term)<li>{{ $term }}</li>@endforeach</ol>
</div>
<div class="c" style="margin-top:6px">{{ $shop['hours'] }}</div>
</body>
</html>
