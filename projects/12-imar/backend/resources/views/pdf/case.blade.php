@php
    $u = $case->unit;
    $a = $u?->latestAssessment;
    $ltr = fn ($v) => "\u{202A}{$v}\u{202C}";
    $m = fn ($v) => $ltr(\App\Support\Money::format((int) $v));
    $day = fn ($d) => $d ? $ltr($d->copy()->setTimezone('Asia/Gaza')->format('Y-m-d')) : '-';
    $reached = $case->events->sortBy('at')->keyBy(fn ($e) => $e->to_stage->value);
    $stuff = ['waiting' => '#A8A29E', 'building' => '#6B635F', 'done' => '#9A3412'];
@endphp
<html dir="rtl" lang="ar">
<head>
<meta charset="utf-8">
<style>
    body { font-family: tajawal; font-size: 10.5pt; color: #231A17; }
    table { width: 100%; border-collapse: collapse; }
    td, th { padding: 5px 0; vertical-align: top; text-align: right; }
    h1 { font-size: 19pt; margin: 0; }
    h2 { font-size: 12pt; margin: 18px 0 4px; }
    .mute { color: #6B635F; }
    .small { font-size: 9pt; }
    .kv td { border-top: 0.5px solid #DAD8D6; }
    .kv td.k { color: #6B635F; width: 17%; }
    .kv td.v { width: 33%; }
    .grid th { color: #6B635F; font-weight: normal; font-size: 9pt; border-bottom: 1px solid #231A17; }
    .grid td { border-bottom: 0.5px solid #DAD8D6; padding-left: 10px; }
    .sum td { border-bottom: 0; font-weight: bold; font-size: 12pt; }
    .road td { font-size: 9pt; padding: 0 0 0 4px; width: 14.28%; }
</style>
</head>
<body>
<table>
    <tr>
        <td style="width: 64%"><h1>{{ $u?->owner_name }}</h1><span class="mute">{{ $u?->building?->area?->label() }}</span></td>
        <td style="text-align: left"><b style="font-size: 14pt">{{ $ltr($case->file_number) }}</b><br><span class="mute small">إعمار، ملف وحدة سكنية<br>طُبع في {{ $day(now()) }}</span></td>
    </tr>
</table>

<table class="road" style="margin-top: 12px">
    <tr>
        @foreach (\App\Enums\CaseStage::cases() as $s)
            <td><table><tr><td style="height: 7px; padding: 0; font-size: 2pt; background: {{ $s->position() <= $case->stage->position() ? $stuff[$s->stuff()] : '#E9E8E6' }}">&nbsp;</td></tr></table></td>
        @endforeach
    </tr>
    <tr>
        @foreach (\App\Enums\CaseStage::cases() as $s)
            <td style="padding-top: 4px">@if ($s === $case->stage)<b>{{ $s->label() }}</b>@else<span class="mute">{{ $s->label() }}</span>@endif
                @if ($s->position() <= $case->stage->position() && $reached->has($s->value))<br><span class="mute">{{ $day($reached[$s->value]->at) }}</span>@endif</td>
        @endforeach
    </tr>
</table>

<h2>الوحدة والأسرة</h2>
<table class="kv">
    <tr><td class="k">المبنى</td><td class="v">{{ $ltr($u?->building?->code) }}@if ($u?->building?->landmark)، {{ $u->building->landmark }}@endif</td><td class="k">الموقع</td><td class="v">{{ $ltr(number_format($u?->building?->lat ?? 0, 6).', '.number_format($u?->building?->lng ?? 0, 6)) }}</td></tr>
    <tr><td class="k">الطابق والوحدة</td><td class="v">طابق {{ $u?->floor }}، وحدة {{ $u?->unit_number }}</td><td class="k">المساحة</td><td class="v">{{ $u?->area_m2 }} م²@if ($u?->rooms)، عدد الغرف {{ $u->rooms }}@endif</td></tr>
    <tr><td class="k">عدد الأفراد</td><td class="v">{{ $u?->household_size }}</td><td class="k">فئات هشة</td><td class="v">{{ collect($u?->vulnerabilities ?? [])->map(fn ($v) => \App\Enums\Vulnerability::tryFrom($v)?->label())->filter()->join('، ') ?: '-' }}</td></tr>
    @if ($showPersonal)
        <tr><td class="k">رقم الهوية</td><td class="v">{{ $ltr(\App\Support\OwnerId::mask($u?->owner_national_id)) }}</td><td class="k">الجوال</td><td class="v">{{ $u?->owner_phone ? $ltr($u->owner_phone) : '-' }}</td></tr>
    @endif
</table>

@if ($a)
<h2>الحصر الميداني</h2>
<table class="kv">
    <tr><td class="k">درجة الضرر</td><td class="v"><b>{{ $a->damage_level->label() }}</b></td><td class="k">حالة الاستمارة</td><td class="v">{{ $a->status->label() }}، إصدار {{ $a->version }}</td></tr>
    <tr><td class="k">صالحة للسكن</td><td class="v">{{ $a->habitable ? 'نعم' : 'لا' }}</td><td class="k">مأهولة حالياً</td><td class="v">{{ $a->occupied ? 'نعم' : 'لا' }}@if ($a->isUnsafeOccupied()) <b>(أسرة في بيت غير آمن)</b>@endif</td></tr>
    <tr><td class="k">المهندس</td><td class="v">{{ $a->engineer?->name }}</td><td class="k">تاريخ الحصر</td><td class="v">{{ $day($a->captured_at) }}، عدد الصور {{ $a->photos->whereNotNull('completed_at')->count() }}</td></tr>
    @if ($a->notes)<tr><td class="k">ملاحظات</td><td colspan="3">{{ $a->notes }}</td></tr>@endif
</table>

<h2>الكميات والتكلفة التقديرية</h2>
<table class="grid">
    <tr><th style="width: 12%">الرمز</th><th>البند</th><th style="width: 16%">الكمية</th><th style="width: 17%">سعر الوحدة</th><th style="width: 17%">المجموع</th></tr>
    @foreach ($a->items as $i)
        <tr><td>{{ $ltr($i->boqItem->code) }}</td><td>{{ $i->boqItem->description_ar }}</td><td>{{ rtrim(rtrim(number_format($i->quantity, 2), '0'), '.') }} {{ $i->boqItem->unit->label() }}</td><td>{{ $m($i->unit_price) }}</td><td>{{ $m($i->total) }}</td></tr>
    @endforeach
    <tr class="sum"><td colspan="4">الإجمالي التقديري</td><td>{{ $m($a->estimated_cost) }}</td></tr>
</table>
@endif

<h2>التمويل</h2>
<table class="kv">
    <tr><td class="k">الجهة الشريكة</td><td class="v">{{ $case->partner?->name ?? '-' }}</td><td class="k">المموَّل</td><td class="v">{{ $m($case->funded_amount) }} من {{ $m($case->estimated_cost) }}</td></tr>
</table>

<h2>السجل الزمني</h2>
<table class="grid">
    <tr><th style="width: 16%">التاريخ</th><th style="width: 18%">المرحلة</th><th style="width: 30%">بواسطة</th><th>ملاحظة</th></tr>
    @foreach ($case->events as $e)
        <tr><td>{{ $day($e->at) }}</td><td>{{ $e->to_stage->label() }}</td><td>{{ $e->user?->name ?? '-' }}</td><td>{{ $e->note ?? '' }}</td></tr>
    @endforeach
</table>
<p class="mute small">جميع البيانات في هذا الملف سرية وتخص صاحب الوحدة والجهات المخولة فقط.</p>
</body>
</html>
