<x-filament-panels::page>
    @include('filament.partials.styles')
    <div wire:poll.10s class="ac-grid">
        @forelse ($sessions as $s)
            <x-filament::section wire:key="s-{{ $s->id }}">
                <x-slot name="heading">{{ $s->group->course->title }}</x-slot>
                <x-slot name="description">{{ $s->group->code }} · {{ substr($s->start_time, 0, 5) }}–{{ substr($s->end_time, 0, 5) }} · {{ $s->group->room?->name }}</x-slot>
                <div class="ac-row">
                    <div>
                        <x-filament::badge :color="$s->status->color()">{{ $s->status->label() }}</x-filament::badge>
                        <div class="ac-muted" style="margin-top:.5rem">{{ $s->group->trainer->name }} · {{ $s->topic }}</div>
                    </div>
                    <div>
                        <div class="ac-big">{{ $s->present_count }}</div>
                        <div class="ac-muted">{{ __('admin.live.present') }}</div>
                    </div>
                </div>
                <div class="ac-actions">
                    @can('run', $s)
                        @if ($s->status->value === 'scheduled')
                            <x-filament::button wire:click="open({{ $s->id }})" icon="heroicon-o-play" color="success">{{ __('admin.actions.open') }}</x-filament::button>
                        @elseif ($s->status->value === 'open')
                            <x-filament::button tag="a" :href="route('live.show', $s)" target="_blank" icon="heroicon-o-qr-code">{{ __('admin.live.fullscreen') }}</x-filament::button>
                            <x-filament::button wire:click="close({{ $s->id }})" wire:confirm="{{ __('admin.actions.close') }}؟" icon="heroicon-o-stop" color="danger" outlined>{{ __('admin.actions.close') }}</x-filament::button>
                        @endif
                    @endcan
                    @if (in_array($s->status->value, ['open', 'closed']))
                        <x-filament::button tag="a" :href="\App\Filament\Pages\SessionAttendance::getUrl(['session' => $s->id])" color="gray" icon="heroicon-o-clipboard-document-check">{{ __('admin.actions.attendance') }}</x-filament::button>
                    @endif
                </div>
            </x-filament::section>
        @empty
            <x-filament::section><div class="ac-muted">{{ __('admin.live.no_sessions') }}</div></x-filament::section>
        @endforelse
    </div>
</x-filament-panels::page>
