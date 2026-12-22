@extends('share._layout')
@section('title', 'فيديو استلام الكفالة')
@section('content')
<h1>{{ $sponsorName }}، وصلت كفالتك</h1>
<p>استلمت الأسرة كفالة {{ $month }}، وهذا فيديو الاستلام.</p>

<div class="envelope">
    <div class="flap" aria-hidden="true"></div>
    <div class="letter">
        @if ($delivery->video && $delivery->video->path)
            <video controls playsinline preload="metadata" src="{{ route('share.video', $link->token) }}"></video>
        @else
            <p class="novideo">الفيديو غير متاح حالياً.</p>
        @endif

        <div class="child">
            @if ($orphan['photo_url'])
                <img src="{{ $orphan['photo_url'] }}" alt="">
            @endif
            <div>
                <h2>{{ $orphan['name'] }}</h2>
                <p>العمر {{ $orphan['age'] }} سنة{{ $orphan['education_stage'] ? '، '.$orphan['education_stage'] : '' }}</p>
            </div>
        </div>
        <dl>
            <div><dt>الشهر</dt><dd>{{ $month }}</dd></div>
            <div><dt>المبلغ المسلّم</dt><dd><bdi>{{ \App\Enums\Currency::ILS->format($delivery->amount_ils_minor) }}</bdi></dd></div>
            <div><dt>تاريخ التسليم</dt><dd>{{ $delivery->delivered_at->setTimezone('Asia/Gaza')->format('Y-m-d') }}</dd></div>
        </dl>
    </div>
</div>
<p class="private">هذا الرابط لك وحدك. نرجو ألا تشاركه، حفاظاً على خصوصية الطفل.</p>
<p class="en" lang="en" dir="ltr">Your sponsorship for this month was delivered. Here is the delivery video.</p>
@endsection
