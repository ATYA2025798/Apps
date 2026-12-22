@extends('public.layout')
@section('title', __('public.catalog.title'))
@push('head')
    <style>
        .hero { background:var(--hall); color:#dcdaf3; overflow:hidden; }
        .hero .wrap { display:grid; grid-template-columns:1fr auto; align-items:center; gap:3rem; padding-block:clamp(2rem, 5vw, 3.25rem); }
        .hero h1 { color:#fff; }
        .hero p { max-width:34rem; margin-top:.75rem; font-size:1.0625rem; }
        /* The attendance code of the halls, as a row of tiles that turn over. Decoration. */
        .tiles { display:grid; grid-template-columns:repeat(9, 1.25rem); gap:3px; perspective:40rem; transform:rotateY(-18deg) rotateX(6deg); }
        .tiles i { height:1.25rem; border-radius:2px; background:#26235480; animation:turn 9s infinite cubic-bezier(.6, 0, .3, 1); animation-delay:calc((var(--x) + var(--y)) * .07s); }
        .tiles i[data-on] { background:#fbfaf6; }
        @keyframes turn { 0%, 42% { transform:none; } 50%, 92% { transform:rotateY(180deg) scale(.92); opacity:.72; } 100% { transform:rotateY(360deg); } }
        .fields { display:flex; flex-wrap:wrap; gap:.25rem 1.5rem; margin-bottom:1.5rem; border-bottom:1px solid var(--line); }
        .fields a { padding:.5rem 0 .625rem; text-decoration:none; color:var(--mute); border-bottom:3px solid transparent; margin-bottom:-1px; }
        .fields a:hover { color:var(--ink); }
        .fields a[aria-current] { color:var(--ink); font-weight:600; border-color:var(--action); }
        .courses { display:grid; gap:1.25rem; grid-template-columns:repeat(auto-fill, minmax(min(100%, 19rem), 1fr)); }
        .course { display:flex; flex-direction:column; padding:1.25rem 1.375rem 1.125rem; color:inherit; text-decoration:none; transition:border-color .15s, transform .15s; }
        .course:hover { border-color:var(--action); transform:translateY(-2px); }
        .course h2 { font-size:1.1875rem; }
        .course > p { flex:1; margin:.5rem 0 1rem; font-size:.9375rem; color:var(--mute); }
        .course dl { margin:0; font-size:.9375rem; }
        .course dl div { display:flex; justify-content:space-between; gap:1rem; padding:.375rem 0; border-top:1px solid #e8e8ef; }
        .course dd { margin:0; font-weight:600; color:var(--ink); text-align:end; }
        .course dd.price { font-size:1.125rem; }
        .course dd.later { font-weight:400; color:var(--mute); }
        @media (max-width:46rem) { .hero .wrap { grid-template-columns:1fr; } .tiles { display:none; } }
        @media (prefers-reduced-motion:reduce) { .tiles i { animation:none; } .course { transition:none; } }
    </style>
@endpush
@section('hero')
    <div class="hero"><div class="wrap">
        <div><h1>{{ __('public.catalog.title') }}</h1><p>{{ __('public.catalog.lead') }}</p></div>
        <div class="tiles" aria-hidden="true">
            @foreach (['110110111', '101010101', '111011011', '001101100', '110010111', '011101001', '111010110', '101110011', '111011101'] as $y => $row)
                @foreach (str_split($row) as $x => $on)<i style="--x:{{ $x }};--y:{{ $y }}" @if ($on) data-on @endif></i>@endforeach
            @endforeach
        </div>
    </div></div>
@endsection
@section('content')
    <nav class="fields">
        <a href="{{ route('catalog.index') }}" @if ($active === '') aria-current="page" @endif>{{ __('public.catalog.all') }}</a>
        @foreach ($categories as $cat)
            <a href="{{ route('catalog.index', ['category' => $cat]) }}" @if ($active === $cat) aria-current="page" @endif>{{ $cat }}</a>
        @endforeach
    </nav>
    <div class="courses">
        @forelse ($courses as $course)
            @php($next = $course->groups->first())
            <a class="panel course" href="{{ route('catalog.show', $course) }}">
                <h2><bdi>{{ $course->title }}</bdi></h2>
                <p>{{ \Illuminate\Support\Str::limit($course->description, 110) }}</p>
                <dl>
                    <div><dt>{{ __('public.catalog.length') }}</dt><dd>{{ __('public.catalog.hours', ['n' => $course->duration_hours]) }}</dd></div>
                    <div><dt>{{ __('public.catalog.next') }}</dt><dd @class(['later' => ! $next])>{{ $next ? $next->start_date->format('Y/m/d') : __('public.catalog.no_groups') }}</dd></div>
                    <div><dt>{{ __('public.catalog.price') }}</dt><dd class="price"><bdi dir="ltr">{{ $course->formattedPrice() }}</bdi></dd></div>
                </dl>
            </a>
        @empty
            <p class="mute">{{ __('public.catalog.empty') }}</p>
        @endforelse
    </div>
@endsection
