<x-filament-panels::page>
    <div class="ac-tools">
        <label for="ac-group">{{ __('admin.gradebook.pick_group') }}</label>
        <x-filament::input.wrapper>
            <x-filament::input.select id="ac-group" wire:model.live="group">
                <option value="">{{ __('admin.gradebook.choose') }}</option>
                @foreach ($options as $id => $label)<option value="{{ $id }}">{{ $label }}</option>@endforeach
            </x-filament::input.select>
        </x-filament::input.wrapper>
    </div>

    @if ($g)
        <section class="ui-card">
            <header class="ui-card-head">
                <h2>{{ $g->course->title }}</h2>
                <p>{{ __('admin.gradebook.pass_mark', ['n' => $g->course->min_grade_pct]) }}</p>
            </header>
            @if ($g->assessments->isEmpty())
                <p class="ac-empty">{{ __('admin.gradebook.no_assessments') }} <a class="ui-link" href="{{ \App\Filament\Resources\Groups\GroupResource::getUrl('view', ['record' => $g]) }}">{{ __('admin.gradebook.open_group') }}</a></p>
            @else
                <div class="ac-scroll">
                    <table class="ac-table ac-marks">
                        <thead><tr>
                            <th>{{ __('admin.fields.student') }}</th>
                            @foreach ($g->assessments as $a)
                                <th>{{ $a->title }}<small>{{ __('admin.gradebook.column', ['max' => $a->max_score, 'weight' => $a->weight]) }}</small></th>
                            @endforeach
                            <th>{{ __('admin.fields.final') }}</th>
                        </tr></thead>
                        <tbody>
                        @foreach ($rows as $row)
                            <tr wire:key="g-{{ $row['id'] }}">
                                <td>{{ $row['name'] }}</td>
                                @foreach ($g->assessments as $a)
                                    <td><input type="number" min="0" max="{{ $a->max_score }}" step="0.5" dir="ltr" aria-label="{{ $a->title }}، {{ $row['name'] }}" @disabled(! $editable)
                                        wire:model.blur="scores.{{ $a->id }}:{{ $row['id'] }}" /></td>
                                @endforeach
                                <td class="ac-final" @if ($row['final'] !== null && $row['final'] < $g->course->min_grade_pct) data-low @endif>{{ $row['final'] !== null ? $row['final'].'%' : '—' }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($editable)
                    <footer class="ac-foot"><x-filament::button wire:click="save">{{ __('admin.actions.save_grades') }}</x-filament::button></footer>
                @endif
            @endif
        </section>
    @endif
</x-filament-panels::page>
