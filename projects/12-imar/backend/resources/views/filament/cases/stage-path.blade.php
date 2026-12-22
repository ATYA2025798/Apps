@php
    $current = $case->stage->position();
    $reached = $case->events->sortBy('at')->keyBy(fn ($e) => $e->to_stage->value);
@endphp
<ol class="im-path">
    @foreach (\App\Enums\CaseStage::cases() as $s)
        <li data-stuff="{{ $s->stuff() }}" @if ($s->position() < $current) data-done @elseif ($s === $case->stage) aria-current="step" @endif>
            {{ $s->label() }}
            @if ($s->position() <= $current && $reached->has($s->value))<small>{{ $reached[$s->value]->at->setTimezone(\App\Support\Clock::TZ)->format('Y-m-d') }}</small>@endif
        </li>
    @endforeach
</ol>
