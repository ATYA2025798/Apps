@use('App\Filament\Resources\Cases\CaseFileResource')
@use('App\Filament\Support\Fmt')
<x-filament-panels::page>
    <div class="im-tools">
        <label>{{ __('admin.fields.area') }}
            <select wire:model.live="areaId">
                <option value="">{{ __('admin.board.all_areas') }}</option>
                @foreach ($areas as $a)<option value="{{ $a->id }}">{{ $a->label() }}</option>@endforeach
            </select>
        </label>
        <p>{{ __('admin.board.hint') }}</p>
    </div>
    <div class="im-board" wire:poll.60s>
        @foreach ($columns as $key => $col)
            <section wire:key="col-{{ $key }}" data-stuff="{{ $col['stage']->stuff() }}">
                <h2>{{ $col['stage']->label() }} <span>{{ number_format($col['total']) }}</span></h2><i></i>
                @forelse ($col['cards'] as $c)
                    @php($next = $c->stage->next())
                    <article class="im-file" wire:key="c-{{ $c->id }}">
                        <a href="{{ CaseFileResource::getUrl('view', ['record' => $c]) }}"><bdi>{{ $c->file_number }}</bdi></a>
                        <strong>{{ $c->unit?->owner_name }}</strong>
                        <p><span>{{ $c->unit?->building?->area?->name }}</span><span>{{ Fmt::whole($c->estimated_cost) }}</span></p>
                        <p>{{ __('admin.board.damage', ['level' => $c->unit?->latestAssessment?->damage_level?->label() ?? '-']) }}</p>
                        @if ($c->partner)<p>{{ $c->partner->name }}</p>@endif
                        {{ Fmt::lit((bool) $c->unit?->latestAssessment?->isUnsafeOccupied()) }}
                        @if ($next && $next !== \App\Enums\CaseStage::Funded && \App\Actions\Cases\AdvanceCase::mayMove($c, $next, $user))
                            <button type="button" wire:click="advance({{ $c->id }})" wire:loading.attr="disabled">{{ __('admin.actions.move_to', ['stage' => $next->label()]) }}</button>
                        @endif
                    </article>
                @empty
                    <p class="im-more">{{ __('admin.board.empty') }}</p>
                @endforelse
                @if ($col['total'] > count($col['cards']))
                    <p class="im-more"><a class="ui-link" href="{{ CaseFileResource::getUrl('index', ['filters' => ['stage' => ['values' => [$key]]]]) }}">{{ __('admin.board.more', ['n' => $col['total'] - count($col['cards'])]) }}</a></p>
                @endif
            </section>
        @endforeach
    </div>
</x-filament-panels::page>
