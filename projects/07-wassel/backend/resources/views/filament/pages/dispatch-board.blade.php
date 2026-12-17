<x-filament-panels::page>
    <div wire:poll.15s
         x-data="{ live: false, dragging: null }"
         x-on:wassel:dispatch.window="$wire.$refresh()"
         x-on:wassel:live.window="live = $event.detail"
         class="wb">
        <style>
            .wb { --line: rgb(120 113 108 / .25); }
            .wb-top { display:flex; flex-wrap:wrap; gap:.75rem; align-items:center; font-size:.85rem; margin-bottom:.75rem; }
            .wb-dot { display:inline-block; width:.55rem; height:.55rem; border-radius:99px; background:#A8A29E; margin-inline-end:.3rem; }
            .wb-dot.on { background:#15803D; }
            .wb-grid { display:flex; flex-direction:column-reverse; gap:1rem; }
            .wb-cols { display:grid; gap:.75rem; grid-template-columns: repeat(5, minmax(190px, 1fr)); overflow-x:auto; padding-bottom:.5rem; }
            .wb-col { background: rgb(250 204 21 / .06); border:1px solid var(--line); border-radius:.9rem; padding:.6rem; min-height:12rem; }
            .dark .wb-col { background: rgb(255 255 255 / .03); }
            .wb-col h3 { display:flex; align-items:center; gap:.4rem; font-weight:800; font-size:.95rem; margin:0 0 .5rem; }
            .wb-col h3 i { width:.7rem; height:.7rem; border-radius:3px; }
            .wb-col h3 span { margin-inline-start:auto; font-weight:700; font-size:.8rem; opacity:.7; }
            .wb-card { background:#fff; border:1px solid var(--line); border-radius:.7rem; padding:.55rem .6rem; margin-bottom:.5rem; font-size:.82rem; line-height:1.45; }
            .dark .wb-card { background: rgb(255 255 255 / .05); }
            .wb-card[draggable=true] { cursor:grab; }
            .wb-card.drag { opacity:.4; }
            .wb-card b { font-size:.9rem; }
            .wb-card .row { display:flex; gap:.35rem; align-items:center; justify-content:space-between; }
            .wb-card .addr { opacity:.85; }
            .wb-card .meta { opacity:.65; font-size:.75rem; }
            .wb-card .late { color:#B91C1C; font-weight:700; }
            .wb-card select { width:100%; margin-top:.35rem; font-size:.78rem; border-radius:.45rem; border:1px solid var(--line); padding:.2rem .35rem; background:transparent; }
            .wb-card .acts { display:flex; gap:.3rem; margin-top:.35rem; flex-wrap:wrap; }
            .wb-drivers { border:1px solid var(--line); border-radius:.9rem; padding:.6rem; position:sticky; top:4.25rem; z-index:5; background:var(--color-white, #fff); }
            .dark .wb-drivers { background: rgb(24 24 27); }
            .wb-dlist { display:flex; gap:.45rem; overflow-x:auto; padding-bottom:.25rem; }
            .wb-drivers h3 { font-weight:800; margin:0 0 .5rem; }
            .wb-driver { flex:0 0 210px; border:2px dashed transparent; border-radius:.7rem; padding:.5rem .6rem; background:rgb(250 204 21 / .1); font-size:.85rem; transition: border-color .15s, background .15s; }
            .wb-driver.over { border-color:#0A0A0A; background:rgb(250 204 21 / .35); }
            .wb-driver .row { display:flex; justify-content:space-between; align-items:center; gap:.4rem; }
            .wb-driver small { opacity:.7; }
            .wb-empty { opacity:.6; font-size:.8rem; text-align:center; padding:1rem 0; }
        </style>

        <div class="wb-top">
            <span><span class="wb-dot" :class="live && 'on'"></span><span x-text="live ? @js(__('admin.board.live')) : @js(__('admin.board.polling'))"></span></span>
            <span>· {{ __('admin.board.delivered_today', ['n' => $deliveredToday]) }}</span>
            <span>· {{ __('admin.board.offline_drivers', ['n' => $offline]) }}</span>
            <span>· {{ __('admin.board.drag_hint') }}</span>
        </div>

        <div class="wb-grid">
            <div class="wb-cols">
                @foreach ($columns as $status => $orders)
                    @php($st = \App\Enums\OrderStatus::from($status))
                    <section class="wb-col" wire:key="col-{{ $status }}">
                        <h3><i style="background: {{ $st->hex() }}"></i>{{ $st->label() }} <span>{{ $orders->count() }}</span></h3>
                        @forelse ($orders as $o)
                            @php($movable = in_array($status, ['new', 'assigned', 'failed'], true))
                            <article class="wb-card" wire:key="o-{{ $o->id }}"
                                @if ($movable) draggable="true"
                                    x-on:dragstart="dragging = {{ $o->id }}; $event.dataTransfer.setData('text/plain', '{{ $o->id }}'); $el.classList.add('drag')"
                                    x-on:dragend="dragging = null; $el.classList.remove('drag')"
                                @endif>
                                <div class="row">
                                    <a href="{{ \App\Filament\Resources\Orders\OrderResource::getUrl('view', ['record' => $o]) }}"><b dir="ltr">{{ $o->number }}</b></a>
                                    <span class="meta {{ $status === 'new' && \App\Filament\Pages\DispatchBoard::waitedMinutes($o) > 20 ? 'late' : '' }}">{{ $o->updated_at->diffForHumans() }}</span>
                                </div>
                                <div>{{ $o->merchant?->name }} → <b>{{ $o->zone?->name }}</b></div>
                                <div class="addr">{{ \Illuminate\Support\Str::limit($o->address?->description, 60) }}</div>
                                <div class="meta">{{ \App\Support\Money::format($o->amountToCollect()) }}
                                    @if ($o->driver) · {{ $o->driver->name }} @endif
                                    @if ($o->attempts) · {{ __('admin.board.attempt', ['n' => $o->attempts]) }} @endif
                                    @if ($o->failure_reason) · {{ $o->failure_reason->label() }} @endif
                                </div>
                                @if ($movable)
                                    <select x-on:change="if ($event.target.value) { $wire.assign({{ $o->id }}, parseInt($event.target.value)) }" aria-label="{{ __('admin.actions.assign') }}">
                                        <option value="">{{ $status === 'assigned' ? __('admin.actions.reassign') : __('admin.actions.assign') }}…</option>
                                        @foreach ($driverOptions as $id => $name)
                                            @if ($id !== $o->driver_id || $status === 'failed')<option value="{{ $id }}">{{ $name }}</option>@endif
                                        @endforeach
                                    </select>
                                @endif
                                @if ($status === 'assigned' || $status === 'failed')
                                    <div class="acts">
                                        @if ($status === 'assigned')
                                            <x-filament::button size="xs" color="gray" wire:click="unassign({{ $o->id }})">{{ __('admin.actions.unassign') }}</x-filament::button>
                                        @else
                                            <x-filament::button size="xs" color="orange" wire:click="returnOrder({{ $o->id }})" wire:confirm="{{ __('admin.help.return_fee', ['percent' => config('wassel.return_fee_percent')]) }}">{{ __('admin.actions.return') }}</x-filament::button>
                                        @endif
                                    </div>
                                @endif
                            </article>
                        @empty
                            <div class="wb-empty">{{ __('admin.board.empty') }}</div>
                        @endforelse
                    </section>
                @endforeach
            </div>

            <aside class="wb-drivers">
                <h3>{{ __('admin.board.drivers') }} ({{ $drivers->count() }})</h3>
                <div class="wb-dlist">
                @forelse ($drivers as $d)
                    <div class="wb-driver" wire:key="d-{{ $d->id }}" x-data="{ over: false }" :class="over && 'over'"
                         x-on:dragover.prevent="over = true" x-on:dragleave="over = false"
                         x-on:drop.prevent="over = false; $wire.assign(parseInt($event.dataTransfer.getData('text/plain')), {{ $d->id }})">
                        <div class="row">
                            <b>{{ $d->name }}</b>
                            <x-filament::badge :color="$d->status->color()" size="sm">{{ $d->status->label() }}</x-filament::badge>
                        </div>
                        <small>{{ $d->vehicle_type->label() }} · {{ __('admin.board.carrying', ['n' => $d->active_orders_count]) }}
                            · {{ __('admin.board.custody', ['amount' => \App\Support\Money::format($d->openSettlement?->expected_handover ?? 0)]) }}</small>
                    </div>
                @empty
                    <div class="wb-empty">{{ __('admin.board.no_drivers') }}</div>
                @endforelse
                </div>
            </aside>
        </div>
    </div>
</x-filament-panels::page>
