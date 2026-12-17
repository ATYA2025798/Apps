@php
    use App\Support\Clock;
    use App\Support\Money;
    $d = fn ($iso, $f = 'Y-m-d H:i') => $iso ? Clock::show(\Carbon\CarbonImmutable::parse($iso), $f) : '—';
@endphp
@extends('public.layout')
@section('title', __('siyanati.track.title'))
@section('heading', $t['shop']['name'])
@section('content')
    @if (session('decided') === 'approve')<div class="ok" role="status">{{ __('siyanati.track.decided_ok') }}</div>@endif
    @if (session('decided') === 'reject')<div class="ok" role="status">{{ __('siyanati.track.decided_no') }}</div>@endif
    @if ($errors->any())<div class="error" role="alert">{{ $errors->first() }}</div>@endif

    <div class="card" aria-live="polite">
        <div class="muted">{{ __('siyanati.track.ticket') }} <b class="ltr">{{ $t['number'] }}</b></div>
        <h2 style="margin-top:4px">{{ $t['device'] }} <span class="muted">({{ $t['device_type'] }})</span></h2>
        <p style="margin:8px 0">{{ __('siyanati.track.status') }}:
            <span class="badge" style="background:{{ $t['status']['color'] }}">{{ $t['status']['label'] }}</span></p>
        <div class="steps" role="progressbar" aria-valuemin="1" aria-valuemax="6" aria-valuenow="{{ $t['status']['step'] }}">
            @for ($i = 1; $i <= 6; $i++)<i class="{{ $i <= $t['status']['step'] ? 'on' : '' }}"></i>@endfor
        </div>
        <div class="row"><span class="muted">{{ __('siyanati.track.received_at') }}</span><span class="ltr">{{ $d($t['received_at']) }}</span></div>
        @if ($t['due_at'])<div class="row"><span class="muted">{{ __('siyanati.track.due_at') }}</span><span class="ltr">{{ $d($t['due_at']) }}</span></div>@endif
        @if ($t['under_warranty'])<div class="warn" style="margin-top:8px">🛡️ {{ __('siyanati.track.under_warranty') }}</div>@endif
    </div>

    @if ($t['quote'])
        <div class="card">
            <h2>{{ __('siyanati.track.quote') }}</h2>
            @if ($t['quote']['pending'])<p class="muted">{{ __('siyanati.track.quote_hint') }}</p>@endif
            @foreach ($t['quote']['items'] as $item)
                <div class="row"><span>{{ $item['description'] }} @if ($item['qty'] > 1)× {{ $item['qty'] }}@endif</span><span>{{ Money::format($item['qty'] * $item['unit_price'], $t['quote']['currency']) }}</span></div>
            @endforeach
            <div class="row total"><span>{{ __('siyanati.track.total') }}</span><span>{{ Money::format($t['quote']['total'], $t['quote']['currency']) }}</span></div>
            @if ($t['quote']['note'])<p class="muted">{{ $t['quote']['note'] }}</p>@endif

            @if ($t['quote']['pending'])
                <form method="post" action="{{ route('track.decide', $token) }}">
                    @csrf
                    <input type="hidden" name="quote_id" value="{{ $t['quote']['id'] }}">
                    <label for="comment">{{ __('siyanati.track.comment') }}</label>
                    <textarea id="comment" name="comment" maxlength="300"></textarea>
                    <button type="submit" name="decision" value="approve">✓ {{ __('siyanati.track.approve') }}</button>
                    <button type="submit" name="decision" value="reject" class="reject">{{ __('siyanati.track.reject') }}</button>
                </form>
            @elseif ($t['quote']['status'] === 'approved')
                <p class="ok">{{ __('siyanati.track.approved_at', ['at' => $d($t['quote']['decided_at'])]) }}</p>
            @elseif ($t['quote']['status'] === 'rejected')
                <p class="warn">{{ __('siyanati.track.rejected_at', ['at' => $d($t['quote']['decided_at'])]) }}</p>
            @endif
        </div>
    @endif

    @if ($t['invoice'])
        <div class="card">
            <h2>{{ __('siyanati.track.invoice') }}</h2>
            <div class="row"><span>{{ __('siyanati.track.total') }}</span><span>{{ Money::format($t['invoice']['total'], $t['invoice']['currency']) }}</span></div>
            @if ($t['invoice']['deposit'])<div class="row"><span>{{ __('siyanati.track.deposit') }}</span><span>− {{ Money::format($t['invoice']['deposit'], $t['invoice']['currency']) }}</span></div>@endif
            <div class="row total"><span>{{ $t['invoice']['paid'] ? __('siyanati.track.paid') : __('siyanati.track.remaining') }}</span>
                <span>{{ $t['invoice']['paid'] ? '✓' : Money::format($t['invoice']['remaining'], $t['invoice']['currency']) }}</span></div>
        </div>
    @endif

    @if ($t['warranty'])
        <div class="card">
            <h2>🛡️ {{ __('siyanati.track.warranty') }}</h2>
            <p style="margin:0">{{ $t['warranty']['covers'] }}</p>
            <p class="{{ $t['warranty']['active'] ? '' : 'muted' }}">
                {{ $t['warranty']['active']
                    ? __('siyanati.track.warranty_until', ['date' => $d($t['warranty']['ends_at'], 'Y-m-d'), 'days' => $t['warranty']['days']])
                    : __('siyanati.track.warranty_expired', ['date' => $d($t['warranty']['ends_at'], 'Y-m-d')]) }}
            </p>
        </div>
    @endif

    <div class="card">
        <h2>{{ __('siyanati.track.timeline') }}</h2>
        <ol class="timeline">
            @foreach (array_reverse($t['timeline']) as $e)
                <li style="--c: {{ \App\Enums\TicketStatus::from($e['status'])->hex() }}">
                    <b>{{ $e['label'] }}</b> <span class="muted ltr">{{ $d($e['at']) }}</span>
                    @if ($e['note'])<div class="muted">{{ $e['note'] }}</div>@endif
                </li>
            @endforeach
        </ol>
    </div>

    <div class="card">
        <h2>{{ __('siyanati.track.contact') }}</h2>
        <p style="margin:0">{{ $t['shop']['name'] }} — {{ $t['shop']['address'] }}</p>
        <p style="margin:0"><a class="ltr" href="tel:{{ $t['shop']['phone'] }}">{{ $t['shop']['phone'] }}</a> · {{ $t['shop']['hours'] }}</p>
    </div>
@endsection
