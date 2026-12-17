@php
    $u = $case->unit;
    $a = $u?->latestAssessment;
    $m = fn ($v) => \App\Support\Money::format((int) $v);
@endphp
<html dir="rtl" lang="ar">
<head>
<meta charset="utf-8">
<style>
    body { font-family: tajawal; font-size: 10.5pt; color: #1C1917; }
    h1 { color: #9A3412; font-size: 18pt; margin: 0; }
    h2 { color: #9A3412; font-size: 12pt; border-bottom: 1.5px solid #FBBF24; padding-bottom: 2px; margin: 14px 0 6px; }
    table { width: 100%; border-collapse: collapse; }
    td, th { padding: 4px 6px; vertical-align: top; }
    .kv td { border-bottom: 0.5px solid #E7E5E4; }
    .kv td.k { color: #57534E; width: 28%; }
    .grid th { background: #F5F0EB; text-align: right; font-weight: bold; }
    .grid td, .grid th { border: 0.5px solid #D6D3D1; }
    .muted { color: #57534E; font-size: 9pt; }
    .badge { background: #9A3412; color: #fff; padding: 1px 6px; }
</style>
</head>
<body>
<table>
    <tr>
        <td style="width:70%"><h1>إعمار — ملف وحدة سكنية</h1>
            <div class="muted">{{ $u?->building?->area?->label() }} · طُبع {{ now('Asia/Gaza')->format('Y-m-d H:i') }}</div></td>
        <td style="text-align:left"><b style="font-size:14pt">{{ $case->file_number }}</b><br><span class="badge">{{ $case->stage->label() }}</span></td>
    </tr>
</table>

<h2>الوحدة والأسرة</h2>
<table class="kv">
    <tr><td class="k">المبنى</td><td>{{ $u?->building?->code }} — {{ $u?->building?->landmark }}</td><td class="k">الموقع</td><td dir="ltr">{{ number_format($u?->building?->lat ?? 0, 6) }}, {{ number_format($u?->building?->lng ?? 0, 6) }}</td></tr>
    <tr><td class="k">الطابق / الوحدة</td><td>{{ $u?->floor }} / {{ $u?->unit_number }}</td><td class="k">المساحة</td><td>{{ $u?->area_m2 }} م² · {{ $u?->rooms }} غرف</td></tr>
    <tr><td class="k">المالك</td><td>{{ $u?->owner_name }}</td><td class="k">عدد الأفراد</td><td>{{ $u?->household_size }}</td></tr>
    @if ($showPersonal)
        <tr><td class="k">رقم الهوية</td><td dir="ltr">{{ \App\Support\OwnerId::mask($u?->owner_national_id) }}</td><td class="k">الجوال</td><td dir="ltr">{{ $u?->owner_phone ?? '—' }}</td></tr>
    @endif
    <tr><td class="k">فئات هشة</td><td colspan="3">{{ collect($u?->vulnerabilities ?? [])->map(fn ($v) => \App\Enums\Vulnerability::tryFrom($v)?->label())->filter()->join('، ') ?: '—' }}</td></tr>
</table>

@if ($a)
<h2>الحصر الميداني</h2>
<table class="kv">
    <tr><td class="k">درجة الضرر</td><td><b>{{ $a->damage_level->label() }}</b></td><td class="k">حالة الاستمارة</td><td>{{ $a->status->label() }} (إصدار {{ $a->version }})</td></tr>
    <tr><td class="k">صالحة للسكن</td><td>{{ $a->habitable ? 'نعم' : 'لا' }}</td><td class="k">مأهولة حالياً</td><td>{{ $a->occupied ? 'نعم' : 'لا' }}</td></tr>
    <tr><td class="k">المهندس</td><td>{{ $a->engineer?->name }}</td><td class="k">تاريخ الحصر</td><td>{{ $a->captured_at?->setTimezone('Asia/Gaza')->format('Y-m-d') }} · {{ $a->photos->whereNotNull('completed_at')->count() }} صور</td></tr>
    <tr><td class="k">ملاحظات</td><td colspan="3">{{ $a->notes ?? '—' }}</td></tr>
</table>

<h2>جدول الكميات والتكلفة التقديرية</h2>
<table class="grid">
    <tr><th>الرمز</th><th>البند</th><th>الكمية</th><th>سعر الوحدة</th><th>المجموع</th></tr>
    @foreach ($a->items as $i)
        <tr><td>{{ $i->boqItem->code }}</td><td>{{ $i->boqItem->description_ar }}</td><td>{{ rtrim(rtrim(number_format($i->quantity, 2), '0'), '.') }} {{ $i->boqItem->unit->label() }}</td>
            <td dir="ltr">{{ $m($i->unit_price) }}</td><td dir="ltr">{{ $m($i->total) }}</td></tr>
    @endforeach
    <tr><td colspan="4"><b>الإجمالي التقديري</b></td><td dir="ltr"><b>{{ $m($a->estimated_cost) }}</b></td></tr>
</table>
@endif

<h2>التمويل</h2>
<table class="kv">
    <tr><td class="k">الجهة الشريكة</td><td>{{ $case->partner?->name ?? '—' }}</td><td class="k">المموَّل</td><td dir="ltr">{{ $m($case->funded_amount) }} / {{ $m($case->estimated_cost) }}</td></tr>
</table>

<h2>السجل الزمني</h2>
<table class="grid">
    <tr><th>التاريخ</th><th>المرحلة</th><th>بواسطة</th><th>ملاحظة</th></tr>
    @foreach ($case->events as $e)
        <tr><td>{{ $e->at->setTimezone('Asia/Gaza')->format('Y-m-d') }}</td><td>{{ $e->to_stage->label() }}</td><td>{{ $e->user?->name ?? '—' }}</td><td>{{ $e->note ?? '' }}</td></tr>
    @endforeach
</table>
<p class="muted">جميع البيانات في هذا الملف سرية وتخص صاحب الوحدة والجهات المخولة فقط.</p>
</body>
</html>
