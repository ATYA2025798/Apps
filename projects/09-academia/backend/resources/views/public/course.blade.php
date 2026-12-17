@extends('public.layout')
@section('title', $course->title)
@section('content')
    <div class="card">
        <span class="muted">{{ $course->category }} · {{ __('public.catalog.hours', ['n' => $course->duration_hours]) }}</span>
        <h2 style="margin:.25rem 0">{{ $course->title }}</h2>
        <p>{{ $course->description }}</p>
        <div class="price ltr" style="text-align:start">{{ $course->formattedPrice() }}</div>
        <p class="muted">{{ __('public.course.certificate_rule', ['att' => $course->min_attendance_pct, 'grade' => $course->min_grade_pct]) }}</p>
    </div>

    @if ($groups->isNotEmpty())
        <div class="card">
            <h3 style="margin-top:0">{{ __('public.course.groups') }}</h3>
            <table>
                @foreach ($groups as $g)
                    <tr>
                        <td><b>{{ $g->code }}</b><div class="muted">{{ $g->trainer->name }}</div></td>
                        <td>{{ collect($g->days)->map(fn ($d) => __('admin.weekdays.'.$d))->implode('، ') }}<div class="muted ltr" style="text-align:start">{{ substr($g->start_time, 0, 5) }}–{{ substr($g->end_time, 0, 5) }}</div></td>
                        <td class="muted">{{ __('public.course.starts', ['date' => $g->start_date->format('Y/m/d')]) }}</td>
                    </tr>
                @endforeach
            </table>
        </div>
    @endif

    <div class="card" id="register">
        <h3 style="margin-top:0">{{ __('public.course.register') }}</h3>
        @if (session('status'))<div class="ok">{{ session('status') }}</div>@endif
        @if ($errors->any())<div class="error">{{ $errors->first() }}</div>@endif
        <form method="post" action="{{ route('catalog.register', $course) }}">
            @csrf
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
                    @foreach ($groups as $g)<option value="{{ $g->id }}" @selected(old('group_id') == $g->id)>{{ $g->code }} — {{ $g->start_date->format('Y/m/d') }}</option>@endforeach
                </select>
            @endif
            <label for="message">{{ __('public.course.message') }}</label>
            <textarea id="message" name="message" rows="3" maxlength="500">{{ old('message') }}</textarea>
            <input class="hp" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
            <button type="submit" class="btn-accent">{{ __('public.course.submit') }}</button>
        </form>
    </div>
@endsection
