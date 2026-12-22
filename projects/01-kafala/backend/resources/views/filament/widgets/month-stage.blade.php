@php use App\Queries\MonthJourney; @endphp
<x-filament-widgets::widget wire:poll.120s>
    <section class="ui-stage ka-journey" aria-labelledby="ka-journey-title">
        <div class="ka-journey-head">
            <div>
                <h2 id="ka-journey-title">{{ __('admin.journey.title') }}</h2>
                <p>{{ $journey['total'] ? trans_choice('admin.journey.total', $journey['total'], ['n' => $journey['total']]) : __('admin.journey.empty') }}</p>
            </div>
            <div class="ka-months">
                <button type="button" wire:click="shift(-1)" @disabled(! $hasPrevious) aria-label="{{ __('admin.journey.previous') }}"><svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M7.5 4.5 13 10l-5.5 5.5"/></svg></button>
                <span aria-live="polite">{{ $title }}</span>
                <button type="button" wire:click="shift(1)" @disabled(! $hasNext) aria-label="{{ __('admin.journey.next') }}"><svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12.5 4.5 7 10l5.5 5.5"/></svg></button>
            </div>
        </div>
        <div class="ka-desk" wire:ignore><div class="ui-scene" data-scene></div></div>
        <script type="application/json" data-scene-state>@json(['stations' => array_map(fn ($s) => $journey[$s], MonthJourney::STATIONS)])</script>
        <div class="ka-stations">
            @foreach (MonthJourney::STATIONS as $i => $s)
                <a class="ka-station" href="{{ $urls[$s] }}" data-scene-item="{{ $i }}" wire:key="station-{{ $s }}" @if (! $journey[$s]) data-empty @endif @if ($s === 'watched') data-seen @endif>
                    <b>{{ $journey[$s] }}</b>
                    <span>{{ __('admin.journey.'.$s) }}</span>
                    <small>{{ $s === 'deliver' && $journey['rejected'] ? trans_choice('admin.journey.rejected', $journey['rejected'], ['n' => $journey['rejected']]) : __('admin.journey.'.$s.'_hint') }}</small>
                </a>
            @endforeach
        </div>
        <script type="module" src="{{ asset('ui/scene.js') }}?v={{ filemtime(public_path('ui/scene.js')) }}"></script>
    </section>
</x-filament-widgets::widget>