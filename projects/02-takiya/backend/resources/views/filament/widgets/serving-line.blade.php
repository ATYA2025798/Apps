@php use App\Filament\Support\Fmt; @endphp
<x-filament-widgets::widget wire:poll.30s>
    <section class="ui-stage tk-line" aria-labelledby="tk-line-title" @if ($scene['hot']) data-open @endif>
        <div class="ui-stage-head">
            <div>
                <h2 id="tk-line-title">{{ $s ? implode('، ', $s['dishes']) : __('admin.stage.title') }}</h2>
                <p>{{ match (true) { ! $s => __('admin.stage.empty'), $s['open'] => __('admin.stage.open'), default => __('admin.stage.closed') } }}</p>
            </div>
            @if ($s)
                <div class="ui-switch">
                    <button type="button" wire:click="shift(-1)" @disabled(! $hasPrevious) aria-label="{{ __('admin.stage.previous') }}"><svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M7.5 4.5 13 10l-5.5 5.5"/></svg></button>
                    <span aria-live="polite">{{ $title }} <bdi class="ui-u">{{ $date }}</bdi></span>
                    <button type="button" wire:click="shift(1)" @disabled(! $hasNext) aria-label="{{ __('admin.stage.next') }}"><svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12.5 4.5 7 10l5.5 5.5"/></svg></button>
                </div>
            @endif
        </div>
        <div class="ui-floor" wire:ignore><div class="ui-scene" data-scene></div></div>
        <script type="application/json" data-scene-state>@json($scene)</script>
        @if ($s)
            <div class="ui-cells" style="--cells: {{ count($s['points']) + 1 }}">
                <a class="ui-cell" href="{{ $url }}" @if (! $s['left']) data-empty @endif>
                    <b>{{ number_format($s['left']) }}</b>
                    <span>{{ __($s['open'] ? 'admin.stage.waiting' : 'admin.stage.leftover') }}</span>
                    <small>{{ __('admin.stage.of_cooked', ['taken' => number_format($s['taken']), 'cooked' => number_format($s['cooked'])]) }}@if ($s['cost_per_portion'] !== null){{ __('admin.stage.cost', ['cost' => Fmt::money($s['cost_per_portion'], 'ILS')]) }}@endif</small>
                </a>
                @foreach ($s['points'] as $i => $p)
                    <a class="ui-cell" href="{{ $url }}" data-scene-item="{{ $i }}" wire:key="point-{{ $p['id'] }}" @if (! $p['left']) data-empty @endif>
                        <b>{{ number_format($p['left']) }}</b>
                        <span>{{ $p['name'] }}</span>
                        <small>{{ __('admin.stage.of_point', ['taken' => number_format($p['taken']), 'allocated' => number_format($p['allocated'])]) }}</small>
                    </a>
                @endforeach
            </div>
        @endif
        <script type="module" src="{{ asset('ui/scene.js') }}?v={{ filemtime(public_path('ui/scene.js')) }}"></script>
    </section>
</x-filament-widgets::widget>
