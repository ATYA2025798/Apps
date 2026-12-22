<x-filament-panels::page>
    <div wire:poll.5s class="ey-board">
        @forelse ($columns as $col)
            @php($s = $col['snapshot'])
            @php($cur = $s->current)
            @php($called = $cur?->status->value === 'called')
            <section class="ey-door" wire:key="doc-{{ $col['doctor']->id }}" aria-labelledby="doc-{{ $col['doctor']->id }}">
                <header>
                    <h2 id="doc-{{ $col['doctor']->id }}">{{ $col['doctor']->displayName() }}</h2>
                    <p>{{ collect([$col['doctor']->specialty, $col['doctor']->room ? __('admin.queue.room', ['room' => $col['doctor']->room]) : null, __('admin.queue.avg', ['time' => trans_choice('admin.stage.minutes', $s->avgVisitMinutes)])])->filter()->join('، ') }}</p>
                    <div class="ey-sign" @if ($called) data-called @endif aria-live="polite">
                        <b>{{ $cur?->number }}</b>
                        <div>
                            @if ($cur)
                                <small>{{ $called ? __('admin.queue.called') : __('admin.queue.inside') }}</small>
                                <strong>{{ $cur->patient?->name ?? $cur->kind->label() }}</strong>
                            @else
                                <small>{{ __('admin.stage.nobody_in') }}</small>
                            @endif
                        </div>
                    </div>
                </header>
                <div class="ey-do">
                    @if ($called)
                        <x-filament::button wire:click="ticket('start', {{ $cur->id }})">{{ __('admin.actions.start') }}</x-filament::button>
                        <x-filament::button color="gray" wire:click="ticket('recall', {{ $cur->id }})">{{ __('admin.actions.recall') }}</x-filament::button>
                        <x-filament::button color="gray" wire:click="ticket('skip', {{ $cur->id }})">{{ __('admin.actions.skip') }}</x-filament::button>
                    @else
                        <x-filament::button wire:click="callNext({{ $col['doctor']->id }})" :disabled="$s->waiting === []">
                            {{ $s->waiting === [] ? __('admin.actions.nobody') : __('admin.actions.call_number', ['number' => $s->waiting[0]->number]) }}
                        </x-filament::button>
                        @if ($cur)
                            <x-filament::button color="gray" wire:click="ticket('finish', {{ $cur->id }})">{{ __('admin.actions.finish') }}</x-filament::button>
                        @endif
                    @endif
                </div>

                <h3><span>{{ __('admin.queue.waiting') }}</span><b>{{ count($s->waiting) }}</b></h3>
                @if ($s->waiting === [])
                    <p class="ey-none">{{ __('admin.queue.empty') }}</p>
                @endif
                <ol class="ey-list">
                    @foreach ($s->waiting as $t)
                        <li wire:key="t-{{ $t->id }}">
                            <b>{{ $t->number }}</b>
                            <div>
                                <strong>{{ $t->patient?->name ?? $t->kind->label() }}</strong>
                                <small>
                                    {{ $t->appointment ? __('admin.queue.appointment_at', ['time' => $t->appointment->time]) : __('admin.queue.walk_in_at', ['time' => $t->checked_in_at->setTimezone('Asia/Gaza')->format('H:i')]) }}@if (in_array($t->id, $col['late'], true))، <em>{{ __('admin.queue.late') }}</em>@endif
                                    @if ($t->promoted_at)، <i>{{ __('admin.queue.promoted') }}</i>@endif
                                </small>
                                <small>{{ __('admin.queue.eta', ['time' => trans_choice('admin.stage.minutes', $s->etaMinutes($t))]) }}</small>
                            </div>
                            @if ($canFront)
                                <div class="ey-tools">
                                    @if (! $loop->first)
                                        <x-filament::icon-button icon="heroicon-o-arrow-up" color="gray" :label="__('admin.actions.promote')" :tooltip="__('admin.actions.promote')" wire:click="ticket('promote', {{ $t->id }})" />
                                    @endif
                                    <x-filament::icon-button icon="heroicon-o-user-minus" color="gray" :label="__('admin.actions.skip')" :tooltip="__('admin.actions.skip')" wire:click="ticket('skip', {{ $t->id }})" />
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ol>

                @if ($col['skipped']->isNotEmpty())
                    <h3><span>{{ __('admin.queue.skipped') }}</span><b>{{ $col['skipped']->count() }}</b></h3>
                    <ul class="ey-list">
                        @foreach ($col['skipped'] as $t)
                            <li wire:key="s-{{ $t->id }}">
                                <b>{{ $t->number }}</b>
                                <strong>{{ $t->patient?->name ?? $t->kind->label() }}</strong>
                                <x-filament::button size="xs" color="gray" wire:click="ticket('restore', {{ $t->id }})">{{ __('admin.actions.restore') }}</x-filament::button>
                            </li>
                        @endforeach
                    </ul>
                @endif

                <p class="ey-done">{{ $s->doneCount() ? __('admin.queue.done_count', ['count' => $s->doneCount()]) : __('admin.queue.done_none') }}@foreach ($col['done'] as $t)<b>{{ $t->number }}</b>@endforeach</p>
            </section>
        @empty
            <x-filament::section>{{ __('admin.stage.no_doctors') }}</x-filament::section>
        @endforelse
    </div>
</x-filament-panels::page>
