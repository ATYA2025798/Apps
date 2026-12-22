<html dir="rtl" lang="ar"><head><meta charset="utf-8">@include('pdf._style')</head>
<body>
<div class="head">
    <table><tr>
        <td style="border:0"><span class="brand">كفالة</span><br><span class="muted">{{ $org }}، <bdo dir="ltr">{{ $orgPhone }}</bdo></span></td>
        <td style="border:0;text-align:left"><b>إيصال استلام كفالة</b><br><span class="muted"><bdo dir="ltr">{{ $payment->receipt_number }}</bdo></span></td>
    </tr></table>
</div>

<table>
    <tr><td class="k">الكافل</td><td>{{ $payment->sponsorship->sponsor->name }}</td></tr>
    <tr><td class="k">المكفول</td><td>{{ $orphanName }} ({{ $payment->sponsorship->orphan->code }})</td></tr>
    <tr><td class="k">عن شهر</td><td>{{ $month }}</td></tr>
    <tr><td class="k">تاريخ الدفع</td><td>{{ $payment->paid_at->format('Y-m-d') }}</td></tr>
    <tr><td class="k">طريقة الدفع</td><td>{{ $payment->method->label('ar') }} @if($payment->reference)(<bdo dir="ltr">{{ $payment->reference }}</bdo>)@endif</td></tr>
    <tr><td class="k">المبلغ</td><td class="total">{{ $payment->formattedAmount() }}</td></tr>
    <tr><td class="k">سعر الصرف المعتمد</td><td><bdo dir="ltr">1 {{ $payment->currency->value }} = {{ rtrim(rtrim((string) $payment->exchange_rate, '0'), '.') }} ILS</bdo></td></tr>
    <tr><td class="k">المعادل بالشيكل</td><td>{{ $payment->formattedIls() }}</td></tr>
</table>

<div class="stamp">
    جزاكم الله خيراً على كفالتكم. سيُسلَّم المبلغ لأسرة المكفول عبر الوسيط الميداني، وستصلكم رسالة فيها رابط فيديو الاستلام فور اعتماده.
    <br>Thank you for your sponsorship. The amount will be handed to the family by our field agent; you will receive a link to the delivery video once it is approved.
</div>
<p class="muted">صدر إلكترونياً بتاريخ <bdo dir="ltr">{{ now('Asia/Gaza')->format('Y-m-d H:i') }}</bdo>، ولا يحتاج توقيعاً.</p>
</body></html>
