<x-filament-panels::page>
    <div class="ac-tools">
        <x-filament::button color="gray" wire:click="$set('offset', {{ $offset - 1 }})">{{ __('admin.calendar.prev') }}</x-filament::button>
        <x-filament::button color="gray" wire:click="$set('offset', 0)" :disabled="$offset === 0">{{ __('admin.calendar.this_week') }}</x-filament::button>
        <x-filament::button color="gray" wire:click="$set('offset', {{ $offset + 1 }})">{{ __('admin.calendar.next') }}</x-filament::button>
        <p>{{ __('admin.calendar.range', ['from' => $start->format('j/n'), 'to' => $end->format('j/n/Y')]) }}</p>
    </div>
    <div class="ui-card ac-week" style="--hours: {{ $to - $from }}">
        <div class="ac-hours" aria-hidden="true">@for ($h = $from; $h < $to; $h++)<span>{{ sprintf('%02d:00', $h) }}</span>@endfor</div>
        @foreach ($days as $day)
            <section class="ac-day" @if ($day['today']) data-today @endif>
                <h2>{{ $day['name'] }} <small>{{ $day['date'] }}</small></h2>
                <div class="ac-track">
                    @if ($day['now'] !== null)<hr style="top: {{ $day['now'] }}%">@endif
                    @forelse ($day['slots'] as $slot)
                        @php($s = $slot['session'])
                        <a href="{{ \App\Filament\Resources\Groups\GroupResource::getUrl('view', ['record' => $s->group_id]) }}" data-status="{{ $s->status->value === 'scheduled' && $s->date->toDateString() < \App\Support\Clock::today() ? 'missed' : $s->status->value }}"
                           style="top: {{ $slot['top'] }}%; height: {{ $slot['height'] }}%; inset-inline-start: {{ $slot['lane'] * 100 / $slot['lanes'] }}%; inline-size: {{ 100 / $slot['lanes'] }}%"
                           title="{{ collect([$s->group->course->title, $s->group->room?->name, $s->group->trainer->name, $s->status->label()])->filter()->implode('، ') }}">
                            <bdi dir="ltr">{{ substr($s->start_time, 0, 5) }}–{{ substr($s->end_time, 0, 5) }}</bdi>
                            <strong>{{ $s->group->course->title }}</strong>
                            <span>{{ $s->group->room?->name }}</span>
                        </a>
                    @empty
                        <p>{{ __('admin.calendar.empty') }}</p>
                    @endforelse
                </div>
            </section>
        @endforeach
    </div>
    <p class="ac-legend"><span data-status="closed">{{ __('admin.calendar.held') }}</span><span data-status="open">{{ __('admin.calendar.open') }}</span><span data-status="scheduled">{{ __('admin.calendar.ahead') }}</span><span data-status="missed">{{ __('admin.calendar.missed') }}</span></p>
</x-filament-panels::page>
