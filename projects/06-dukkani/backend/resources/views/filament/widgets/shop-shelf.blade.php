<x-filament-widgets::widget wire:poll.60s>
    <section class="ui-stage dk-shelf" aria-labelledby="dk-shelf-title">
        <div class="ui-stage-head">
            <div>
                <h2 id="dk-shelf-title">{{ $low ? trans_choice('admin.stage.low', $low) : __('admin.stage.full') }}</h2>
                <p>{{ $bays ? __('admin.stage.hint') : __('admin.stage.empty') }}</p>
            </div>
        </div>
        <div class="ui-floor" wire:ignore><div class="ui-scene" data-scene></div></div>
        <script type="application/json" data-scene-state>@json($scene)</script>
        <div class="ui-cells" style="--cells: {{ max(1, count($bays)) }}">
            @foreach ($bays as $b)
                <a class="ui-cell" href="{{ $b['url'] }}" data-scene-item="{{ $b['id'] }}">
                    <b>{{ $b['name'] }}</b>
                    <span>{{ trans_choice('admin.stage.products', $b['total']) }}</span>
                    @if ($b['low'])
                        <em>{{ trans_choice('admin.stage.running_out', $b['low']) }}</em>
                    @endif
                </a>
            @endforeach
        </div>
        <script type="module" src="{{ asset('ui/scene.js') }}?v={{ filemtime(public_path('ui/scene.js')) }}"></script>
    </section>
</x-filament-widgets::widget>