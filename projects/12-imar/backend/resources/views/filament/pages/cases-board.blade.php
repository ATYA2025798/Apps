<x-filament-panels::page>
    <div class="ib" wire:poll.60s>
        <style>
            .ib { --line: rgb(120 113 108 / .25); }
            .ib-top { display:flex; gap:.75rem; align-items:center; flex-wrap:wrap; margin-bottom:.75rem; font-size:.88rem; }
            .ib-top select { border:1px solid var(--line); border-radius:.5rem; padding:.3rem .6rem; background:transparent; }
            .ib-cols { display:grid; gap:.7rem; grid-template-columns: repeat(7, minmax(200px, 1fr)); overflow-x:auto; padding-bottom:.5rem; }
            .ib-col { background: rgb(154 52 18 / .04); border:1px solid var(--line); border-radius:.9rem; padding:.55rem; min-height:14rem; }
            .dark .ib-col { background: rgb(255 255 255 / .03); }
            .ib-col h3 { display:flex; align-items:center; gap:.4rem; font-weight:800; font-size:.92rem; margin:0 0 .5rem; }
            .ib-col h3 i { width:.7rem; height:.7rem; border-radius:3px; }
            .ib-col h3 span { margin-inline-start:auto; font-size:.8rem; opacity:.7; }
            .ib-card { display:block; background:#fff; border:1px solid var(--line); border-radius:.65rem; padding:.5rem .6rem; margin-bottom:.45rem; font-size:.8rem; line-height:1.5; }
            .dark .ib-card { background: rgb(255 255 255 / .05); }
            .ib-card b { font-size:.86rem; }
            .ib-card .meta { opacity:.7; font-size:.74rem; }
            .ib-card .next { margin-top:.35rem; font-size:.75rem; font-weight:700; color:#9A3412; background:rgb(154 52 18 / .08); border-radius:.4rem; padding:.15rem .45rem; border:0; cursor:pointer; }
            .dark .ib-card .next { color:#FBBF24; }
            .ib-more { text-align:center; font-size:.75rem; opacity:.7; }
        </style>
        <div class="ib-top">
            <label>{{ __('admin.fields.area') }}
                <select wire:model.live="areaId">
                    <option value="">{{ __('admin.board.all_areas') }}</option>
                    @foreach ($areas as $a)<option value="{{ $a->id }}">{{ $a->label() }}</option>@endforeach
                </select>
            </label>
            <span>· {{ __('admin.board.hint') }}</span>
        </div>
        <div class="ib-cols">
            @foreach ($columns as $key => $col)
                <section class="ib-col" wire:key="col-{{ $key }}">
                    <h3><i style="background: {{ $col['stage']->hex() }}"></i>{{ $col['stage']->label() }} <span>{{ number_format($col['total']) }}</span></h3>
                    @forelse ($col['cards'] as $c)
                        @php($next = $c->stage->next())
                        <article class="ib-card" wire:key="c-{{ $c->id }}">
                            <a href="{{ \App\Filament\Resources\Cases\CaseFileResource::getUrl('view', ['record' => $c]) }}"><b>{{ $c->file_number }}</b></a>
                            <div>{{ $c->unit?->owner_name }}</div>
                            <div class="meta">{{ $c->unit?->building?->area?->name }} · {{ $c->unit?->latestAssessment?->damage_level?->label() }} · {{ \App\Support\Money::format($c->estimated_cost) }}</div>
                            @if ($c->partner)<div class="meta">{{ $c->partner->name }}</div>@endif
                            @if ($next && $next !== \App\Enums\CaseStage::Funded && \App\Actions\Cases\AdvanceCase::mayMove($c, $next, $user))
                                <button type="button" class="next" wire:click="advance({{ $c->id }})" wire:loading.attr="disabled">← {{ $next->label() }}</button>
                            @endif
                        </article>
                    @empty
                        <p class="ib-more">{{ __('admin.board.empty') }}</p>
                    @endforelse
                    @if ($col['total'] > count($col['cards']))
                        <p class="ib-more"><a href="{{ \App\Filament\Resources\Cases\CaseFileResource::getUrl('index', ['filters' => ['stage' => ['values' => [$key]]]]) }}">{{ __('admin.board.more', ['n' => $col['total'] - count($col['cards'])]) }}</a></p>
                    @endif
                </section>
            @endforeach
        </div>
    </div>
</x-filament-panels::page>
