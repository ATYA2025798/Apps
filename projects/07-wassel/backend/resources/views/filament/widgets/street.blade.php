<x-filament-widgets::widget wire:poll.30s>
    <section class="ui-stage wz-road" aria-labelledby="wz-road-title">
        <div class="ui-stage-head">
            <div>
                <h2 id="wz-road-title">{{ $waiting ? trans_choice('admin.street.waiting', $waiting) : __('admin.street.none_waiting') }}</h2>
                <p>{{ $moving ? trans_choice('admin.street.moving', $moving) : __('admin.street.none_moving') }}</p>
            </div>
            @if ($board)
                <x-filament::button tag="a" :href="$board">{{ __('admin.board.title') }}</x-filament::button>
            @endif
        </div>
        <div class="ui-floor" wire:ignore><div class="ui-scene" data-scene></div></div>
        <script type="application/json" data-scene-state>@json($scene)</script>
        <div class="ui-cells" style="--cells: {{ count($stages) }}">
            @foreach ($stages as $s)
                <a class="ui-cell" href="{{ $s['url'] }}" data-scene-item="{{ $s['id'] }}" @if (! $s['count']) data-empty @endif
                    @if (in_array($s['id'], ['assigned', 'picked_up', 'on_the_way'], true)) data-moving @elseif ($s['id'] === 'failed') data-failed @endif>
                    <b>{{ $s['count'] }}</b>
                    <span>{{ $s['label'] }}</span>
                    @if ($s['note'])<small>{{ $s['note'] }}</small>@endif
                </a>
            @endforeach
        </div>
        <script type="module" src="{{ asset('ui/scene.js') }}?v={{ filemtime(public_path('ui/scene.js')) }}"></script>
    </section>
</x-filament-widgets::widget>
