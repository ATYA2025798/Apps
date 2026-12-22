<x-filament-panels::page>
    <div wire:poll.10s class="ac-sessions">
        @forelse ($sessions as $s)
            @include('filament.partials.live-session')
        @empty
            <div class="ui-card ac-empty">{{ __('admin.live.no_sessions') }} <a class="ui-link" href="{{ \App\Filament\Pages\WeeklyCalendar::getUrl() }}">{{ __('admin.live.see_week') }}</a></div>
        @endforelse
        @if ($leftOver->isNotEmpty())
            <h2 class="ac-leftover">{{ __('admin.live.left_over') }}</h2>
            @foreach ($leftOver as $s)
                @include('filament.partials.live-session', ['showDate' => true])
            @endforeach
        @endif
    </div>
</x-filament-panels::page>
