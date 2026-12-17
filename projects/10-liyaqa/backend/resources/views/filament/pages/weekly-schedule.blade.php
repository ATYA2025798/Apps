<x-filament-panels::page>
    <style>
        .ws-bar { display:flex; gap:.5rem; flex-wrap:wrap; align-items:center; }
        .ws-grid { display:grid; gap:.75rem; grid-template-columns:repeat(auto-fit, minmax(170px, 1fr)); }
        .ws-day { border-radius:.8rem; background:var(--color-white, #fff); box-shadow:0 1px 3px rgba(0,0,0,.08); padding:.75rem; min-height:8rem; }
        .dark .ws-day { background:rgb(255 255 255 / .04); }
        .ws-day.today { outline:2px solid #15803D; }
        .ws-day h3 { font-weight:700; margin:0 0 .5rem; font-size:.95rem; }
        .ws-day h3 small { font-weight:400; opacity:.7; }
        .ws-s { border-radius:.55rem; padding:.45rem .55rem; margin-bottom:.45rem; border-inline-start:4px solid #15803D; background:rgb(21 128 61 / .07); font-size:.82rem; }
        .ws-s.women { border-color:#BE185D; background:rgb(190 24 93 / .06); }
        .ws-s.cancelled { opacity:.5; text-decoration:line-through; }
        .ws-s .t { font-weight:700; font-variant-numeric:tabular-nums; }
        .ws-s .seats { float:inline-end; font-weight:600; }
        .ws-s .full { color:#B91C1C; }
        .ws-s button { font-size:.72rem; text-decoration:underline; opacity:.8; margin-top:.2rem; }
        .ws-chip { padding:.25rem .7rem; border-radius:99px; border:1px solid rgb(100 116 139 / .3); font-size:.85rem; }
        .ws-chip.on { background:#15803D; color:#fff; border-color:#15803D; }
    </style>

    <div class="ws-bar">
        <button class="ws-chip" wire:click="shiftWeek(-1)">→ {{ __('admin.actions.prev_week') }}</button>
        <button class="ws-chip" wire:click="shiftWeek(0)">{{ __('admin.actions.this_week') }}</button>
        <button class="ws-chip" wire:click="shiftWeek(1)">{{ __('admin.actions.next_week') }} ←</button>
        <span style="flex:1"></span>
        <button class="ws-chip @if (! $this->sectionId) on @endif" wire:click="$set('sectionId', null)">{{ __('admin.fields.section') }}: *</button>
        @foreach ($sections as $sec)
            <button class="ws-chip @if ($this->sectionId === $sec->id) on @endif" wire:click="$set('sectionId', {{ $sec->id }})">{{ $sec->name }}</button>
        @endforeach
    </div>

    <div class="ws-grid">
        @foreach ($days as $day)
            @php($date = $day->toDateString())
            <section class="ws-day @if ($date === $today) today @endif" wire:key="d-{{ $date }}">
                <h3>{{ __('enums.weekday.'.$day->dayOfWeek) }} <small dir="ltr">{{ $day->format('m-d') }}</small></h3>
                @forelse ($sessions->get($date, collect()) as $s)
                    <div class="ws-s @if ($s->gymClass->section?->kind?->value === 'women') women @endif @if ($s->is_cancelled) cancelled @endif" wire:key="s-{{ $s->id }}">
                        <span class="seats @if ($s->booked_count >= $s->capacity) full @endif">{{ $s->booked_count }}/{{ $s->capacity }}</span>
                        <span class="t" dir="ltr">{{ \App\Support\Clock::local($s->starts_at)->format('H:i') }}</span>
                        {{ $s->gymClass->name }}<br>
                        <small>{{ $s->gymClass->trainer?->user?->name }} · {{ $s->gymClass->section?->name }}</small><br>
                        @if ($s->starts_at->isFuture())
                            <button wire:click="toggleCancelled({{ $s->id }})" wire:confirm="{{ $s->is_cancelled ? __('admin.actions.restore_session') : __('admin.actions.cancel_session') }}؟">
                                {{ $s->is_cancelled ? __('admin.actions.restore_session') : __('admin.actions.cancel_session') }}
                            </button>
                        @endif
                    </div>
                @empty
                    <p style="opacity:.5; font-size:.8rem">—</p>
                @endforelse
            </section>
        @endforeach
    </div>
</x-filament-panels::page>
