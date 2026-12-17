<x-filament-widgets::widget>
    <x-filament::section :heading="__('admin.widgets.today_by_point')">
        @if (empty($rows))
            <p class="text-sm text-gray-500">{{ __('admin.widgets.no_batch_today') }}</p>
        @else
            <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 12px;">
                @foreach ($rows as $row)
                    @php($pct = $row['allocated'] ? min(100, round($row['distributed'] * 100 / $row['allocated'])) : 0)
                    <div style="border:1px solid rgba(194,65,12,.25); border-radius: 12px; padding: 12px;">
                        <div style="font-weight:700;">{{ $row['point'] }}</div>
                        <div style="height:8px; background: rgba(194,65,12,.15); border-radius: 4px; margin: 8px 0;">
                            <div style="height:8px; width: {{ $pct }}%; background:#C2410C; border-radius: 4px;"></div>
                        </div>
                        <div class="text-sm" style="display:flex; justify-content: space-between; gap: 8px;">
                            <span>{{ __('admin.fields.allocated') }}: <b>{{ $row['allocated'] }}</b></span>
                            <span>{{ __('admin.fields.portions_distributed') }}: <b>{{ $row['distributed'] }}</b></span>
                            <span>{{ __('admin.fields.portions_remaining') }}: <b>{{ $row['remaining'] }}</b></span>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
