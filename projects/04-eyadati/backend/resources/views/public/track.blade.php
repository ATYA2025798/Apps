@extends('public.layout')
@section('title', __('eyadati.public.your_appointment'))
@section('heading', $a->clinic->name)
@section('content')
    @if (session('booked'))<div class="say" role="status" style="margin:0 0 1.25rem">{{ __('eyadati.public.booked') }}. {{ __('eyadati.public.keep_link') }}</div>@endif
    @if (session('cancelled'))<div class="say" role="status" style="margin:0 0 1.25rem">{{ __('eyadati.public.cancelled') }}</div>@endif
    @if ($errors->any())<div class="say bad" role="alert" style="margin:0 0 1.25rem">{{ $errors->first() }}</div>@endif

    @if ($ticket && in_array($ticket['status'], ['waiting', 'called', 'serving']))
        @php($mine = $ticket['status'] !== 'waiting')
        <section class="turn" aria-live="polite" @if ($ticket['status'] === 'called') data-called @endif>
            <h2>{{ $a->doctor->displayName() }}@if ($a->doctor->room)، {{ __('admin.queue.room', ['room' => $a->doctor->room]) }}@endif</h2>
            <div class="boxes">
                <div><p>{{ __('eyadati.public.your_number') }}</p><b class="mine">{{ $ticket['number'] }}</b></div>
                <div><p>{{ __('eyadati.public.now_serving') }}</p><b>{{ $ticket['current_number'] }}</b></div>
            </div>
            @if ($mine)
                <p class="sum">{{ $ticket['status'] === 'called' ? __('eyadati.public.go_in') : $ticket['status_label'] }}</p>
            @else
                @php($ahead = $ticket['ahead'] ?? 0)
                {{-- One seat per person before me, mine last. --}}
                <div class="seats" aria-hidden="true">@for ($i = 0; $i <= min($ahead, 20); $i++)<i></i>@endfor</div>
                <p class="sum">{{ trans_choice('eyadati.public.ahead_of_you', $ahead) }}@if ($ticket['eta_minutes'])، {{ __('eyadati.public.eta_in', ['time' => trans_choice('admin.stage.minutes', $ticket['eta_minutes'])]) }}@endif</p>
            @endif
            <p class="muted">{{ __('eyadati.public.auto_refresh') }}</p>
        </section>
        <script>setTimeout(function () { location.reload(); }, 15000);</script>
    @endif

    @if ($ticket && $ticket['status'] === 'skipped')
        <div class="say bad" role="alert" style="margin:0 0 1.25rem">{{ __('eyadati.public.your_number') }} {{ $ticket['number'] }}. {{ __('eyadati.public.skipped') }}</div>
        <script>setTimeout(function () { location.reload(); }, 15000);</script>
    @endif
    @if ($a->scheduleNotice())<div class="say bad" role="alert" style="margin:0 0 1.25rem">{{ $a->scheduleNotice() }}</div>@endif

    <section class="card">
        <h2 style="margin-bottom:1rem">{{ __('eyadati.public.your_appointment') }}</h2>
        <dl class="facts">
            <div><dt>{{ __('eyadati.public.doctor') }}</dt><dd>{{ $a->doctor->displayName() }}، {{ $a->doctor->specialty }}</dd></div>
            <div><dt>{{ __('eyadati.public.date') }}</dt><dd class="ltr">{{ $a->date->format('Y-m-d') }}</dd></div>
            <div><dt>{{ __('eyadati.public.time') }}</dt><dd class="ltr">{{ $a->time }}</dd></div>
            <div><dt>{{ __('eyadati.public.status') }}</dt><dd>{{ $a->status->label() }}</dd></div>
            <div><dt>{{ __('eyadati.public.code') }}</dt><dd class="ltr">{{ $a->code }}</dd></div>
            @if ($a->clinic->phone)<div><dt>{{ __('eyadati.public.call_clinic') }}</dt><dd class="ltr"><a href="tel:{{ $a->clinic->phone }}">{{ $a->clinic->phone }}</a></dd></div>@endif
        </dl>
        @if ($a->status->value === 'booked')
            <p class="muted" style="margin-top:.75rem">{{ __('eyadati.public.check_in_hint') }}</p>
            <form method="post" action="{{ url('/b/'.$a->code.'/cancel') }}" onsubmit="return confirm('{{ __('eyadati.public.cancel_confirm') }}')">
                @csrf
                <button type="submit" class="quiet">{{ __('eyadati.public.cancel') }}</button>
            </form>
        @endif
    </section>
@endsection
