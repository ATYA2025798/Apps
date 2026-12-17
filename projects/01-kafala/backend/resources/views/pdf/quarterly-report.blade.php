<html dir="rtl" lang="ar"><head><meta charset="utf-8">@include('pdf._style')</head>
<body>
<div class="head">
    <table><tr>
        <td style="border:0"><span class="brand">كفالة</span><br><span class="muted">{{ $org }}</span></td>
        <td style="border:0;text-align:left"><b>التقرير الفصلي لليتيم</b><br><span class="muted"><bdo dir="ltr">{{ $period }}</bdo></span></td>
    </tr></table>
</div>

<table>
    <tr><td class="k">اليتيم</td><td>{{ $orphanName }} ({{ $orphan->code }})</td></tr>
    <tr><td class="k">العمر</td><td>{{ $orphan->age() }} سنة</td></tr>
    <tr><td class="k">المرحلة الدراسية</td><td>{{ $orphan->education_stage ?? '-' }}</td></tr>
    <tr><td class="k">الحالة الصحية العامة</td><td>{{ $orphan->health_summary ?? '-' }}</td></tr>
    <tr><td class="k">الكفلاء</td><td>{{ $sponsors }}</td></tr>
</table>

<h2>الدفعات</h2>
<table>
    <tr><th>الشهر</th><th>رقم الإيصال</th><th>المبلغ</th><th>بالشيكل</th></tr>
    @forelse ($payments as $p)
        <tr><td>{{ \App\Support\Period::arabicMonth($p->period_month) }}</td><td><bdo dir="ltr">{{ $p->receipt_number }}</bdo></td><td>{{ $p->formattedAmount() }}</td><td>{{ $p->formattedIls() }}</td></tr>
    @empty
        <tr><td colspan="4" class="muted">لا توجد دفعات في هذه الفترة.</td></tr>
    @endforelse
</table>

<h2>التسليمات للأسرة</h2>
<table>
    <tr><th>الشهر</th><th>تاريخ التسليم</th><th>المبلغ المسلّم</th><th>الحالة</th></tr>
    @forelse ($deliveries as $d)
        <tr><td>{{ \App\Support\Period::arabicMonth($d->period_month) }}</td><td>{{ $d->delivered_at->setTimezone('Asia/Gaza')->format('Y-m-d') }}</td><td>{{ \App\Enums\Currency::ILS->format($d->amount_ils_minor) }}</td><td>{{ $d->status->label('ar') }}</td></tr>
    @empty
        <tr><td colspan="4" class="muted">لا توجد تسليمات في هذه الفترة.</td></tr>
    @endforelse
</table>

<h2>آخر الأخبار</h2>
<table>
    @forelse ($updates as $u)
        <tr><td style="width:20%">{{ $u->created_at->format('Y-m-d') }}<br><span class="muted">{{ $u->type->label('ar') }}</span></td><td>{{ $u->body }}</td></tr>
    @empty
        <tr><td class="muted">لا توجد تحديثات في هذه الفترة.</td></tr>
    @endforelse
</table>

<p class="muted" style="margin-top:20px">تقرير مولّد تلقائياً بتاريخ {{ now('Asia/Gaza')->format('Y-m-d') }}.</p>
</body></html>
