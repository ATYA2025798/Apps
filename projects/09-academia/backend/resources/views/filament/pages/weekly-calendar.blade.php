<x-filament-panels::page>
    @include('filament.partials.styles')
    <div class="ac-toolbar">
        <x-filament::button color="gray" wire:click="$set('offset', {{ $offset - 1 }})" icon="heroicon-o-chevron-right">{{ __('admin.calendar.prev') }}</x-filament::button>
        <x-filament::button color="gray" wire:click="$set('offset', 0)">{{ __('admin.calendar.this_week') }}</x-filament::button>
        <x-filament::button color="gray" wire:click="$set('offset', {{ $offset + 1 }})" icon="heroicon-o-chevron-left" icon-position="after">{{ __('admin.calendar.next') }}</x-filament::button>
        <span class="ac-muted" dir="ltr">{{ $start->format('Y-m-d') }} → {{ $end->format('Y-m-d') }}</span>
    </div>
    <div class="ac-week">
        @foreach ($days as $day)
            @php($list = $sessions[$day->toDateString()] ?? collect())
            <div class="ac-day {{ $day->toDateString() === $today ? 'today' : '' }}">
                <h4>{{ __('admin.weekdays.'.$day->isoWeekday()) }} <span class="ac-muted" dir="ltr">{{ $day->format('m/d') }}</span></h4>
                @forelse ($list as $s)
                    <a href="{{ \App\Filament\Resources\Groups\GroupResource::getUrl('view', ['record' => $s->group_id]) }}" class="ac-slot"
                       style="border-inline-start-color: {{ ['#3730A3', '#F59E0B', '#15803D', '#0369A1', '#B45309', '#7C3AED'][$s->group_id % 6] }}">
                        <b dir="ltr" style="text-align:start">{{ substr($s->start_time, 0, 5) }}–{{ substr($s->end_time, 0, 5) }}</b>
                        <span>{{ $s->group->course->title }}</span>
                        <div class="ac-muted">{{ $s->group->room?->name }} · {{ $s->group->trainer->name }} · {{ $s->status->label() }}</div>
                    </a>
                @empty
                    <div class="ac-muted">{{ __('admin.calendar.empty') }}</div>
                @endforelse
            </div>
        @endforeach
    </div>
</x-filament-panels::page>
