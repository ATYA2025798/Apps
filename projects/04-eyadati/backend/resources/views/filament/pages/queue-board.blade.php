<x-filament-panels::page>
    <div wire:poll.5s class="eq-board">
        <style>
            .eq-board .cols { display:grid; gap:1rem; grid-template-columns:repeat(auto-fit, minmax(300px, 1fr)); }
            .eq-col { border-radius:.9rem; background:var(--color-white, #fff); box-shadow:0 1px 3px rgba(0,0,0,.08); padding:1rem; display:flex; flex-direction:column; gap:.75rem; }
            .dark .eq-col { background:rgb(255 255 255 / .04); }
            .eq-col h3 { font-weight:700; font-size:1.1rem; margin:0; }
            .eq-meta { font-size:.8rem; opacity:.75; }
            .eq-current { border-radius:.75rem; padding:.9rem; text-align:center; background:rgb(3 105 161 / .08); }
            .eq-current.called { background:rgb(194 65 12 / .1); }
            .eq-num { font-size:3.25rem; line-height:1; font-weight:700; font-variant-numeric:tabular-nums; }
            .eq-row { display:flex; align-items:center; gap:.5rem; padding:.45rem .5rem; border-radius:.5rem; border:1px solid rgb(100 116 139 / .2); }
            .eq-row .n { font-weight:700; min-width:2.2rem; text-align:center; font-size:1.15rem; }
            .eq-row .who { flex:1; min-width:0; font-size:.85rem; }
            .eq-row .who small { display:block; opacity:.7; }
            .eq-tag { font-size:.7rem; padding:.05rem .4rem; border-radius:99px; background:rgb(100 116 139 / .15); }
            .eq-tag.walk { background:rgb(180 83 9 / .15); color:#92400E; }
            .eq-tag.late { background:rgb(185 28 28 / .12); color:#991B1B; }
            .eq-tag.up { background:rgb(20 184 166 / .18); color:#115E59; }
            .eq-section { font-size:.8rem; font-weight:600; opacity:.8; margin-top:.25rem; }
            .eq-actions { display:flex; gap:.4rem; flex-wrap:wrap; justify-content:center; margin-top:.5rem; }
        </style>

        <p class="eq-meta">{{ __('admin.queue.auto_refresh') }}</p>

        <div class="cols">
            @forelse ($columns as $col)
                @php($s = $col['snapshot'])
                @php($cur = $s->current)
                <section class="eq-col" wire:key="doc-{{ $col['doctor']->id }}">
                    <div>
                        <h3>{{ $col['doctor']->displayName() }}</h3>
                        <div class="eq-meta">{{ $col['doctor']->specialty }} · {{ __('admin.fields.room') }} {{ $col['doctor']->room }} · {{ __('admin.queue.avg', ['minutes' => $s->avgVisitMinutes]) }}</div>
                    </div>

                    {{-- Current --}}
                    <div class="eq-current {{ $cur?->status->value === 'called' ? 'called' : '' }}">
                        <div class="eq-section">{{ __('admin.queue.current') }}</div>
                        @if ($cur)
                            <div class="eq-num">{{ $cur->number }}</div>
                            <x-filament::badge :color="$cur->status->color()">{{ $cur->status->label() }}</x-filament::badge>
                            <div class="eq-meta">{{ $cur->patient?->name ?? $cur->kind->label() }}</div>
                            <div class="eq-actions">
                                @if ($cur->status->value === 'called')
                                    <x-filament::button size="sm" wire:click="ticket('start', {{ $cur->id }})" icon="heroicon-o-play">{{ __('admin.actions.start') }}</x-filament::button>
                                    <x-filament::button size="sm" color="warning" wire:click="ticket('recall', {{ $cur->id }})" icon="heroicon-o-speaker-wave">{{ __('admin.actions.recall') }}</x-filament::button>
                                    <x-filament::button size="sm" color="danger" wire:click="ticket('skip', {{ $cur->id }})" icon="heroicon-o-user-minus">{{ __('admin.actions.skip') }}</x-filament::button>
                                @else
                                    <x-filament::button size="sm" color="gray" wire:click="ticket('finish', {{ $cur->id }})" icon="heroicon-o-check">{{ __('admin.actions.finish') }}</x-filament::button>
                                @endif
                            </div>
                        @else
                            <div class="eq-meta" style="padding:.75rem 0">{{ __('admin.queue.empty') }}</div>
                        @endif
                    </div>

                    <x-filament::button size="xl" wire:click="callNext({{ $col['doctor']->id }})" icon="heroicon-o-forward"
                        :disabled="$cur?->status->value === 'called'">
                        {{ __('admin.actions.call_next') }}
                    </x-filament::button>

                    {{-- Waiting, in serving order --}}
                    <div class="eq-section">{{ __('admin.queue.waiting') }} ({{ count($s->waiting) }})</div>
                    @forelse ($s->waiting as $t)
                        <div class="eq-row" wire:key="t-{{ $t->id }}">
                            <span class="n">{{ $t->number }}</span>
                            <div class="who">
                                {{ $t->patient?->name ?? '—' }}
                                <small>
                                    @if ($t->appointment) {{ __('admin.queue.appointment_at', ['time' => $t->appointment->time]) }} · @endif
                                    {{ __('admin.queue.arrived', ['time' => $t->checked_in_at->setTimezone('Asia/Gaza')->format('H:i')]) }}
                                    · {{ __('admin.queue.eta', ['minutes' => $s->etaMinutes($t)]) }}
                                </small>
                            </div>
                            @if ($t->promoted_at)<span class="eq-tag up">{{ __('admin.queue.promoted') }}</span>@endif
                            @if (in_array($t->id, $col['late'], true))<span class="eq-tag late">{{ __('admin.queue.late') }}</span>@endif
                            <span class="eq-tag {{ $t->kind->value === 'walk_in' ? 'walk' : '' }}">{{ $t->kind->label() }}</span>
                            @if ($canFront && ! $loop->first)
                                <x-filament::icon-button icon="heroicon-o-arrow-up-circle" :label="__('admin.actions.promote')" :tooltip="__('admin.actions.promote')" wire:click="ticket('promote', {{ $t->id }})" />
                            @endif
                            @if ($canFront)
                                <x-filament::icon-button icon="heroicon-o-user-minus" color="danger" :label="__('admin.actions.skip')" :tooltip="__('admin.actions.skip')" wire:click="ticket('skip', {{ $t->id }})" />
                            @endif
                        </div>
                    @empty
                        <div class="eq-meta">{{ __('admin.queue.empty') }}</div>
                    @endforelse

                    @if ($col['skipped']->isNotEmpty())
                        <div class="eq-section">{{ __('admin.queue.skipped') }}</div>
                        @foreach ($col['skipped'] as $t)
                            <div class="eq-row" wire:key="s-{{ $t->id }}">
                                <span class="n">{{ $t->number }}</span>
                                <div class="who">{{ $t->patient?->name ?? '—' }}</div>
                                <x-filament::button size="xs" color="gray" wire:click="ticket('restore', {{ $t->id }})" icon="heroicon-o-arrow-uturn-left">{{ __('admin.actions.restore') }}</x-filament::button>
                            </div>
                        @endforeach
                    @endif

                    <div class="eq-section">{{ __('admin.queue.done') }} ({{ $s->doneCount() }})</div>
                    <div class="eq-meta">
                        @foreach ($col['done'] as $t)
                            <span class="eq-tag">{{ $t->number }}</span>
                        @endforeach
                    </div>
                </section>
            @empty
                <x-filament::section>{{ __('admin.queue.empty') }}</x-filament::section>
            @endforelse
        </div>
    </div>
</x-filament-panels::page>
