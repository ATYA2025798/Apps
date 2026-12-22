<x-filament-widgets::widget wire:poll.15s>
    <section class="ui-stage ey-hall" aria-labelledby="ey-hall-title">
        <div class="ui-stage-head">
            <div>
                <h2 id="ey-hall-title">{{ __('admin.stage.title') }}</h2>
                <p>{{ $doors ? __('admin.stage.hint') : __('admin.stage.no_doctors') }}</p>
            </div>
        </div>
        <div class="ui-floor" wire:ignore><div class="ui-scene" data-scene></div></div>
        <script type="application/json" data-scene-state>@json($scene)</script>
        <div class="ui-cells" style="--cells: {{ max(1, count($doors)) }}">
            @foreach ($doors as $d)
                <a class="ui-cell" href="{{ $board }}" data-scene-item="{{ $d['id'] }}" @if ($d['status'] === 'called') data-called @endif>
                    <b>{{ $d['name'] }}</b>
                    <span>{{ match ($d['status']) {
                        'called' => __('admin.stage.called', ['number' => $d['number']]),
                        'serving' => __('admin.stage.serving', ['number' => $d['number']]),
                        default => __('admin.stage.nobody_in'),
                    } }}</span>
                    <small>{{ trans_choice('admin.stage.waiting', count($d['waiting'])) }}@if ($d['eta']){{ __('admin.stage.last_in', ['time' => trans_choice('admin.stage.minutes', $d['eta'])]) }}@endif</small>
                </a>
            @endforeach
        </div>
        <script type="module" src="{{ asset('ui/scene.js') }}?v={{ filemtime(public_path('ui/scene.js')) }}"></script>
    </section>
</x-filament-widgets::widget>
