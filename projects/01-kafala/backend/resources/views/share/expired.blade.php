@extends('share._layout')
@section('title', 'انتهت صلاحية الرابط')
@section('content')
<h1>انتهت صلاحية هذا الرابط</h1>
<p>كل فيديوهات التسليم موجودة في تطبيق كفالة. ولرابط جديد، تواصل مع الجمعية على <bdi dir="ltr">{{ $orgPhone }}</bdi>.</p>
<p class="en" lang="en" dir="ltr">This link has expired. Open the Kafala app or contact us for a new link.</p>
@endsection
