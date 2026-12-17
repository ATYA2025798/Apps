@php use App\Filament\Resources\Tickets\TicketResource; use App\Support\Clock; @endphp
<x-filament-panels::page>
    <div wire:poll.20s style="display:flex;flex-direction:column;gap:12px">
        <div style="display:flex;gap:12px;flex-wrap:wrap;align-items:center">
            <x-filament::input.wrapper style="min-width:260px;flex:1;max-width:420px">
                <x-filament::input type="search" wire:model.live.debounce.400ms="search" placeholder="{{ __('admin.kanban.search') }}" />
            </x-filament::input.wrapper>
            @if (auth()->user()->isFrontDesk())
                <label style="display:flex;gap:6px;align-items:center" class="text-sm">
                    <x-filament::input.checkbox wire:model.live="mine" /> {{ __('admin.kanban.mine') }}
                </label>
            @endif
        </div>

        <div style="display:flex;gap:12px;overflow-x:auto;padding-bottom:12px;align-items:flex-start" x-data="{ dragging: null, over: null }">
            @foreach ($columns as $status)
                @php $cards = $tickets->get($status->value, collect()); @endphp
                <section
                    style="flex:0 0 260px;width:260px;min-width:260px;border-radius:12px;padding:8px;min-height:200px;border-top:4px solid {{ $status->hex() }}"
                    class="bg-gray-100 dark:bg-white/5"
                    :style="{ outline: over === '{{ $status->value }}' ? '2px dashed {{ $status->hex() }}' : 'none' }"
                    x-on:dragover.prevent="over = '{{ $status->value }}'"
                    x-on:dragleave="over = null"
                    x-on:drop.prevent="over = null; if (dragging) { $wire.move(dragging, '{{ $status->value }}'); dragging = null }"
                    aria-label="{{ $status->label() }}"
                >
                    <header style="display:flex;justify-content:space-between;align-items:center;padding:4px 4px 8px">
                        <b class="text-sm">{{ $status->label() }}</b>
                        <x-filament::badge :color="$status->color()">{{ $cards->count() }}</x-filament::badge>
                    </header>
                    @forelse ($cards as $t)
                        <article draggable="true" x-on:dragstart="dragging = {{ $t->id }}" x-on:dragend="dragging = null"
                            wire:key="card-{{ $t->id }}"
                            class="bg-white dark:bg-gray-900 shadow-sm" style="border-radius:10px;padding:10px;margin-bottom:8px;cursor:grab;border-inline-start:4px solid {{ $t->priority->value === 'urgent' ? '#B91C1C' : ($t->priority->value === 'high' ? '#B45309' : 'transparent') }}">
                            <a href="{{ TicketResource::getUrl('view', ['record' => $t]) }}" style="display:block">
                                <div style="display:flex;justify-content:space-between;gap:6px">
                                    <b dir="ltr" class="text-sm">{{ $t->number }}</b>
                                    @if ($t->warranty_claim_of)<span title="{{ __('admin.fields.under_warranty') }}">🛡️</span>@endif
                                </div>
                                <div class="text-sm" style="font-weight:600">{{ $t->device->title() }}</div>
                                <div class="text-xs text-gray-500">{{ $t->customer->name }}</div>
                                <div class="text-xs text-gray-500" style="margin-top:4px;display:flex;justify-content:space-between">
                                    <span>{{ $t->technician?->name ?? '—' }}</span>
                                    <span dir="ltr" @class(['text-danger-600 font-semibold' => $t->isOverdue()])>{{ Clock::show($t->due_at, 'm-d H:i') }}</span>
                                </div>
                            </a>
                            @php $moves = $this->cardMoves($t); @endphp
                            @if ($moves)
                                <div style="display:flex;flex-wrap:wrap;gap:4px;margin-top:8px">
                                    @foreach ($moves as $value => $label)
                                        <x-filament::button size="xs" color="gray" wire:click="move({{ $t->id }}, '{{ $value }}')" wire:loading.attr="disabled">← {{ $label }}</x-filament::button>
                                    @endforeach
                                </div>
                            @endif
                        </article>
                    @empty
                        <p class="text-xs text-gray-400" style="text-align:center;padding:16px 0">{{ __('admin.kanban.empty') }}</p>
                    @endforelse
                </section>
            @endforeach
        </div>
    </div>
</x-filament-panels::page>
