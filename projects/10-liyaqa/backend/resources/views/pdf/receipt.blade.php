@include('pdf._style')
<div class="head">
    <table style="border:0"><tr>
        <td style="border:0"><div class="brand">{{ $gym }}</div><div class="muted">{{ $address }} · <span class="ltr">{{ $phone }}</span></div></td>
        <td style="border:0; text-align:left; width:40%"><div style="font-size:14pt; font-weight:bold">إيصال قبض</div>
            <div class="muted">رقم <span class="ltr">{{ $p->receipt_no }}</span></div></td>
    </tr></table>
</div>
<table>
    <tr><td class="k">التاريخ</td><td><span class="ltr">{{ \App\Support\Clock::local($p->paid_at)->format('Y-m-d H:i') }}</span></td></tr>
    <tr><td class="k">استلمنا من</td><td>{{ $s->member?->name }} — رقم العضوية <span class="ltr">{{ $s->member?->membership_no }}</span></td></tr>
    <tr><td class="k">مبلغ وقدره</td><td class="total">{{ $p->currency->format($p->amount_minor) }}</td></tr>
    @if ($p->currency->value !== 'ILS')
        <tr><td class="k">ما يعادل بالشيكل</td><td>{{ \App\Enums\Currency::ILS->format($p->amount_ils_minor) }} (سعر الصرف {{ rtrim(rtrim($p->rate_to_ils, '0'), '.') }})</td></tr>
    @endif
    <tr><td class="k">طريقة الدفع</td><td>{{ $p->method->label('ar') }}</td></tr>
    <tr><td class="k">وذلك عن</td><td>اشتراك «{{ $s->plan?->name }}» من <span class="ltr">{{ $s->start_date }}</span> إلى <span class="ltr">{{ $s->end_date }}</span></td></tr>
    <tr><td class="k">قيمة الاشتراك</td><td>{{ $s->currency->format($s->dueMinor()) }} @if ($s->discount_minor) (بعد خصم {{ $s->currency->format($s->discount_minor) }}) @endif</td></tr>
    <tr><td class="k">المتبقي على الاشتراك</td><td>{{ $s->currency->format(max(0, $s->balanceMinor())) }}</td></tr>
    @if ($p->notes)<tr><td class="k">ملاحظات</td><td>{{ $p->notes }}</td></tr>@endif
</table>
<div class="stamp">المستلم: {{ $p->receiver?->name ?? '—' }} · هذا الإيصال صادر من نظام لياقة ولا يحتاج توقيعاً.</div>
