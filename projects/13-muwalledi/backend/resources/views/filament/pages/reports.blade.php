@php($r = $this->getReport())
@php($t = $r['profit']['totals'])
@php($m = fn ($v) => $v === null ? '-' : \App\Filament\Support\Fmt::money((int) $v))
<x-filament-panels::page>
    <style>.mw-table{width:100%;font-size:.875rem}.mw-table th,.mw-table td{text-align:start;padding:.4rem .5rem}.mw-table tr+tr{border-top:1px solid rgba(100,116,139,.2)}</style>
    <div style="display:flex;flex-wrap:wrap;gap:.75rem;align-items:end">
        <label style="display:flex;flex-direction:column;gap:.25rem;font-size:.85rem">{{ __('admin.fields.from') }}
            <input type="date" wire:model.live="from" style="border:1px solid #cbd5e1;border-radius:.5rem;padding:.4rem .6rem">
        </label>
        <label style="display:flex;flex-direction:column;gap:.25rem;font-size:.85rem">{{ __('admin.fields.to') }}
            <input type="date" wire:model.live="to" style="border:1px solid #cbd5e1;border-radius:.5rem;padding:.4rem .6rem">
        </label>
        <x-filament::button color="gray" size="sm" wire:click="last4Weeks">{{ __('admin.reports.last_4_weeks') }}</x-filament::button>
        <x-filament::button color="gray" size="sm" wire:click="thisMonth">{{ __('admin.reports.this_month') }}</x-filament::button>
        <x-filament::button color="gray" size="sm" wire:click="lastMonth">{{ __('admin.reports.last_month') }}</x-filament::button>
        <x-filament::button tag="a" :href="$r['pdf']" target="_blank" icon="heroicon-o-printer" size="sm">PDF</x-filament::button>
    </div>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:.75rem">
        @foreach ([
            ['admin.reports.revenue', $m($t['revenue_minor'])],
            ['admin.reports.collected', $m($t['collected_minor'])],
            ['admin.reports.kwh', number_format($t['kwh_billed']).' kWh'],
            ['admin.reports.fuel', $m($t['fuel_minor'])],
            ['admin.reports.expenses', $m($t['expenses_minor'])],
            ['admin.reports.cost_per_kwh', $m($t['cost_per_kwh_minor'])],
            ['admin.reports.sale_per_kwh', $m($t['sale_per_kwh_minor'])],
            ['admin.reports.margin', $m($t['margin_minor'])],
        ] as [$label, $value])
            <x-filament::section compact>
                <div style="font-size:.8rem;opacity:.75">{{ __($label) }}</div>
                <div style="font-size:1.3rem;font-weight:800" dir="ltr">{{ $value }}</div>
            </x-filament::section>
        @endforeach
    </div>
    @if(($t['sale_per_kwh_minor'] ?? 0) > $r['cap'])
        <x-filament::section compact><span style="color:#B45309;font-weight:700">{{ __('admin.cap.report', ['cap' => $m($r['cap'])]) }}</span></x-filament::section>
    @endif

    <x-filament::section :heading="__('admin.reports.by_source')" :description="__('admin.reports.shared_note', ['amount' => $m($r['profit']['shared_expenses_minor'])])">
        <table class="mw-table">
            <thead><tr><th>{{ __('admin.fields.power_source') }}</th><th>{{ __('admin.reports.revenue') }}</th><th>{{ __('admin.reports.kwh') }}</th><th>{{ __('admin.reports.fuel') }}</th><th>{{ __('admin.reports.expenses') }}</th><th>{{ __('admin.reports.cost_per_kwh') }}</th><th>{{ __('admin.reports.sale_per_kwh') }}</th><th>{{ __('admin.reports.margin') }}</th></tr></thead>
            <tbody>
            @foreach($r['profit']['rows'] as $row)
                <tr>
                    <td>{{ $row['name'] }}</td><td dir="ltr">{{ $m($row['revenue_minor']) }}</td><td>{{ number_format($row['kwh_billed']) }}</td>
                    <td dir="ltr">{{ $m($row['fuel_minor']) }}</td><td dir="ltr">{{ $m($row['expenses_minor']) }}</td>
                    <td dir="ltr">{{ $m($row['cost_per_kwh_minor']) }}</td><td dir="ltr">{{ $m($row['sale_per_kwh_minor']) }}</td>
                    <td dir="ltr" style="font-weight:700;color:{{ $row['margin_minor'] < 0 ? '#B91C1C' : '#15803D' }}">{{ $m($row['margin_minor']) }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </x-filament::section>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(340px,1fr));gap:1rem">
        <x-filament::section :heading="__('admin.reports.by_line')">
            <table class="mw-table">
                <thead><tr><th>{{ __('admin.fields.line') }}</th><th>{{ __('admin.reports.subscribers') }}</th><th>{{ __('admin.reports.kwh') }}</th><th>{{ __('admin.reports.revenue') }}</th></tr></thead>
                <tbody>
                @foreach($r['byLine'] as $l)
                    <tr><td>{{ $l['line'] }}<div style="font-size:.75rem;opacity:.7">{{ $l['source'] }}</div></td><td>{{ $l['subscribers'] }}</td><td>{{ number_format($l['kwh']) }}</td><td dir="ltr">{{ $m($l['revenue_minor']) }}</td></tr>
                @endforeach
                </tbody>
            </table>
        </x-filament::section>
        <x-filament::section :heading="__('admin.reports.top_debtors')">
            <table class="mw-table">
                <thead><tr><th>{{ __('admin.fields.subscriber') }}</th><th>{{ __('admin.fields.line') }}</th><th>{{ __('admin.fields.balance') }}</th></tr></thead>
                <tbody>
                @forelse($r['debtors'] as $d)
                    <tr><td><a href="{{ \App\Filament\Resources\Subscribers\SubscriberResource::getUrl('view', ['record' => $d]) }}" style="text-decoration:underline">{{ $d->name }}</a> <span style="opacity:.6">{{ $d->account_no }}</span></td><td>{{ $d->line?->name }}</td><td dir="ltr" style="color:#B91C1C;font-weight:700">{{ $m($d->balance_minor) }}</td></tr>
                @empty
                    <tr><td colspan="3" style="opacity:.6">—</td></tr>
                @endforelse
                </tbody>
            </table>
        </x-filament::section>
    </div>
</x-filament-panels::page>
