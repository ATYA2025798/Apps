<html><head><meta charset="utf-8">@include('pdf._style')</head>
<body>
<div class="head">
    <div class="brand">حلقات</div>
    <div>{{ __('admin.reports.circle_report') }}: <b>{{ $circle->name }}</b>، {{ $circle->center?->name }}</div>
    <div class="muted">{{ __('admin.fields.teacher') }}: {{ $circle->teacher?->name ?? '-' }}، {{ __('admin.fields.period_from') }} <span class="ltr">{{ $from }}</span> {{ __('admin.fields.period_to') }} <span class="ltr">{{ $to }}</span></div>
</div>
<h2>{{ __('admin.reports.summary') }}</h2>
<table>
    <tr><th>{{ __('admin.fields.students') }}</th><th>{{ __('admin.fields.new_pages') }}</th><th>{{ __('admin.fields.recitations') }}</th><th>{{ __('admin.fields.avg_grade') }}</th><th>{{ __('admin.reports.present_days') }}</th><th>{{ __('admin.reports.absent_days') }}</th></tr>
    <tr class="num"><td class="num">{{ $totals['students'] }}</td><td class="num">{{ $totals['new_pages'] }}</td><td class="num">{{ $totals['recitations'] }}</td><td class="num">{{ $totals['avg_grade'] ?? '-' }}</td><td class="num">{{ $totals['present'] }}</td><td class="num">{{ $totals['absent'] }}</td></tr>
</table>
<h2>{{ __('admin.reports.per_student') }}</h2>
<table>
    <tr><th>{{ __('admin.fields.student') }}</th><th>{{ __('admin.reports.present_days') }}</th><th>{{ __('admin.reports.absent_days') }}</th><th>{{ __('admin.fields.new_pages') }}</th><th>{{ __('admin.fields.avg_grade') }}</th><th>{{ __('admin.fields.memorized_pages') }}</th><th>{{ __('admin.fields.weak_pages') }}</th></tr>
    @foreach ($rows as $r)
        <tr><td>{{ $r['name'] }}</td><td class="num">{{ $r['present'] }}</td><td class="num">{{ $r['absent'] }}</td><td class="num">{{ $r['new_pages'] }}</td><td class="num">{{ $r['avg_grade'] ?? '-' }}</td><td class="num">{{ $r['memorized'] }}</td><td class="num">{{ $r['weak'] }}</td></tr>
    @endforeach
</table>
<p class="muted">بيانات المصحف: Tanzil Quran Metadata (CC BY 3.0)&lrm;</p>
</body></html>
