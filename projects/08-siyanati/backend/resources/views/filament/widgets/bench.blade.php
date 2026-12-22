<x-filament-widgets::widget wire:poll.30s>
    <section class="ui-stage sy-bench" aria-labelledby="sy-bench-title">
        <div class="ui-stage-head">
            <div>
                <h2 id="sy-bench-title">{{ trans_choice('admin.bench.total', $total) }}</h2>
                <p>{{ trans_choice('admin.bench.late', $late) }}</p>
            </div>
            <x-filament::button tag="a" :href="$intake">{{ __('admin.wizard.title') }}</x-filament::button>
        </div>
        <div class="ui-floor" wire:ignore><div class="ui-scene" data-scene></div></div>
        <script type="application/json" data-scene-state>@json($scene)</script>
        <div class="ui-cells" style="--cells: {{ count($stages) }}">
            @foreach ($stages as $s)
                <a class="ui-cell" href="{{ $s['url'] }}" data-scene-item="{{ $s['id'] }}" @if (! $s['count']) data-empty @endif @if ($s['id'] === 'done') data-lit @endif>
                    <b>{{ $s['count'] }}</b>
                    <span>{{ $s['label'] }}</span>
                    @if ($s['note'])<small>{{ $s['note'] }}</small>@endif
                </a>
            @endforeach
        </div>
        <script type="module" src="{{ asset('ui/scene.js') }}?v={{ filemtime(public_path('ui/scene.js')) }}"></script>
    </section>
</x-filament-widgets::widget>
