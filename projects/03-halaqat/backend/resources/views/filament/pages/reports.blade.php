<x-filament-panels::page>
    <div class="hq-filters">
        <label>
            {{ __('admin.fields.circle') }}
            <x-filament::input.wrapper>
                <x-filament::input.select wire:model.live="circleId">
                    @foreach ($circles as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </x-filament::input.select>
            </x-filament::input.wrapper>
        </label>
        <label>{{ __('admin.fields.period_from') }}<x-filament::input.wrapper><x-filament::input type="date" wire:model.live="from" /></x-filament::input.wrapper></label>
        <label>{{ __('admin.fields.period_to') }}<x-filament::input.wrapper><x-filament::input type="date" wire:model.live="to" /></x-filament::input.wrapper></label>
        @if ($pdfUrl)
            <x-filament::button tag="a" :href="$pdfUrl" icon="heroicon-o-arrow-down-tray" target="_blank">{{ __('admin.actions.download_pdf') }}</x-filament::button>
        @endif
    </div>

    @if ($report)
        <section class="ui-card" style="height: auto">
            <div class="ui-card-head"><h2>{{ __('admin.reports.summary') }}</h2></div>
            <dl class="hq-totals">
                @foreach (['students' => 'fields.students', 'new_pages' => 'fields.new_pages', 'recitations' => 'fields.recitations', 'avg_grade' => 'fields.avg_grade', 'present' => 'reports.present_days', 'absent' => 'reports.absent_days'] as $k => $label)
                    <div><dt>{{ __('admin.'.$label) }}</dt><dd>{{ $report['totals'][$k] ?? '-' }}</dd></div>
                @endforeach
            </dl>
        </section>
        <section class="ui-card" style="height: auto">
            <div class="ui-card-head"><h2>{{ __('admin.reports.per_student') }}</h2></div>
            @if (empty($report['rows']))
                <p class="ui-card-body ui-sub">{{ __('admin.reports.empty') }}</p>
            @else
                <div class="hq-scroll">
                    <table class="hq-table">
                        <thead>
                            <tr>
                                @foreach (['fields.student', 'reports.present_days', 'reports.absent_days', 'fields.recitations', 'fields.new_pages', 'fields.avg_grade', 'fields.memorized_pages', 'fields.weak_pages'] as $h)<th scope="col">{{ __('admin.'.$h) }}</th>@endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($report['rows'] as $r)
                                <tr>
                                    <td><a href="{{ \App\Filament\Resources\Students\StudentResource::getUrl('view', ['record' => $r['student_id']]) }}"><strong>{{ $r['name'] }}</strong></a></td>
                                    <td>{{ $r['present'] }}</td><td>{{ $r['absent'] }}</td><td>{{ $r['recitations'] }}</td>
                                    <td>{{ $r['new_pages'] }}</td><td>{{ $r['avg_grade'] ?? '-' }}</td><td>{{ $r['memorized'] }}</td>
                                    <td>{{ $r['weak'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    @endif
</x-filament-panels::page>
