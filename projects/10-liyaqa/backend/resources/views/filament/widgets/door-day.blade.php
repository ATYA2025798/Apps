<x-filament-widgets::widget wire:poll.30s>
    <section class="ui-stage lq-day" aria-labelledby="lq-day-title">
        <div class="ui-stage-head">
            <div>
                <h2 id="lq-day-title">{{ trans_choice('admin.door.visits', $visits) }}</h2>
                <p>@if ($now){{ __('admin.door.now', ['n' => $now['n'], 'usual' => $usual]) }} @endif{{ $denied ? trans_choice('admin.door.denied', $denied) : '' }}</p>
            </div>
            <p class="lq-key">{{ __('admin.door.key') }}</p>
        </div>
        <div class="ui-floor" wire:ignore><div class="ui-scene" data-scene></div></div>
        <script type="application/json" data-scene-state>@json(['hours' => $hours])</script>
        <div class="lq-hours" style="--hours: {{ count($hours) }}">
            @foreach ($hours as $h)
                <div data-scene-item="{{ $h['id'] }}" @if ($h['now']) data-now @endif @if ($h['ahead']) data-ahead @endif
                     title="{{ __('admin.door.hour', ['h' => sprintf('%02d:00', $h['id']), 'n' => $h['n'], 'usual' => round($h['usual'])]) }}">
                    <b>{{ $h['ahead'] ? '' : $h['n'] }}</b><small>{{ $h['id'] }}</small>
                </div>
            @endforeach
        </div>
        <script type="module" src="{{ asset('ui/scene.js') }}?v={{ filemtime(public_path('ui/scene.js')) }}"></script>
    </section>
</x-filament-widgets::widget>