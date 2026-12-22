@php($rows = $this->getRows())
@php($top = max(1, ...array_column($rows, 'misses') ?: [1]))
<x-filament-panels::page>
    <div class="dw-tools">
        <div class="dw-pick" role="group" aria-label="{{ __('admin.fields.date') }}">
            @foreach ([7, 30, 90] as $d)
                <button type="button" wire:click="$set('days', {{ $d }})" aria-pressed="{{ $days === $d ? 'true' : 'false' }}">{{ __('admin.reports.last_days', ['n' => $d]) }}</button>
            @endforeach
        </div>
        <p class="ui-sub">{{ __('admin.reports.unmet_help') }}</p>
    </div>
    <section class="ui-card" style="height: auto">
        @if ($rows === [])
            <p class="dw-empty">{{ __('admin.reports.no_unmet') }}</p>
        @else
            <div class="dw-scroll">
                <table class="dw-table">
                    <thead><tr>
                        <th>{{ __('admin.resources.medicine.one') }}</th><th>{{ __('admin.fields.district') }}</th>
                        <th>{{ __('admin.reports.misses') }}</th><th>{{ __('admin.reports.searches') }}</th>
                    </tr></thead>
                    <tbody>
                    @foreach ($rows as $row)
                        <tr>
                            <td><strong>{{ $row['name'] }}</strong>@if ($row['ingredient'])<small>{{ $row['ingredient'] }}</small>@endif</td>
                            <td>{{ $row['district'] ?? __('admin.reports.no_district') }}</td>
                            <td><div class="dw-miss"><b>{{ $row['misses'] }}</b><i><u style="width: {{ round($row['misses'] / $top * 100) }}%"></u></i></div></td>
                            <td data-num>{{ $row['searches'] }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</x-filament-panels::page>
