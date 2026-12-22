@extends('public.layout')
@section('title', $course->title)
@push('head')
    <style>
        .cols { display:grid; grid-template-columns:minmax(0, 1.5fr) minmax(19rem, 1fr); gap:clamp(1.5rem, 4vw, 3.5rem); align-items:start; }
        .lead { margin-top:1rem; font-size:1.0625rem; max-width:40rem; }
        .facts { display:flex; flex-wrap:wrap; gap:1rem 2.75rem; margin:1.75rem 0; padding:1.125rem 0; border-block:1px solid var(--line); }
        .facts dt { font-size:.875rem; color:var(--mute); }
        .facts dd { margin:0; font-size:1.1875rem; font-weight:700; color:var(--ink); }
        .rule { margin-top:1.75rem; padding-top:1.25rem; border-top:1px solid var(--line); }
        .rule p { margin-top:.375rem; max-width:40rem; }
        .groups { list-style:none; margin:.75rem 0 0; padding:0; }
        .groups li { display:grid; grid-template-columns:4.5rem 1fr; gap:1.25rem; align-items:center; padding:.875rem 0; border-top:1px solid var(--line); }
        .day { text-align:center; padding:.375rem 0 .5rem; border-radius:5px; background:var(--card); border:1px solid var(--line); line-height:1.3; font-size:.8125rem; color:var(--mute); }
        .day b { display:block; font-size:1.5rem; color:var(--ink); }
        .groups strong { color:var(--ink); }
        form.panel, .side { padding:1.375rem 1.5rem 1.5rem; }
        form .btn { width:100%; margin-top:1.25rem; }
        @media (max-width:56rem) { .cols { grid-template-columns:1fr; } }
    </style>
@endpush
@section('content')
    <div class="cols">
        <div>
            <h1><bdi>{{ $course->title }}</bdi></h1>
            <p class="lead">{{ $course->description }}</p>
            <dl class="facts">
                <div><dt>{{ __('public.catalog.price') }}</dt><dd><bdi dir="ltr">{{ $course->formattedPrice() }}</bdi></dd></div>
                <div><dt>{{ __('public.catalog.length') }}</dt><dd>{{ __('public.catalog.hours', ['n' => $course->duration_hours]) }}</dd></div>
                @if ($course->category)<div><dt>{{ __('public.course.field') }}</dt><dd>{{ $course->category }}</dd></div>@endif
            </dl>
            @if ($groups->isNotEmpty())
                <h2>{{ __('public.course.groups') }}</h2>
                <ul class="groups">
                    @foreach ($groups as $g)
                        <li>
                            <span class="day"><b>{{ $g->start_date->format('j') }}</b>{{ $g->start_date->format('n/Y') }}</span>
                            <div>
                                <strong>{{ collect($g->days)->map(fn ($d) => __('admin.weekdays.'.$d))->implode('، ') }}</strong> {{ __('public.course.hours', ['from' => substr($g->start_time, 0, 5), 'to' => substr($g->end_time, 0, 5)]) }}
                                <div class="mute">{{ __('public.course.with', ['trainer' => $g->trainer->name]) }} <bdi>{{ $g->code }}</bdi></div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
            <div class="rule">
                <h2>{{ __('public.course.certificate') }}</h2>
                <p>{{ __('public.course.certificate_rule', ['att' => $course->min_attendance_pct, 'grade' => $course->min_grade_pct]) }}</p>
            </div>
        </div>
        <form class="panel" id="register" method="post" action="{{ route('catalog.register', $course) }}#register">
            @csrf
            <h2>{{ __('public.course.register') }}</h2>
            <p class="mute">{{ __('public.course.register_note') }}</p>
            @if (session('status'))<div class="ok" role="status" style="margin-top:1rem">{{ session('status') }}</div>@endif
            @if ($errors->any())<div class="error" role="alert" style="margin-top:1rem">{{ $errors->first() }}</div>@endif
            <label for="name">{{ __('public.course.name') }}</label>
            <input id="name" name="name" value="{{ old('name') }}" required minlength="3" maxlength="120" autocomplete="name">
            <label for="phone">{{ __('public.course.phone') }}</label>
            <input id="phone" name="phone" value="{{ old('phone') }}" required inputmode="tel" dir="ltr" placeholder="05XXXXXXXX" autocomplete="tel">
            <label for="city">{{ __('public.course.city') }}</label>
            <input id="city" name="city" value="{{ old('city') }}" maxlength="120">
            @if ($groups->isNotEmpty())
                <label for="group_id">{{ __('public.course.preferred_group') }}</label>
                <select id="group_id" name="group_id">
                    <option value="">{{ __('public.course.any_group') }}</option>
                    @foreach ($groups as $g)<option value="{{ $g->id }}" @selected(old('group_id') == $g->id)>{{ __('public.course.starts', ['date' => $g->start_date->format('Y/m/d')]) }}، {{ $g->code }}</option>@endforeach
                </select>
            @endif
            <label for="message">{{ __('public.course.message') }}</label>
            <textarea id="message" name="message" rows="3" maxlength="500">{{ old('message') }}</textarea>
            <input class="hp" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
            <button type="submit" class="btn">{{ __('public.course.submit') }}</button>
        </form>
    </div>
@endsection
