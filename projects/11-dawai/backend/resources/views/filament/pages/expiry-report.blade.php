@php($r = $this->getReport())
@php($s = $r['summary'])
@php($m = fn ($v) => \App\Filament\Support\Fmt::money((int) $v))
<x-filament-panels::page>
    <style>.dw-table th,.dw-table td{text-align:start;padding:.4rem .5rem;border-bottom:1px solid rgba(15,118,110,.12)}.dw-badge{border-radius:999px;padding:.1rem .55rem;font-size:.75rem;font-weight:600;color:#fff}</style>
    <div style="display:flex;flex-wrap:wrap;gap:.5rem;align-items:center">
        @foreach ([30, 90, 180] as $d)
            <x-filament::button :color="$days === $d ? 'primary' : 'gray'" size="sm" wire:click="$set('days', {{ $d }})">{{ __('admin.reports.within_days', ['n' => $d]) }}</x-filament::button>
        @endforeach
        @if ($r['pharmacies'])
            <select wire:model.live="pharmacy" style="border:1px solid #cbd5e1;border-radius:.5rem;padding:.35rem .6rem;min-width:220px">
                <option value="">{{ __('admin.reports.all_pharmacies') }}</option>
                @foreach ($r['pharmacies'] as $id => $name)
                    <option value="{{ $id }}">{{ $name }}</option>
                @endforeach
            </select>
        @endif
    </div>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:.75rem">
        @foreach ([
            ['admin.reports.at_risk_cost', $m($s['at_risk_cost_minor']), '#B45309'],
            ['admin.reports.at_risk_sale', $m($s['at_risk_sale_minor']), '#0F766E'],
            ['admin.reports.d30_cost', $m($s['d30_cost_minor']), '#C2410C'],
            ['admin.reports.d90_cost', $m($s['d90_cost_minor']), '#B45309'],
            ['admin.reports.at_risk_packs', number_format($s['at_risk_packs']), '#0F172A'],
            ['admin.reports.batches', number_format($s['batches']), '#0F172A'],
        ] as [$label, $value, $color])
            <x-filament::section compact>
                <div style="font-size:.8rem;opacity:.75">{{ __($label) }}</div>
                <div style="font-size:1.35rem;font-weight:700;color:{{ $color }}" dir="ltr">{{ $value }}</div>
            </x-filament::section>
        @endforeach
    </div>

    <x-filament::section :heading="__('admin.reports.batches_list')">
        <div style="overflow-x:auto">
            <table class="dw-table" style="width:100%;font-size:.875rem">
                <thead><tr>
                    <th>{{ __('admin.resources.medicine.one') }}</th>
                    @if ($r['pharmacies'])<th>{{ __('admin.resources.pharmacy.one') }}</th>@endif
                    <th>{{ __('admin.fields.batch_no') }}</th><th>{{ __('admin.fields.expiry_date') }}</th>
                    <th>{{ __('admin.fields.quantity') }}</th><th>{{ __('admin.fields.purchase_price') }}</th><th>{{ __('admin.reports.value_cost') }}</th>
                </tr></thead>
                <tbody>
                @forelse ($r['rows'] as $b)
                    @php($band = $b->band())
                    <tr>
                        <td><strong>{{ $b->medicine?->displayName() }}</strong></td>
                        @if ($r['pharmacies'])<td>{{ $b->pharmacy?->name }}</td>@endif
                        <td dir="ltr" style="font-family:monospace">{{ $b->batch_no }}</td>
                        <td><span class="dw-badge" style="background:{{ ['expired' => '#B91C1C', 'd30' => '#C2410C', 'd90' => '#B45309', 'ok' => '#15803D'][$band->value] }}">{{ \App\Filament\Support\Fmt::expiry($b->expiry_date) }}</span></td>
                        <td>{{ $b->quantity }}</td>
                        <td dir="ltr">{{ $m($b->purchase_price_minor) }}</td>
                        <td dir="ltr"><strong>{{ $m($b->quantity * $b->purchase_price_minor) }}</strong></td>
                    </tr>
                @empty
                    <tr><td colspan="7" style="text-align:center;padding:1.5rem;opacity:.7">{{ __('admin.reports.nothing_expiring') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </x-filament::section>
</x-filament-panels::page>
