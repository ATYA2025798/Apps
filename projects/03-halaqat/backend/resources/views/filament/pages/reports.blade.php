<x-filament-panels::page>
    <x-filament::section>
        <div style="display:flex; flex-wrap:wrap; gap:12px; align-items:end;">
            <label style="display:flex; flex-direction:column; gap:4px; min-width:220px;">
                <span style="font-size:13px;">{{ __('admin.fields.circle') }}</span>
                <x-filament::input.wrapper>
                    <x-filament::input.select wire:model.live="circleId">
                        @foreach ($circles as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </label>
            <label style="display:flex; flex-direction:column; gap:4px;">
                <span style="font-size:13px;">{{ __('admin.fields.period_from') }}</span>
                <x-filament::input.wrapper><x-filament::input type="date" wire:model.live="from" /></x-filament::input.wrapper>
            </label>
            <label style="display:flex; flex-direction:column; gap:4px;">
                <span style="font-size:13px;">{{ __('admin.fields.period_to') }}</span>
                <x-filament::input.wrapper><x-filament::input type="date" wire:model.live="to" /></x-filament::input.wrapper>
            </label>
            @if ($pdfUrl)
                <x-filament::button tag="a" :href="$pdfUrl" icon="heroicon-o-arrow-down-tray" target="_blank">{{ __('admin.actions.download_pdf') }}</x-filament::button>
            @endif
        </div>
    </x-filament::section>

    @if ($report)
        <x-filament::section :heading="__('admin.reports.summary')">
            <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(140px,1fr)); gap:12px;">
                @foreach (['students' => 'students', 'new_pages' => 'new_pages', 'recitations' => 'recitations', 'avg_grade' => 'avg_grade', 'present' => 'present_days', 'absent' => 'absent_days'] as $k => $label)
                    <div style="border:1px solid rgba(20,83,45,.18); border-radius:12px; padding:10px;">
                        <div style="font-size:12px; color:#5B5F52;">{{ in_array($label, ['present_days', 'absent_days']) ? __('admin.reports.'.$label) : __('admin.fields.'.$label) }}</div>
                        <div style="font-size:22px; font-weight:700; color:#14532D;">{{ $report['totals'][$k] ?? '—' }}</div>
                    </div>
                @endforeach
            </div>
        </x-filament::section>
        <x-filament::section :heading="__('admin.reports.per_student')">
            @if (empty($report['rows']))
                <p>{{ __('admin.reports.empty') }}</p>
            @else
                <div style="overflow-x:auto;">
                    <table style="width:100%; border-collapse:collapse; font-size:14px;">
                        <thead><tr style="color:#5B5F52;">
                            <th style="padding:6px; text-align:start;">{{ __('admin.fields.student') }}</th>
                            <th style="padding:6px;">{{ __('admin.reports.present_days') }}</th>
                            <th style="padding:6px;">{{ __('admin.reports.absent_days') }}</th>
                            <th style="padding:6px;">{{ __('admin.fields.recitations') }}</th>
                            <th style="padding:6px;">{{ __('admin.fields.new_pages') }}</th>
                            <th style="padding:6px;">{{ __('admin.fields.avg_grade') }}</th>
                            <th style="padding:6px;">{{ __('admin.fields.memorized_pages') }}</th>
                            <th style="padding:6px;">{{ __('admin.fields.weak_pages') }}</th>
                        </tr></thead>
                        <tbody>
                            @foreach ($report['rows'] as $r)
                                <tr style="border-top:1px solid rgba(20,83,45,.12); text-align:center;">
                                    <td style="padding:6px; text-align:start;"><a href="{{ \App\Filament\Resources\Students\StudentResource::getUrl('view', ['record' => $r['student_id']]) }}" style="font-weight:600;">{{ $r['name'] }}</a></td>
                                    <td>{{ $r['present'] }}</td><td>{{ $r['absent'] }}</td><td>{{ $r['recitations'] }}</td>
                                    <td>{{ $r['new_pages'] }}</td><td>{{ $r['avg_grade'] ?? '—' }}</td><td>{{ $r['memorized'] }}</td>
                                    <td style="color:{{ $r['weak'] ? '#B91C1C' : 'inherit' }};">{{ $r['weak'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-filament::section>
    @endif
</x-filament-panels::page>
