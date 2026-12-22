@use('App\Filament\Support\Fmt')
<x-filament-widgets::widget>
    <section class="ui-stage dw-blister" aria-labelledby="dw-blister-title">
        <div class="ui-stage-head">
            <div>
                <h2 id="dw-blister-title">{{ $soon['n'] ? __('admin.calendar.title', ['cost' => Fmt::whole($soon['cost'])]) : __('admin.calendar.clear') }}</h2>
                <p>
                    @if ($soon['n'])<a href="{{ $soonUrl }}">{{ trans_choice('admin.calendar.batches', $soon['n']) }}</a>{{ __('admin.calendar.advice') }}@endif
                    @if ($expired)<a href="{{ $expiredUrl }}">{{ trans_choice('admin.calendar.expired', $expired) }}</a>@endif
                </p>
            </div>
            <div class="dw-key" aria-hidden="true">
                {{ __('admin.calendar.unit') }}
                <span data-soon><i></i>{{ __('admin.calendar.key_soon') }}</span>
                <span><i></i>{{ __('admin.calendar.key_later') }}</span>
            </div>
        </div>
        <div class="ui-floor" wire:ignore><div class="ui-scene" data-scene></div></div>
        <script type="application/json" data-scene-state>@json(['days' => $days])</script>
        <div class="dw-weeks">
            @foreach ($weeks as $w)
                <a href="{{ $weekUrl($w) }}" data-scene-item="{{ $w['id'] }}"
                   title="{{ __('admin.calendar.week', ['from' => $w['from'], 'to' => $w['to']]) }}: {{ trans_choice('admin.calendar.batches', $w['n']) }}">
                    <small>{{ $w['id'] ? \Carbon\Carbon::parse($w['from'])->format('j/n') : __('admin.calendar.today') }}</small>
                    <b>{{ $w['n'] ? number_format(round($w['cost'] / 100)) : '' }}</b>
                </a>
            @endforeach
        </div>
        <script type="module" src="{{ asset('ui/scene.js') }}?v={{ filemtime(public_path('ui/scene.js')) }}"></script>
    </section>
</x-filament-widgets::widget>
