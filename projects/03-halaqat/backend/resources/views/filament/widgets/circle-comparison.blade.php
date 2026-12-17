<x-filament-widgets::widget>
    <x-filament::section :heading="__('admin.widgets.circle_comparison')">
        @php($max = max(1, collect($rows)->max('new_pages') ?? 1))
        <div style="overflow-x:auto;">
            <table style="width:100%; border-collapse:collapse; font-size:14px;">
                <thead>
                    <tr style="text-align:start; color:#5B5F52;">
                        <th style="padding:6px; text-align:start;">{{ __('admin.fields.circle') }}</th>
                        <th style="padding:6px; text-align:start;">{{ __('admin.fields.teacher') }}</th>
                        <th style="padding:6px;">{{ __('admin.fields.students') }}</th>
                        <th style="padding:6px; min-width:180px; text-align:start;">{{ __('admin.fields.new_pages') }}</th>
                        <th style="padding:6px;">{{ __('admin.fields.avg_grade') }}</th>
                        <th style="padding:6px;">{{ __('admin.fields.attendance_rate') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $r)
                        <tr style="border-top:1px solid rgba(20,83,45,.12);">
                            <td style="padding:6px; font-weight:600;">{{ $r['circle'] }}</td>
                            <td style="padding:6px;">{{ $r['teacher'] ?? '—' }}</td>
                            <td style="padding:6px; text-align:center;">{{ $r['students'] }}</td>
                            <td style="padding:6px;">
                                <div style="display:flex; align-items:center; gap:8px;">
                                    <div style="flex:1; height:8px; background:rgba(20,83,45,.12); border-radius:4px;">
                                        <div style="height:8px; width:{{ round($r['new_pages'] * 100 / $max) }}%; background:#14532D; border-radius:4px;"></div>
                                    </div>
                                    <b>{{ $r['new_pages'] }}</b>
                                </div>
                            </td>
                            <td style="padding:6px; text-align:center;">{{ $r['avg_grade'] ?? '—' }}</td>
                            <td style="padding:6px; text-align:center;">{{ $r['attendance_rate'] !== null ? $r['attendance_rate'].'%' : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
