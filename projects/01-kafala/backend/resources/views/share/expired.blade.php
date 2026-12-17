@extends('share._layout')
@section('title', 'انتهت صلاحية الرابط')
@section('content')
<div class="card">
    <b>انتهت صلاحية هذا الرابط.</b>
    <p class="muted">يمكنك مشاهدة جميع فيديوهات التسليم من تطبيق كفالة، أو التواصل مع الجمعية على {{ $orgPhone }} لطلب رابط جديد.</p>
    <p class="muted" lang="en" dir="ltr">This link has expired. Open the Kafala app or contact us for a new link.</p>
</div>
@endsection
