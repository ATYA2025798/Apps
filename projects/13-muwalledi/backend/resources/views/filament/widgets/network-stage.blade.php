<x-filament-widgets::widget wire:poll.120s>
    <section class="mw-stage" aria-labelledby="mw-stage-title">
        <div class="mw-scene" data-mw-scene data-inset="290" wire:ignore></div>
        <script type="application/json" data-mw-scene-state>@json($scene)</script>

        <div class="mw-stage-side">
            <h2 id="mw-stage-title">{{ __('admin.network.title') }}</h2>
            <p class="mw-stage-note">{{ __('admin.network.by_schedule') }}</p>

            @if ($sources->isEmpty())
                <p class="mw-stage-note">{{ __('admin.network.empty') }}</p>
                <a class="mw-stage-link" href="{{ \App\Filament\Resources\PowerSources\PowerSourceResource::getUrl('index') }}">{{ __('admin.network.add') }}</a>
            @endif

            <div class="mw-sources">
                @foreach ($sources as $s)
                    <article class="mw-source" data-mw-source="{{ $s['id'] }}" @if ($s['on']) data-on @endif wire:key="source-{{ $s['id'] }}">
                        <h3 class="mw-source-name"><span class="mw-lamp" @if ($s['on']) data-on @endif></span>{{ $s['name'] }}</h3>
                        <p class="mw-source-state">
                            @if ($s['on'])
                                {{ __('admin.network.on_until', ['time' => $s['until']->format('H:i')]) }}
                            @elseif ($s['next'])
                                {{ $s['next']->isSameDay($today) ? __('admin.network.next_today', ['time' => $s['next']->format('H:i')]) : __('admin.network.next_day', ['day' => __('admin.days.'.$s['next']->dayOfWeek), 'time' => $s['next']->format('H:i')]) }}
                            @else
                                {{ __('admin.network.no_schedule') }}
                            @endif
                        </p>
                        @if ($s['outage'])
                            <p class="mw-source-outage">
                                {{ $s['on'] ? trans_choice('admin.network.outage_lines', $s['outage']['lines'], ['n' => $s['outage']['lines']]) : __('admin.network.outage') }}
                                {{ $s['outage']['until'] ? __('admin.network.outage_until', ['time' => $s['outage']['until']->format($s['outage']['until']->isSameDay($today) ? 'H:i' : 'm-d H:i')]) : '' }}
                            </p>
                        @endif
                        <dl>
                            <div><dt>{{ __('admin.resources.subscriber.many') }}</dt><dd>{{ number_format($s['subscribers']) }}</dd></div>
                            <div><dt>{{ __('admin.resources.line.many') }}</dt><dd>{{ count($s['lines']) }}</dd></div>
                            @if ($s['capacity_kva'])
                                <div><dt>{{ __('admin.fields.capacity_kva') }}</dt><dd><span class="mw-u">{{ $s['capacity_kva'] }} kVA</span></dd></div>
                            @endif
                        </dl>
                    </article>
                @endforeach
            </div>

            <p class="mw-stage-key">{{ __('admin.network.key') }}</p>
        </div>
        <script type="module" src="{{ asset('mw/network-scene.js') }}?v={{ filemtime(public_path('mw/network-scene.js')) }}"></script>
    </section>
</x-filament-widgets::widget>
