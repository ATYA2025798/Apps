@php($ink = '#1C1A3D') @php($indigo = '#3730A3') @php($mute = '#64637F')
<html dir="rtl" lang="ar">
<head>
<style>
    @page { margin: 0; background-color: #FFFFFF; }
    body { font-family: amiri; color: {{ $ink }}; }
    .edge { position: fixed; right: 0; top: 0; width: 28mm; height: 210mm; }
    .academy { position: fixed; right: 44mm; top: 16mm; width: 150mm; font-family: plex; font-size: 14pt; font-weight: bold; color: {{ $indigo }}; }
    .mark { position: fixed; left: 20mm; top: 14mm; width: 40mm; text-align: left; }
    .content { position: fixed; right: 44mm; top: 34mm; width: 230mm; text-align: right; }
    .title { font-size: 44pt; font-weight: bold; color: {{ $indigo }}; line-height: 1.2; }
    .intro { font-size: 17pt; color: #3C3B58; margin-top: 4mm; }
    .name { font-size: 38pt; font-weight: bold; line-height: 1.3; margin-top: 1mm; }
    .course { font-size: 25pt; font-weight: bold; margin-top: 1mm; line-height: 1.3; }
    .meta { font-size: 15pt; color: #3C3B58; margin-top: 3mm; }
    .footer { position: fixed; right: 44mm; top: 158mm; width: 233mm; border-top: 0.3mm solid #B9B8CD; }
    .footer td, .footer td div { font-family: plex; font-size: 12.5pt; font-weight: bold; vertical-align: top; padding-top: 5mm; text-align: right; }
    .qr { position: fixed; left: 20mm; top: 163mm; width: 29mm; }
    .footer td div.label, .label { font-family: plex; color: {{ $mute }}; font-size: 9.5pt; font-weight: normal; }
    .stamp { position: fixed; top: 84mm; left: 60mm; width: 157mm; text-align: center; font-family: plex; font-size: 64pt; font-weight: bold; color: #B3261E; border: 2mm solid #B3261E; rotate: -15; }
</style>
</head>
<body>
<div class="edge"><img src="{{ $tiles }}" style="width: 28mm; height: 210mm;" /></div>
<div class="academy">{{ $academy }}</div>
<div class="mark"><img src="{{ $logo }}" style="height: 18mm;" /></div>
<div class="content">
    <div class="title">{{ __('academia.certificate.title', [], 'ar') }}</div>
    <div class="intro">{{ __('academia.certificate.intro', ['academy' => $academy], 'ar') }}</div>
    <div class="name">{{ $student->name }}</div>
    <div class="intro">{{ __('academia.certificate.completed', [], 'ar') }}</div>
    {{-- <bdi> keeps the closing » right when the title ends with a Latin word ("… Laravel»"); mPDF mirrored it otherwise. --}}
    <div class="course">«<bdi>{{ $course->title }}</bdi>»</div>
    <div class="meta">
        {{ __('academia.certificate.hours', ['hours' => $course->duration_hours], 'ar') }}، {{ __('academia.certificate.period', ['from' => $group->start_date->format('Y/m/d'), 'to' => $group->end_date->format('Y/m/d')], 'ar') }}
    </div>
</div>
<div class="footer">
    <table width="100%" cellspacing="0" cellpadding="0">
        <tr>
            <td width="34%"><div class="label">{{ __('academia.certificate.trainer', [], 'ar') }}</div><div dir="rtl">{{ $group->trainer->name }}</div></td>
            <td width="22%"><div class="label">{{ __('academia.certificate.issued_at', [], 'ar') }}</div><div>{{ $issued }}</div></td>
            <td width="26%"><div class="label">{{ __('academia.certificate.serial', [], 'ar') }}</div><div style="direction: ltr; text-align: right;">{{ $c->serial }}</div></td>
            <td width="18%"></td>
        </tr>
    </table>
</div>
<div class="qr"><img src="{{ $qr }}" style="width: 29mm; height: 29mm;" /><div class="label" style="text-align: center;">{{ __('academia.certificate.scan', [], 'ar') }}</div></div>
@if ($c->isRevoked())
    <div class="stamp">{{ __('academia.certificate.revoked_stamp', [], 'ar') }}</div>
@endif
</body>
</html>
