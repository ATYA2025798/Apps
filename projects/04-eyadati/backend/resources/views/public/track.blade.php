@extends('public.layout')
@section('title', __('eyadati.public.your_appointment'))
@section('heading', $a->clinic->name)
@section('content')
    @if (session('booked'))<div class="ok" role="status">{{ __('eyadati.public.booked') }} ✓ — {{ __('eyadati.public.keep_link') }}</div>@endif
    @if (session('cancelled'))<div class="ok" role="status">{{ __('eyadati.public.cancelled') }}</div>@endif
    @if ($errors->any())<div class="error" role="alert">{{ $errors->first() }}</div>@endif

    @if ($ticket && in_array($ticket['status'], ['waiting', 'called', 'serving']))
        <div class="card" aria-live="polite">
            <div class="muted" style="text-align:center">{{ __('eyadati.public.your_number') }}</div>
            <div class="big">{{ $ticket['number'] }}</div>
            <div class="grid2" style="margin-top:12px">
                <div><span class="muted">{{ __('eyadati.public.now_serving') }}</span><b>{{ $ticket['current_number'] ?? '—' }}</b></div>
                <div><span class="muted">{{ __('eyadati.public.ahead') }}</span><b>{{ $ticket['ahead'] ?? 0 }}</b></div>
            </div>
            @if ($ticket['eta_minutes'] !== null)
                <p style="text-align:center">{{ __('eyadati.public.eta') }}: <b>{{ $ticket['eta_minutes'] }}</b> {{ __('eyadati.public.minutes') }}</p>
            @endif
            <div class="bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ (int) (($ticket['progress'] ?? 0) * 100) }}"><i style="width:{{ (int) (($ticket['progress'] ?? 0) * 100) }}%"></i></div>
            <p class="muted" style="text-align:center">{{ $ticket['status_label'] }} · {{ __('eyadati.public.auto_refresh') }}</p>
        </div>
        <script>setTimeout(function () { location.reload(); }, 15000);</script>
    @endif

    <div class="card">
        <h2 style="margin-top:0">{{ __('eyadati.public.your_appointment') }}</h2>
        <p><b>{{ $a->doctor->displayName() }}</b> — {{ $a->doctor->specialty }}</p>
        <p>{{ __('eyadati.public.date') }}: <span class="ltr">{{ $a->date->format('Y-m-d') }}</span> · {{ __('eyadati.public.time') }}: <span class="ltr">{{ $a->time }}</span></p>
        <p>{{ __('eyadati.public.status') }}: <b>{{ $a->status->label() }}</b></p>
        <p class="muted">{{ __('eyadati.public.code') }}: <span class="ltr">{{ $a->code }}</span></p>
        @if ($a->status->value === 'booked')
            <p class="muted">{{ __('eyadati.public.check_in_hint') }}</p>
            <form method="post" action="{{ url('/b/'.$a->code.'/cancel') }}" onsubmit="return confirm('{{ __('eyadati.public.cancel_confirm') }}')">
                @csrf
                <button type="submit" class="btn-danger">{{ __('eyadati.public.cancel') }}</button>
            </form>
        @endif
    </div>
@endsection
