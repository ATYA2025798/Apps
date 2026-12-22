<x-filament-panels::page>
    <div wire:poll.10s class="ac-sessions">
        @forelse ($sessions as $s)
            @php($status = $s->status->value)
            <article class="ui-card ac-session" data-status="{{ $status }}" wire:key="s-{{ $s->id }}">
                <p class="ac-time"><bdi dir="ltr">{{ substr($s->start_time, 0, 5) }}</bdi><small><bdi dir="ltr">{{ substr($s->end_time, 0, 5) }}</bdi></small></p>
                <div>
                    <h2>{{ $s->group->course->title }}</h2>
                    <p>{{ collect([$s->group->room?->name, $s->group->trainer->name, $s->topic])->filter()->implode('، ') }}</p>
                </div>
                <div class="ac-arrived">
                    @if ($status === 'scheduled')
                        <p>{{ __('admin.live.waiting', ['n' => $s->group->attending_enrollments_count]) }}</p>
                    @elseif ($status !== 'cancelled')
                        <p><b>{{ $s->present_count }}</b> {{ __('admin.live.of_enrolled', ['n' => $s->group->attending_enrollments_count]) }}</p>
                    @endif
                    @include('filament.partials.seats', ['filled' => $s->present_count, 'all' => $s->group->attending_enrollments_count])
                </div>
                <div class="ac-do">
                    @if ($status !== 'scheduled')<span class="ac-state">{{ $s->status->label() }}</span>@endif
                    @can('run', $s)
                        @if ($status === 'scheduled')
                            <x-filament::button wire:click="open({{ $s->id }})">{{ __('admin.actions.open') }}</x-filament::button>
                        @elseif ($status === 'open')
                            <x-filament::button tag="a" :href="route('live.show', $s)" target="_blank" icon="heroicon-o-qr-code">{{ __('admin.live.fullscreen') }}</x-filament::button>
                        @endif
                    @endcan
                    @if (in_array($status, ['open', 'closed']))
                        <x-filament::button tag="a" :href="\App\Filament\Pages\SessionAttendance::getUrl(['session' => $s->id])" color="gray">{{ __('admin.live.roster') }}</x-filament::button>
                    @endif
                    @can('run', $s)
                        @if ($status === 'open')
                            <x-filament::button wire:click="close({{ $s->id }})" wire:confirm="{{ __('admin.live.close_confirm') }}" color="gray">{{ __('admin.actions.close') }}</x-filament::button>
                        @endif
                    @endcan
                </div>
            </article>
        @empty
            <div class="ui-card ac-empty">{{ __('admin.live.no_sessions') }} <a class="ui-link" href="{{ \App\Filament\Pages\WeeklyCalendar::getUrl() }}">{{ __('admin.live.see_week') }}</a></div>
        @endforelse
    </div>
</x-filament-panels::page>
