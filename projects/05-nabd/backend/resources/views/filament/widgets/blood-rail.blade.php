<x-filament-widgets::widget wire:poll.30s>
    <section class="ui-stage nb-rail" aria-labelledby="nb-rail-title">
        <div class="ui-stage-head">
            <div>
                <h2 id="nb-rail-title">{{ __('admin.stage.title') }}</h2>
                <p>{{ $any ? __('admin.stage.hint') : __('admin.stage.nothing_open') }}</p>
            </div>
        </div>
        <div class="ui-floor" wire:ignore><div class="ui-scene" data-scene></div></div>
        <script type="application/json" data-scene-state>@json($scene)</script>
        <div class="ui-cells" style="--cells: {{ count($groups) }}">
            @foreach ($groups as $g)
                <a class="ui-cell" href="{{ $g['url'] }}" data-scene-item="{{ $g['type'] }}" @if (! $g['requests']) data-empty @endif>
                    <b>{{ $g['type'] }}</b>
                    <span>{{ $g['requests'] ? __('admin.stage.missing', ['m' => $g['missing'], 'n' => $g['needed']]) : __('admin.stage.none') }}</span>
                    @if ($g['requests'])
                        <small>{{ trans_choice('admin.stage.requests', $g['requests']) }}@if ($g['critical']){{ __('admin.stage.comma') }}<em>{{ trans_choice('admin.stage.critical', $g['critical']) }}</em>@endif</small>
                    @endif
                </a>
            @endforeach
        </div>
        <script type="module" src="{{ asset('ui/scene.js') }}?v={{ filemtime(public_path('ui/scene.js')) }}"></script>
    </section>
</x-filament-widgets::widget>