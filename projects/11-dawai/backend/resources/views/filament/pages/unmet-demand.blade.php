@php($rows = $this->getRows())
<x-filament-panels::page>
    <style>.dw-table th,.dw-table td{text-align:start;padding:.4rem .5rem;border-bottom:1px solid rgba(15,118,110,.12)}</style>
    <div style="display:flex;gap:.5rem">
        @foreach ([7, 30, 90] as $d)
            <x-filament::button :color="$days === $d ? 'primary' : 'gray'" size="sm" wire:click="$set('days', {{ $d }})">{{ __('admin.reports.last_days', ['n' => $d]) }}</x-filament::button>
        @endforeach
    </div>
    <x-filament::section :description="__('admin.reports.unmet_help')">
        <div style="overflow-x:auto">
            <table class="dw-table" style="width:100%;font-size:.875rem">
                <thead><tr>
                    <th>{{ __('admin.resources.medicine.one') }}</th><th>{{ __('admin.resources.active_ingredient.one') }}</th>
                    <th>{{ __('admin.fields.district') }}</th><th>{{ __('admin.reports.misses') }}</th><th>{{ __('admin.reports.searches') }}</th>
                </tr></thead>
                <tbody>
                @forelse ($rows as $row)
                    <tr>
                        <td><strong>{{ $row['name'] }}</strong></td>
                        <td>{{ $row['ingredient'] ?? '—' }}</td>
                        <td>{{ $row['district'] ?? '—' }}</td>
                        <td style="color:#B91C1C;font-weight:700">{{ $row['misses'] }}</td>
                        <td>{{ $row['searches'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" style="text-align:center;padding:1.5rem;opacity:.7">✓</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </x-filament::section>
</x-filament-panels::page>
