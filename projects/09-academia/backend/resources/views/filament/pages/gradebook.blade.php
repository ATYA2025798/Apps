<x-filament-panels::page>
    @include('filament.partials.styles')
    <x-filament::section>
        <label class="ac-muted">{{ __('admin.gradebook.pick_group') }}</label>
        <x-filament::input.wrapper style="max-width:36rem; margin-top:.25rem">
            <x-filament::input.select wire:model.live="group">
                <option value="">—</option>
                @foreach ($options as $id => $label)<option value="{{ $id }}">{{ $label }}</option>@endforeach
            </x-filament::input.select>
        </x-filament::input.wrapper>
    </x-filament::section>

    @if ($g)
        @if ($g->assessments->isEmpty())
            <x-filament::section><div class="ac-muted">{{ __('admin.gradebook.no_assessments') }}</div></x-filament::section>
        @else
            <x-filament::section>
                <x-slot name="heading">{{ $g->course->title }} — {{ __('admin.fields.min_grade_pct') }}: {{ $g->course->min_grade_pct }}%</x-slot>
                <div class="ac-scroll">
                    <table class="ac-table">
                        <thead><tr>
                            <th>{{ __('admin.fields.student') }}</th>
                            @foreach ($g->assessments as $a)
                                <th class="c">{{ $a->title }}<div class="ac-muted">{{ __('admin.fields.weight') }} {{ $a->weight }} · /{{ $a->max_score }}</div></th>
                            @endforeach
                            <th class="c">{{ __('admin.fields.final') }}</th>
                        </tr></thead>
                        <tbody>
                        @foreach ($rows as $row)
                            <tr wire:key="g-{{ $row['id'] }}">
                                <td><b>{{ $row['name'] }}</b></td>
                                @foreach ($g->assessments as $a)
                                    <td class="c">
                                        <input type="number" min="0" max="{{ $a->max_score }}" step="0.5" dir="ltr" class="ac-input" @disabled(! $editable)
                                            wire:model.blur="scores.{{ $a->id }}:{{ $row['id'] }}" />
                                    </td>
                                @endforeach
                                <td class="c {{ $row['final'] !== null && $row['final'] < $g->course->min_grade_pct ? 'ac-bad' : 'ac-ok' }}">
                                    {{ $row['final'] !== null ? $row['final'].'%' : '—' }}
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($editable)
                    <div class="ac-actions"><x-filament::button wire:click="save" icon="heroicon-o-check">{{ __('admin.actions.save_grades') }}</x-filament::button></div>
                @endif
            </x-filament::section>
        @endif
    @endif
</x-filament-panels::page>
