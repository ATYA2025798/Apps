<x-filament-widgets::widget>
    <x-filament::section :heading="__('admin.widgets.technicians')" icon="heroicon-o-user-group">
        <div style="overflow-x:auto">
            <table style="width:100%;border-collapse:collapse" class="text-sm">
                <thead>
                <tr class="text-gray-500" style="text-align:start">
                    <th style="text-align:start;padding:6px">{{ __('admin.fields.technician') }}</th>
                    <th style="text-align:start;padding:6px">{{ __('admin.widgets.open_tickets') }}</th>
                    <th style="text-align:start;padding:6px">{{ __('admin.widgets.repaired') }}</th>
                    <th style="text-align:start;padding:6px">{{ __('admin.widgets.avg_hours') }}</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($rows as $r)
                    <tr style="border-top:1px solid rgba(148,163,184,.3)">
                        <td style="padding:6px;font-weight:600">{{ $r['name'] }}</td>
                        <td style="padding:6px">{{ $r['open'] }}</td>
                        <td style="padding:6px">{{ $r['repaired'] }}</td>
                        <td style="padding:6px">{{ $r['avg_hours'] ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" style="padding:6px" class="text-gray-500">—</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
