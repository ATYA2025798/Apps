@php($current = $case->stage->position())
<ol style="display:flex;flex-wrap:wrap;gap:.35rem;list-style:none;padding:0;margin:0">
    @foreach (\App\Enums\CaseStage::cases() as $s)
        @php($done = $s->position() < $current)
        @php($now = $s === $case->stage)
        <li style="display:flex;align-items:center;gap:.35rem;padding:.3rem .65rem;border-radius:999px;font-size:.85rem;font-weight:{{ $now ? 800 : 500 }};
            background:{{ $now ? $s->hex() : ($done ? 'rgb(21 128 61 / .12)' : 'rgb(120 113 108 / .12)') }};color:{{ $now ? '#fff' : 'inherit' }};opacity:{{ $done || $now ? 1 : .6 }}">
            <span aria-hidden="true">{{ $done ? '✓' : ($now ? '●' : '○') }}</span>{{ $s->label() }}
        </li>
    @endforeach
</ol>
