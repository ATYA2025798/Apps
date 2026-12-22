<x-filament-widgets::widget wire:poll.15s>
    <section class="ui-stage ac-halls" aria-labelledby="ac-halls-title">
        <div class="ui-stage-head">
            <div>
                <h2 id="ac-halls-title">{{ trans_choice('admin.halls.sessions', $total) }}</h2>
                <p>{{ $open ? trans_choice('admin.halls.open', $open).' '.trans_choice('admin.halls.present', $present) : __('admin.halls.none_open') }}</p>
            </div>
            <x-filament::button tag="a" :href="$live">{{ __('admin.live.title') }}</x-filament::button>
        </div>
        <div class="ui-floor" wire:ignore><div class="ui-scene" data-scene></div></div>
        <script type="application/json" data-scene-state>@json($scene)</script>
        <div class="ui-cells" style="--cells: {{ max(1, $halls->count()) }}">
            @foreach ($halls as $h)
                @php($s = $h['session'])
                <{{ $h['url'] ? 'a href='.$h['url'] : 'div' }} class="ui-cell" data-scene-item="{{ $h['id'] }}" data-status="{{ $h['status'] ?? 'none' }}" @if (! $s) data-empty @endif>
                    <em>{{ $h['name'] }}</em>
                    @if (! $s)
                        <b>{{ __('admin.halls.free') }}</b>
                        <small>{{ trans_choice('admin.halls.seats', $h['capacity']) }}</small>
                    @else
                        <b>
                            @if ($h['status'] === 'scheduled')<bdi dir="ltr">{{ substr($s->start_time, 0, 5) }}</bdi>
                            @else{{ __('admin.halls.of', ['present' => $s->present_count, 'all' => $s->group->attending_count]) }}@endif
                        </b>
                        <span>{{ $s->group->course->title }}</span>
                        <small>{{ __('admin.halls.note.'.$h['status'], ['time' => substr($s->end_time, 0, 5), 'trainer' => $s->group->trainer->name, 'n' => $s->group->attending_count]) }}@if ($h['more']) {{ trans_choice('admin.halls.more', $h['more']) }}@endif</small>
                    @endif
                </{{ $h['url'] ? 'a' : 'div' }}>
            @endforeach
        </div>
        <script type="module" src="{{ asset('ui/scene.js') }}?v={{ filemtime(public_path('ui/scene.js')) }}"></script>
    </section>
</x-filament-widgets::widget>
