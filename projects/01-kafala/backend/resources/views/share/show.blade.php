@extends('share._layout')
@section('title', 'فيديو استلام الكفالة')
@section('content')
<div class="card">
    <p style="margin:0 0 8px">السلام عليكم <b>{{ $sponsorName }}</b> <span class="star">★</span></p>
    <p style="margin:0" class="muted">وصلت كفالة شهر <b>{{ $month }}</b> إلى الأسرة بحمد الله. هذا فيديو الاستلام.</p>
    <p style="margin:6px 0 0" class="muted" lang="en" dir="ltr">Your sponsorship for this month was delivered. Here is the delivery video.</p>
</div>

<div class="card">
    @if ($delivery->video && $delivery->video->path)
        <video controls playsinline preload="metadata" src="{{ route('share.video', $link->token) }}"></video>
    @else
        <p class="muted">الفيديو غير متاح حالياً.</p>
    @endif
</div>

<div class="card">
    <div class="row">
        @if ($orphan['photo_url'])
            <img class="avatar" src="{{ $orphan['photo_url'] }}" alt="">
        @else
            <div class="avatar" aria-hidden="true">★</div>
        @endif
        <div>
            <b style="font-size:18px">{{ $orphan['name'] }}</b><br>
            <span class="muted">{{ $orphan['age'] }} سنة @if($orphan['education_stage']) · {{ $orphan['education_stage'] }} @endif</span>
        </div>
    </div>
    <hr style="border:0;border-top:1px solid var(--b);margin:12px 0">
    <dl>
        <dt>الشهر</dt><dd>{{ $month }}</dd>
        <dt>المبلغ المسلّم</dt><dd>{{ \App\Enums\Currency::ILS->format($delivery->amount_ils_minor) }}</dd>
        <dt>تاريخ التسليم</dt><dd>{{ $delivery->delivered_at->setTimezone('Asia/Gaza')->format('Y-m-d') }}</dd>
    </dl>
</div>
<p class="muted" style="text-align:center">الرابط خاص بك، يرجى عدم مشاركته حفاظاً على خصوصية الطفل.</p>
@endsection
