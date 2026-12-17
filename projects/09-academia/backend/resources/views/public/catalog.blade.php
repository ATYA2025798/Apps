@extends('public.layout')
@section('title', __('public.catalog.title'))
@section('content')
    <h2 style="margin-top:0">{{ __('public.catalog.title') }}</h2>
    <p class="muted">{{ __('public.catalog.lead') }}</p>
    <div style="margin-bottom:12px">
        <a class="chip {{ $active === '' ? 'on' : '' }}" href="{{ route('catalog.index') }}">{{ __('public.catalog.all') }}</a>
        @foreach ($categories as $cat)
            <a class="chip {{ $active === $cat ? 'on' : '' }}" href="{{ route('catalog.index', ['category' => $cat]) }}">{{ $cat }}</a>
        @endforeach
    </div>
    <div class="cards">
        @forelse ($courses as $course)
            <div class="card">
                <span class="muted">{{ $course->category }} · {{ __('public.catalog.hours', ['n' => $course->duration_hours]) }}</span>
                <h3>{{ $course->title }}</h3>
                <p class="muted grow">{{ \Illuminate\Support\Str::limit($course->description, 110) }}</p>
                <div class="price ltr" style="text-align:start">{{ $course->formattedPrice() }}</div>
                <div class="muted">{{ $course->open_groups_count > 0 ? __('public.catalog.open_groups', ['n' => $course->open_groups_count]) : __('public.catalog.no_groups') }}</div>
                <a class="btn" href="{{ route('catalog.show', $course) }}">{{ __('public.catalog.details') }}</a>
            </div>
        @empty
            <div class="card">{{ __('public.catalog.empty') }}</div>
        @endforelse
    </div>
@endsection
