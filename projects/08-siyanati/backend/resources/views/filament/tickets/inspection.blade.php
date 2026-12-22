{{-- The intake check drawn on the device: what was broken when it came in is marked where it is. --}}
@php($s = fn (string $k) => $check[$k] ?? 'not_checked')
<div class="sy-check">
    @if ($drawn)
        <svg viewBox="0 0 290 250" aria-hidden="true">
            <g>
                <rect class="case" x="16" y="8" width="112" height="234" rx="17" />
                <rect class="p {{ $s('screen') }}" x="22" y="14" width="100" height="222" rx="12" />
                @if ($s('screen') === 'damaged')<path class="crack" d="M100 48 76 66 40 60M76 66 70 104 34 128M70 104 98 140 120 134M98 140 92 186M100 48 122 78M100 48 92 16" />@endif
                <circle class="p {{ $s('touch') }}" cx="72" cy="176" r="15" /><circle class="p {{ $s('touch') }}" cx="72" cy="176" r="6" />
                <rect class="p {{ $s('speaker') }}" x="56" y="21" width="32" height="6" rx="3" />
                <rect class="p {{ $s('charging') }}" x="59" y="236" width="26" height="8" rx="3" />
                <circle class="p {{ $s('microphone') }}" cx="99" cy="240" r="4" />
                <rect class="p {{ $s('buttons') }}" x="126" y="66" width="6" height="22" rx="2" /><rect class="p {{ $s('buttons') }}" x="126" y="96" width="6" height="34" rx="2" />
            </g>
            <g>
                <rect class="p {{ $s('back') }}" x="162" y="8" width="112" height="234" rx="17" />
                <rect class="case" x="172" y="18" width="44" height="64" rx="11" />
                <circle class="p {{ $s('camera') }}" cx="194" cy="36" r="11" /><circle class="p {{ $s('camera') }}" cx="194" cy="64" r="11" />
            </g>
        </svg>
    @endif
    <ul>
        @foreach (\App\Enums\CheckResult::ITEMS as $item)
            <li class="{{ $s($item) }}"><span>{{ __('enums.check_item.'.$item) }}</span><b>{{ \App\Enums\CheckResult::from($s($item))->label() }}</b></li>
        @endforeach
    </ul>
</div>
