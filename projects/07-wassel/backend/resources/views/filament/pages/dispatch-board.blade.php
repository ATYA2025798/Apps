@php($money = fn ($v) => \App\Support\Money::format($v))
<x-filament-panels::page>
    <div wire:poll.15s x-data="{ live: false, dragging: null }"
         x-on:wassel:dispatch.window="$wire.$refresh()"
         x-on:wassel:live.window="live = $event.detail">
        <div class="wz-bar">
            <span class="wz-live" :class="live && 'on'" x-text="live ? @js(__('admin.board.live')) : @js(__('admin.board.polling'))"></span>
            <span>{{ __('admin.board.delivered_today') }} <b>{{ $deliveredToday }}</b></span>
            <span>{{ __('admin.board.offline_drivers') }} <b>{{ $offline }}</b></span>
        </div>

        <aside class="wz-fleet" :class="dragging && 'is-dragging'">
            <h2 x-text="dragging ? @js(__('admin.board.drop_hint')) : @js(__('admin.board.drag_hint'))">{{ __('admin.board.drag_hint') }}</h2>
            <div>
                @forelse ($drivers as $d)
                    <div class="wz-driver" wire:key="d-{{ $d->id }}" x-data="{ over: false }" :class="over && 'over'"
                         x-on:dragover.prevent="over = true" x-on:dragleave="over = false"
                         x-on:drop.prevent="over = false; $wire.assign(parseInt($event.dataTransfer.getData('text/plain')), {{ $d->id }})">
                        <div><x-vehicle :type="$d->vehicle_type->value" /><strong>{{ $d->name }}</strong></div>
                        <p>{{ $d->active_orders_count ? trans_choice('admin.board.carrying_n', $d->active_orders_count) : $d->status->label() }}</p>
                        <p>{{ __('admin.board.custody', ['amount' => $money($d->openSettlement?->expected_handover ?? 0)]) }}</p>
                        <div class="wz-load" aria-hidden="true">@for ($i = 0; $i < min(10, $d->active_orders_count); $i++)<i></i>@endfor</div>
                    </div>
                @empty
                    <p>{{ __('admin.board.no_drivers') }}</p>
                @endforelse
            </div>
        </aside>

        <div class="wz-cols">
            @foreach ($columns as $status => $orders)
                <section class="wz-col" wire:key="col-{{ $status }}"
                    @if (in_array($status, ['assigned', 'picked_up', 'on_the_way'], true)) data-moving @elseif ($status === 'failed') data-failed @endif>
                    <h2>{{ \App\Enums\OrderStatus::from($status)->label() }} <span>{{ $orders->count() }}</span></h2>
                    @forelse ($orders as $o)
                        @php($movable = in_array($status, ['new', 'assigned', 'failed'], true))
                        <article class="wz-bill" wire:key="o-{{ $o->id }}"
                            @if ($movable) draggable="true"
                                x-on:dragstart="dragging = {{ $o->id }}; $event.dataTransfer.setData('text/plain', '{{ $o->id }}'); $el.classList.add('drag')"
                                x-on:dragend="dragging = null; $el.classList.remove('drag')"
                            @endif>
                            <header>
                                <a class="wz-plate" href="{{ \App\Filament\Resources\Orders\OrderResource::getUrl('view', ['record' => $o]) }}">{{ $o->number }}</a>
                                <span class="{{ $status === 'new' && \App\Filament\Pages\DispatchBoard::waitedMinutes($o) > 20 ? 'late' : '' }}">{{ $o->updated_at->diffForHumans() }}</span>
                            </header>
                            <h3>{{ $o->zone?->name }}</h3>
                            <p>{{ \Illuminate\Support\Str::limit($o->address?->description, 60) }}</p>
                            @if ($o->failure_reason)
                                <p class="wz-why">{{ $o->failure_reason->label() }}{{ $o->attempts ? '، '.__('admin.board.attempt', ['n' => $o->attempts]) : '' }}</p>
                            @endif
                            <dl><dt>{{ $o->merchant?->name }}</dt><dd class="ui-n">{{ $o->amountToCollect() ? $money($o->amountToCollect()) : __('admin.fields.prepaid') }}</dd></dl>
                            @if ($o->driver)<p>{{ __('admin.fields.driver') }} {{ $o->driver->name }}</p>@endif
                            @if ($movable)
                                <footer>
                                    <select x-on:change="if ($event.target.value) { $wire.assign({{ $o->id }}, parseInt($event.target.value)) }" aria-label="{{ __('admin.actions.assign') }}">
                                        <option value="">{{ $status === 'assigned' ? __('admin.actions.reassign') : __('admin.actions.assign') }}</option>
                                        @foreach ($driverOptions as $id => $name)
                                            @if ($id !== $o->driver_id || $status === 'failed')<option value="{{ $id }}">{{ $name }}</option>@endif
                                        @endforeach
                                    </select>
                                    @if ($status === 'assigned')
                                        <x-filament::button color="gray" wire:click="unassign({{ $o->id }})">{{ __('admin.board.take_back') }}</x-filament::button>
                                    @elseif ($status === 'failed')
                                        <x-filament::button color="gray" wire:click="returnOrder({{ $o->id }})" wire:confirm="{{ __('admin.help.return_fee', ['percent' => config('wassel.return_fee_percent')]) }}">{{ __('admin.board.give_back') }}</x-filament::button>
                                    @endif
                                </footer>
                            @endif
                        </article>
                    @empty
                        <p>{{ __('admin.board.empty_'.$status) }}</p>
                    @endforelse
                </section>
            @endforeach
        </div>
    </div>
</x-filament-panels::page>
