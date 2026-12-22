@php use App\Enums\TicketPriority; use App\Enums\TicketStatus; use App\Filament\Resources\Tickets\TicketResource; use App\Support\Clock; @endphp
<x-filament-panels::page>
    <div wire:poll.20s x-data="{ dragging: null, over: null }">
        <div class="sy-tools">
            <x-filament::input.wrapper>
                <x-filament::input type="search" wire:model.live.debounce.400ms="search" placeholder="{{ __('admin.kanban.search') }}" aria-label="{{ __('admin.kanban.search') }}" />
            </x-filament::input.wrapper>
            @if (auth()->user()->isFrontDesk())
                <label><x-filament::input.checkbox wire:model.live="mine" /> {{ __('admin.kanban.mine') }}</label>
            @endif
        </div>

        <div class="sy-board" :class="{ 'is-dragging': dragging }">
            @foreach ($columns as $status)
                @php $cards = $tickets->get($status->value, collect()); @endphp
                <section class="sy-col" aria-label="{{ $status->forStaff() }}"
                    @if ($status === TicketStatus::Ready) data-lit @elseif ($status->color() === 'danger') data-back @endif
                    :class="{ over: over === '{{ $status->value }}' }"
                    x-on:dragover.prevent="over = '{{ $status->value }}'"
                    x-on:dragleave="over = null"
                    x-on:drop.prevent="over = null; if (dragging) { $wire.move(dragging, '{{ $status->value }}'); dragging = null }"
                >
                    <h2>{{ $status->forStaff() }} <span>{{ $cards->count() }}</span></h2>
                    @forelse ($cards as $t)
                        <article class="sy-job" draggable="true" x-on:dragstart="dragging = {{ $t->id }}" x-on:dragend="dragging = null" wire:key="card-{{ $t->id }}">
                            <a href="{{ TicketResource::getUrl('view', ['record' => $t]) }}">
                                <header><bdi dir="ltr">{{ $t->number }}</bdi>
                                    @if (in_array($t->priority, [TicketPriority::Urgent, TicketPriority::High], true))<em @if ($t->priority === TicketPriority::Urgent) data-urgent @endif>{{ $t->priority->label() }}</em>@endif
                                </header>
                                <h3><bdi>{{ $t->device->title() }}</bdi></h3>
                                <p>{{ $t->customer->name }}</p>
                                @if ($t->warranty_claim_of)<p class="sy-warranty">{{ __('admin.fields.under_warranty') }}</p>@endif
                                <footer>
                                    <span>{{ $t->technician?->name ?? __('admin.kanban.nobody') }}</span>
                                    @if ($t->due_at)<time dir="ltr" @if ($t->isOverdue()) data-late title="{{ __('admin.kanban.overdue') }}" @endif>{{ Clock::show($t->due_at, 'm-d H:i') }}</time>@endif
                                </footer>
                            </a>
                            @if ($moves = $this->cardMoves($t))
                                <div class="sy-moves">
                                    @foreach ($moves as $value => $label)
                                        <button type="button" @if ($value === TicketStatus::CannotRepair->value) data-no @endif wire:click="move({{ $t->id }}, '{{ $value }}')" wire:loading.attr="disabled" title="{{ __('admin.kanban.move') }} {{ $label }}">{{ $label }}</button>
                                    @endforeach
                                </div>
                            @endif
                        </article>
                    @empty
                        <p>{{ __('admin.kanban.empty') }}</p>
                    @endforelse
                </section>
            @endforeach
        </div>
    </div>
</x-filament-panels::page>
