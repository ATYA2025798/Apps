@use('App\Filament\Support\Fmt')
@include('pdf._style')
<style>
    .band td { background: #1B2A21; color: #FFFFFF; padding: 7mm 8mm; vertical-align: middle; line-height: 1.7; }
    .band .soft { color: #C5D0C9; font-size: 9pt; }
    .sum td { padding: 8mm 0 7mm; border-bottom: .5mm solid #1B2A21; vertical-align: bottom; }
    .sum .amount { font-size: 26pt; font-weight: bold; line-height: 1.1; }
    .lines td { padding: 3.2mm 0; border-bottom: .2mm solid #D5DCD7; }
    .lines .k { width: 36%; color: #5B6A61; }
    .lines .last { font-weight: bold; }
</style>
<table class="band"><tr>
    <td><span style="font-size:17pt; font-weight:bold">{{ $gym }}</span><br><span class="soft">{{ $address }}، &#8234;{{ $phone }}&#8236;</span></td>
    <td style="width:38%; text-align:left"><span style="font-size:14pt; font-weight:bold">إيصال قبض</span><br><span class="soft">رقم &#8234;{{ $p->receipt_no }}&#8236;</span></td>
</tr></table>
<table class="sum"><tr>
    <td><span class="mute">استلمنا من</span><br><span style="font-size:15pt; font-weight:bold">{{ $s->member?->name }}</span><br><span class="mute">رقم العضوية {{ $s->member?->membership_no }}</span></td>
    <td class="amount" style="text-align:left; width:50%">{{ Fmt::plain($p->currency, $p->amount_minor) }}</td>
</tr></table>
<table class="lines">
    <tr><td class="k">وذلك عن</td><td>اشتراك «{{ $s->plan?->name }}»</td></tr>
    <tr><td class="k">مدة الاشتراك</td><td>من &#8234;{{ $s->start_date }}&#8236; إلى &#8234;{{ $s->end_date }}&#8236;</td></tr>
    <tr><td class="k">تاريخ الدفع</td><td>&#8234;{{ \App\Support\Clock::local($p->paid_at)->format('Y-m-d H:i') }}&#8236;</td></tr>
    <tr><td class="k">طريقة الدفع</td><td>{{ $p->method->label('ar') }}</td></tr>
    @if ($p->currency->value !== 'ILS')
        <tr><td class="k">ما يعادل بالشيكل</td><td>{{ Fmt::plain(\App\Enums\Currency::ILS, $p->amount_ils_minor) }} (سعر الصرف {{ rtrim(rtrim($p->rate_to_ils, '0'), '.') }})</td></tr>
    @endif
    <tr><td class="k">قيمة الاشتراك</td><td>{{ Fmt::plain($s->currency, $s->dueMinor()) }} @if ($s->discount_minor) (بعد خصم {{ Fmt::plain($s->currency, $s->discount_minor) }}) @endif</td></tr>
    <tr><td class="k last">المتبقي على الاشتراك</td><td class="last">{{ Fmt::plain($s->currency, max(0, $s->balanceMinor())) }}</td></tr>
    @if ($p->receiver)<tr><td class="k">المستلم</td><td>{{ $p->receiver->name }}</td></tr>@endif
    @if ($p->notes)<tr><td class="k">ملاحظات</td><td>{{ $p->notes }}</td></tr>@endif
</table>
<p class="mute" style="font-size:9pt; margin-top:8mm">هذا الإيصال صادر من نظام لياقة ولا يحتاج إلى توقيع.</p>