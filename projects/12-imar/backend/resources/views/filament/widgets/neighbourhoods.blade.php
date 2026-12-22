<x-filament-widgets::widget>
    <section class="ui-stage im-model" aria-labelledby="im-model-title">
        <div class="ui-stage-head">
            <div>
                <h2 id="im-model-title">{{ trans_choice('admin.model.title', $lit) }}</h2>
                <p>
                    @if ($lit){{ __('admin.model.people', ['count' => $people]) }} <a href="{{ $litUrl }}">{{ __('admin.model.open') }}</a>@endif
                </p>
            </div>
            <div class="im-key" aria-hidden="true">
                <span data-is="waiting"><i></i>{{ __('admin.stuff.waiting') }}</span>
                <span data-is="building"><i></i>{{ __('admin.stuff.building') }}</span>
                <span data-is="done"><i></i>{{ __('admin.stuff.done') }}</span>
                <span data-is="lit"><i></i>{{ __('admin.model.key_lit') }}</span>
            </div>
        </div>
        <div class="ui-floor" wire:ignore><div class="ui-scene" data-scene></div></div>
        <script type="application/json" data-scene-state>@json($state)</script>
        <div class="im-plots" style="--plots: {{ max(1, count($areas)) }}">
            @foreach ($areas as $a)
                <a href="{{ $areaUrl($a) }}" data-scene-item="{{ $a['id'] }}" title="{{ $a['governorate'] }}، {{ $a['name'] }}: {{ trans_choice('admin.model.homes', $a['lit']) }}">
                    <strong>{{ $a['name'] }}</strong>
                    <b @if (! $a['lit']) data-none @endif>{{ $a['lit'] }}</b>
                    <small>{{ __('admin.model.done', ['n' => $a['done'], 'of' => $a['homes']]) }}</small>
                </a>
            @endforeach
        </div>
        <script type="module" src="{{ asset('ui/scene.js') }}?v={{ filemtime(public_path('ui/scene.js')) }}"></script>
    </section>
</x-filament-widgets::widget>
