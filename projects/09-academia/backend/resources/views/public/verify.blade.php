@extends('public.layout')
@section('title', __('public.verify.title'))
@push('head')<meta name="robots" content="noindex">@endpush
@section('content')
    <div class="card" style="max-width:560px;margin:0 auto;text-align:center">
        @if (! $c)
            <div style="font-size:3rem">❓</div>
            <h2>{{ __('academia.certificate.not_found') }}</h2>
        @else
            @php($revoked = $c->isRevoked())
            <div style="font-size:3rem" aria-hidden="true">{{ $revoked ? '⛔' : '✅' }}</div>
            <h2 style="margin:.25rem 0;color:{{ $revoked ? 'var(--danger)' : 'var(--success)' }}" data-status="{{ $revoked ? 'revoked' : 'valid' }}">
                {{ $revoked ? __('academia.certificate.revoked') : __('academia.certificate.valid') }}
            </h2>
            @if ($revoked)
                <p class="error">{{ __('academia.certificate.revoked_on', ['date' => $c->revoked_at->setTimezone($tz)->format('Y/m/d')]) }}</p>
            @endif
            <table style="text-align:start">
                <tr><td class="muted">{{ __('public.verify.name') }}</td><td><b>{{ $c->enrollment->student->name }}</b></td></tr>
                <tr><td class="muted">{{ __('public.verify.course') }}</td><td>{{ $c->enrollment->group->course->title }}</td></tr>
                <tr><td class="muted">{{ __('public.verify.hours') }}</td><td>{{ $c->enrollment->group->course->duration_hours }}</td></tr>
                <tr><td class="muted">{{ __('public.verify.issued') }}</td><td class="ltr" style="text-align:start">{{ $c->issued_at->setTimezone($tz)->format('Y/m/d') }}</td></tr>
                <tr><td class="muted">{{ __('public.verify.serial') }}</td><td class="ltr" style="text-align:start"><b>{{ $c->serial }}</b></td></tr>
            </table>
        @endif
    </div>
@endsection
