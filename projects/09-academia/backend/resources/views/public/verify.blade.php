@extends('public.layout')
@section('title', __('public.verify.title'))
@push('head')
    <meta name="robots" content="noindex">
    <style>
        .sheet { max-width:40rem; margin:0 auto; overflow:hidden; }
        .verdict { display:flex; align-items:center; gap:1.25rem; padding:1.5rem clamp(1.25rem, 5vw, 2.25rem); color:#fff; background:var(--good); }
        .verdict[data-status='revoked'] { background:var(--bad); }
        .verdict[data-status='unknown'] { background:#5b5a72; }
        .verdict h1 { font-size:1.375rem; color:#fff; }
        .verdict p { opacity:.9; }
        .verdict svg { flex:none; width:3.5rem; animation:press .5s .1s both cubic-bezier(.2, 1.3, .4, 1); }
        @keyframes press { from { transform:scale(1.7) rotate(-14deg); opacity:0; } }
        .who { padding:1.75rem clamp(1.25rem, 5vw, 2.25rem) .5rem; }
        .who b { display:block; font-size:clamp(1.5rem, 5vw, 1.875rem); line-height:1.4; color:var(--ink); }
        .who strong { display:block; margin-top:.75rem; font-size:1.1875rem; color:var(--ink); }
        .rows { margin:0; padding:.75rem clamp(1.25rem, 5vw, 2.25rem) 1.5rem; }
        .rows div { display:flex; justify-content:space-between; gap:1rem; padding:.625rem 0; border-top:1px solid #e8e8ef; }
        .rows dt { color:var(--mute); }
        .rows dd { margin:0; font-weight:600; color:var(--ink); }
        @media (prefers-reduced-motion:reduce) { .verdict svg { animation:none; } }
    </style>
@endpush
@section('content')
    @php($status = ! $c ? 'unknown' : ($c->isRevoked() ? 'revoked' : 'valid'))
    <article class="panel sheet">
        <header class="verdict" data-status="{{ $status }}">
            <svg viewBox="0 0 56 56" fill="none" stroke="#fff" stroke-width="4" aria-hidden="true">
                <circle cx="28" cy="28" r="25" stroke-width="3"/>
                @if ($status === 'valid')<path d="m17 29 8 8 15-17"/>@elseif ($status === 'revoked')<path d="m19 19 18 18M37 19 19 37"/>@else<path d="M28 16v15M28 36v4"/>@endif
            </svg>
            <div>
                <h1>{{ __('academia.certificate.'.['unknown' => 'not_found', 'revoked' => 'revoked', 'valid' => 'valid'][$status]) }}</h1>
                @if ($status === 'revoked')<p>{{ __('academia.certificate.revoked_on', ['date' => $c->revoked_at->setTimezone($tz)->format('Y/m/d')]) }}</p>@endif
                @if ($status === 'unknown')<p>{{ __('public.verify.check_link') }}</p>@endif
            </div>
        </header>
        @if ($c)
            <div class="who">
                <span class="mute">{{ __('public.verify.name') }}</span><b>{{ $c->enrollment->student->name }}</b>
                <strong><bdi>{{ $c->enrollment->group->course->title }}</bdi></strong>
            </div>
            <dl class="rows">
                <div><dt>{{ __('public.verify.hours') }}</dt><dd>{{ $c->enrollment->group->course->duration_hours }}</dd></div>
                <div><dt>{{ __('public.verify.issued') }}</dt><dd>{{ $c->issued_at->setTimezone($tz)->format('Y/m/d') }}</dd></div>
                <div><dt>{{ __('public.verify.serial') }}</dt><dd><bdi dir="ltr">{{ $c->serial }}</bdi></dd></div>
            </dl>
        @endif
    </article>
@endsection
