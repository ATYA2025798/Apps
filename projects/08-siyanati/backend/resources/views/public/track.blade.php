@php
    use App\Support\Clock;
    use App\Support\Money;
    $d = fn ($iso, $f = 'Y-m-d H:i') => $iso ? Clock::show(\Carbon\CarbonImmutable::parse($iso), $f) : '';
@endphp
@extends('public.layout')
@section('title', __('siyanati.track.title'))
@section('heading', $t['shop']['name'])
@section('content')
    @if (session('decided') === 'approve')<div class="ok" role="status">{{ __('siyanati.track.decided_ok') }}</div>@endif
    @if (session('decided') === 'reject')<div class="ok" role="status">{{ __('siyanati.track.decided_no') }}</div>@endif
    @if ($errors->any())<div class="error" role="alert">{{ $errors->first() }}</div>@endif

    @php
        $step = $t['status']['step'];
        $ready = $step === 6;
        $look = match (true) { $ready => 'lit', $step === 4 => 'open', $t['status']['color'] === \App\Enums\TicketStatus::CannotRepair->hex(), $t['status']['color'] === \App\Enums\TicketStatus::RejectedByCustomer->hex() => 'back', default => 'dark' };
    @endphp
    <div @class(['ready' => $ready])>
    <section class="now" aria-live="polite">
        <div>
            @include('public.device', ['look' => $look])
            <div>
                <p>{{ $t['device'] }}</p>
                <h2>{{ $t['status']['label'] }}</h2>
                <p>{{ __('siyanati.track.ticket') }} <span class="ltr">{{ $t['number'] }}</span></p>
            </div>
        </div>
        <div class="steps" role="progressbar" aria-label="{{ __('siyanati.track.status') }}" aria-valuemin="1" aria-valuemax="6" aria-valuenow="{{ $step }}">
            @for ($i = 1; $i <= 6; $i++)<i class="{{ $i <= $step ? 'on' : '' }}"></i>@endfor
        </div>
        <dl>
            <div><dt>{{ __('siyanati.track.received_at') }}</dt><dd class="ltr">{{ $d($t['received_at']) }}</dd></div>
            @if ($t['due_at'] && ! $ready)<div><dt>{{ __('siyanati.track.due_at') }}</dt><dd class="ltr">{{ $d($t['due_at']) }}</dd></div>@endif
        </dl>
    </section>
    @if ($t['late'])<p class="warn">{{ __('siyanati.track.late') }} <a class="ltr" href="tel:{{ $t['shop']['phone'] }}">{{ $t['shop']['phone'] }}</a></p>@endif
    @if ($t['collect_unrepaired'])<p class="warn">{{ __('siyanati.track.collect_unrepaired', ['hours' => $t['shop']['hours']]) }}</p>@endif
    @if ($t['under_warranty'])<p class="ok">{{ __('siyanati.track.under_warranty') }}</p>@endif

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
                    <button type="submit" name="decision" value="approve">{{ __('siyanati.track.approve') }}</button>
                    <button type="submit" name="decision" value="reject" class="reject">{{ __('siyanati.track.reject') }}</button>
                </form>
            @elseif ($t['quote']['status'] === 'approved')
                <p class="ok">{{ __('siyanati.track.approved_at', ['at' => "\u{2066}".$d($t['quote']['decided_at'])."\u{2069}"]) }}</p>
            @elseif ($t['quote']['status'] === 'rejected')
                <p class="warn">{{ __('siyanati.track.rejected_at', ['at' => "\u{2066}".$d($t['quote']['decided_at'])."\u{2069}"]) }}</p>
            @endif
        </div>
    @endif

    @if ($t['invoice'])
        <div class="card">
            <h2>{{ __('siyanati.track.invoice') }}</h2>
            <div class="row"><span>{{ __('siyanati.track.total') }}</span><span>{{ Money::format($t['invoice']['total'], $t['invoice']['currency']) }}</span></div>
            @if ($t['invoice']['deposit'])<div class="row"><span>{{ __('siyanati.track.deposit') }}</span><span>− {{ Money::format($t['invoice']['deposit'], $t['invoice']['currency']) }}</span></div>@endif
            <div class="row total"><span>{{ $t['invoice']['paid'] ? __('siyanati.track.paid') : __('siyanati.track.remaining') }}</span>
                <span>{{ Money::format($t['invoice'][$t['invoice']['paid'] ? 'total' : 'remaining'], $t['invoice']['currency']) }}</span></div>
        </div>
    @endif

    @if ($t['warranty'])
        <div class="card">
            <h2>{{ __('siyanati.track.warranty') }}</h2>
            <p>{{ $t['warranty']['covers'] }}</p>
            <p class="{{ $t['warranty']['active'] ? '' : 'muted' }}">
                {{ $t['warranty']['active']
                    ? __('siyanati.track.warranty_until', ['date' => "\u{2066}".$d($t['warranty']['ends_at'], 'Y-m-d')."\u{2069}", 'days' => $t['warranty']['days']])
                    : __('siyanati.track.warranty_expired', ['date' => "\u{2066}".$d($t['warranty']['ends_at'], 'Y-m-d')."\u{2069}"]) }}
            </p>
        </div>
    @endif

    <div class="card">
        <h2>{{ __('siyanati.track.timeline') }}</h2>
        <ol>
            @foreach (array_reverse($t['timeline']) as $e)
                <li>
                    <b>{{ $e['label'] }}</b> <span class="muted ltr">{{ $d($e['at']) }}</span>
                    @if ($e['note'])<div class="muted">{{ $e['note'] }}</div>@endif
                </li>
            @endforeach
        </ol>
    </div>

    <div class="card">
        <h2>{{ __('siyanati.track.contact') }}</h2>
        <p>{{ $t['shop']['name'] }}، {{ $t['shop']['address'] }}</p>
        <p><a class="ltr" href="tel:{{ $t['shop']['phone'] }}">{{ $t['shop']['phone'] }}</a></p>
        <p>{{ $t['shop']['hours'] }}</p>
    </div>
    </div>
@endsection
