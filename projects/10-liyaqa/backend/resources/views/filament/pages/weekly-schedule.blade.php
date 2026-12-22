<x-filament-panels::page>
    <div class="lq-tools">
        <div>
            <x-filament::button color="gray" wire:click="shiftWeek(-1)">{{ __('admin.actions.prev_week') }}</x-filament::button>
            <x-filament::button color="gray" wire:click="shiftWeek(0)" :disabled="$this->weekOffset === 0">{{ __('admin.actions.this_week') }}</x-filament::button>
            <x-filament::button color="gray" wire:click="shiftWeek(1)">{{ __('admin.actions.next_week') }}</x-filament::button>
            <p>{{ __('admin.schedule.range', ['from' => $days->first()->format('j/n'), 'to' => $days->last()->format('j/n/Y')]) }}</p>
        </div>
        <div class="lq-pick" role="group" aria-label="{{ __('admin.fields.section') }}">
            <button type="button" aria-pressed="{{ $this->sectionId ? 'false' : 'true' }}" wire:click="$set('sectionId', null)">{{ __('admin.schedule.all') }}</button>
            @foreach ($sections as $sec)
                <button type="button" aria-pressed="{{ $this->sectionId === $sec->id ? 'true' : 'false' }}" wire:click="$set('sectionId', {{ $sec->id }})">{{ $sec->name }}</button>
            @endforeach
        </div>
    </div>

    <div class="ui-card lq-week">
        @foreach ($days as $day)
            @php($date = $day->toDateString())
            <section @if ($date === $today) data-today @endif wire:key="d-{{ $date }}">
                <h2>{{ __('enums.weekday.'.$day->dayOfWeek) }} <small>{{ $day->format('j/n') }}</small></h2>
                @forelse ($sessions->get($date, collect()) as $s)
                    <article class="lq-slot" wire:key="s-{{ $s->id }}" @if ($s->is_cancelled) data-off @endif @if ($s->starts_at->isPast()) data-past @endif>
                        <time>{{ \App\Support\Clock::local($s->starts_at)->format('H:i') }}</time>
                        <strong>{{ $s->gymClass->name }}</strong>
                        <span>{{ $s->gymClass->trainer?->user?->name }}</span>
                        <span>{{ $s->gymClass->section?->name }}</span>
                        @if ($s->is_cancelled)
                            <span>{{ __('admin.fields.is_cancelled') }}</span>
                        @else
                            <span class="lq-seats"><i style="inline-size: {{ min(100, $s->booked_count * 100 / max(1, $s->capacity)) }}%"></i></span>
                            <span @if ($s->booked_count >= $s->capacity) data-full @endif>{{ __($s->booked_count >= $s->capacity ? 'admin.widgets.full' : 'admin.widgets.seats', ['taken' => $s->booked_count, 'all' => $s->capacity]) }}</span>
                        @endif
                        @if ($s->starts_at->isFuture())
                            <button type="button" wire:click="toggleCancelled({{ $s->id }})" wire:confirm="{{ $s->is_cancelled ? __('admin.actions.restore_session_ask') : __('admin.actions.cancel_session_ask') }}">
                                {{ $s->is_cancelled ? __('admin.actions.restore_session') : __('admin.actions.cancel_session') }}
                            </button>
                        @endif
                    </article>
                @empty
                    <p class="lq-none">{{ __('admin.schedule.none') }}</p>
                @endforelse
            </section>
        @endforeach
    </div>
</x-filament-panels::page>