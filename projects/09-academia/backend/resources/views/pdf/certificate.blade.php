@php($ink = '#15133A') @php($gold = '#B7791F') @php($indigo = '#3730A3')
<html dir="rtl" lang="ar">
<head>
<style>
    @page { margin: 0; background-color: #FFFDF7; }
    body { font-family: amiri; color: {{ $ink }}; }
    .frame { position: fixed; left: 9mm; top: 9mm; width: 279mm; height: 192mm; border: 1.6mm solid {{ $indigo }}; }
    .inner { position: fixed; left: 12.5mm; top: 12.5mm; width: 272mm; height: 185mm; border: 0.4mm solid {{ $gold }}; }
    .content { position: fixed; left: 22mm; top: 20mm; width: 253mm; text-align: center; }
    .academy { font-family: plex; font-size: 14pt; font-weight: bold; color: {{ $indigo }}; }
    .title { font-size: 40pt; font-weight: bold; color: {{ $gold }}; margin-top: 4mm; }
    .intro { font-size: 17pt; margin-top: 4mm; }
    .name { font-size: 34pt; font-weight: bold; color: {{ $ink }}; margin-top: 2mm; }
    .rule { width: 110mm; margin: 1mm auto 0 auto; border-top: 0.4mm solid {{ $gold }}; }
    .course { font-size: 24pt; font-weight: bold; color: {{ $indigo }}; margin-top: 2mm; }
    .meta { font-size: 15pt; margin-top: 3mm; }
    .footer { position: fixed; left: 22mm; top: 158mm; width: 253mm; }
    .footer td { font-family: plex; font-size: 10.5pt; vertical-align: bottom; }
    .label { color: #55537A; font-size: 9pt; }
    .stamp { position: fixed; top: 80mm; left: 70mm; width: 157mm; text-align: center; font-family: plex; font-size: 64pt; font-weight: bold; color: #B91C1C; border: 2mm solid #B91C1C; rotate: -15; }
</style>
</head>
<body>
<div class="frame"></div>
<div class="inner"></div>
<div class="content">
    <img src="{{ $logo }}" style="height: 18mm;" />
    <div class="academy">{{ $academy }}</div>
    <div class="title">{{ __('academia.certificate.title', [], 'ar') }}</div>
    <div class="intro">{{ __('academia.certificate.intro', ['academy' => $academy], 'ar') }}</div>
    <div class="name">{{ $student->name }}</div>
    <div class="rule"></div>
    <div class="intro">{{ __('academia.certificate.completed', [], 'ar') }}</div>
    {{-- <bdi> keeps the closing » right when the title ends with a Latin word ("… Laravel»"); mPDF mirrored it otherwise. --}}
    <div class="course">«<bdi>{{ $course->title }}</bdi>»</div>
    <div class="meta">
        {{ __('academia.certificate.hours', ['hours' => $course->duration_hours], 'ar') }}
        — {{ __('academia.certificate.period', ['from' => $group->start_date->format('Y/m/d'), 'to' => $group->end_date->format('Y/m/d')], 'ar') }}
    </div>
</div>
<div class="footer">
    <table width="100%" cellspacing="0" cellpadding="0">
        <tr>
            <td width="35%" style="text-align: right;">
                <div class="label">{{ __('academia.certificate.trainer', [], 'ar') }}</div>
                <div dir="rtl" style="font-size: 13pt; font-weight: bold;">{{ $group->trainer->name }}</div>
            </td>
            <td width="30%" style="text-align: center;">
                <div class="label">{{ __('academia.certificate.serial', [], 'ar') }}</div>
                <div style="font-size: 13pt; font-weight: bold; direction: ltr;">{{ $c->serial }}</div>
                <div class="label" style="margin-top: 1mm;">{{ __('academia.certificate.issued_at', [], 'ar') }}: {{ $issued }}</div>
            </td>
            <td width="35%" style="text-align: left;">
                <img src="{{ $qr }}" style="width: 28mm; height: 28mm;" />
                <div class="label">{{ __('academia.certificate.scan', [], 'ar') }}</div>
            </td>
        </tr>
    </table>
</div>
@if ($c->isRevoked())
    <div class="stamp">{{ __('academia.certificate.revoked_stamp', [], 'ar') }}</div>
@endif
</body>
</html>
