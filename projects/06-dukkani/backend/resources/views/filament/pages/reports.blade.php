@php($r = $this->getReport())
@php($s = $r['summary'])
@php($m = fn ($v) => \App\Filament\Support\Fmt::money((int) $v))
<x-filament-panels::page>
    <style>.dk-table th,.dk-table td{text-align:start;padding:.35rem .5rem}.dk-table td[dir=ltr]{text-align:end}</style>
    <div style="display:flex;flex-wrap:wrap;gap:.75rem;align-items:end">
        <label style="display:flex;flex-direction:column;gap:.25rem;font-size:.85rem">{{ __('admin.fields.from') }}
            <input type="date" wire:model.live="from" class="fi-input" style="border:1px solid #d6d3d1;border-radius:.5rem;padding:.4rem .6rem">
        </label>
        <label style="display:flex;flex-direction:column;gap:.25rem;font-size:.85rem">{{ __('admin.fields.to') }}
            <input type="date" wire:model.live="to" class="fi-input" style="border:1px solid #d6d3d1;border-radius:.5rem;padding:.4rem .6rem">
        </label>
        <x-filament::button color="gray" size="sm" wire:click="today">{{ __('admin.report.today') }}</x-filament::button>
        <x-filament::button color="gray" size="sm" wire:click="thisMonth">{{ __('admin.report.this_month') }}</x-filament::button>
        <x-filament::button color="gray" size="sm" wire:click="lastMonth">{{ __('admin.report.last_month') }}</x-filament::button>
    </div>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:.75rem">
        @foreach ([
            ['admin.report.sales_count', number_format($s['sales_count'])],
            ['admin.report.revenue', $m($s['revenue_minor'])],
            ['admin.report.cost', $m($s['cost_minor'])],
            ['admin.report.profit', $m($s['profit_minor'])],
            ['admin.report.cash', $m($s['cash_minor'])],
            ['admin.report.app', $m($s['app_minor'])],
            ['admin.report.debt', $m($s['debt_minor'])],
            ['admin.report.collected', $m($s['debt_collected_minor'])],
            ['admin.report.discount', $m($s['discount_minor'])],
            ['admin.report.outstanding', $m($r['outstanding'])],
        ] as [$label, $value])
            <x-filament::section compact>
                <div style="font-size:.8rem;opacity:.75">{{ __($label) }}</div>
                <div style="font-size:1.35rem;font-weight:800" dir="ltr">{{ $value }}</div>
            </x-filament::section>
        @endforeach
    </div>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:1rem">
        <x-filament::section :heading="__('admin.report.by_day')">
            <table class="dk-table" style="width:100%;font-size:.875rem">
                <thead><tr style="text-align:start"><th>{{ __('admin.report.date') }}</th><th>{{ __('admin.report.sales_count') }}</th><th>{{ __('admin.report.revenue') }}</th><th>{{ __('admin.report.profit') }}</th></tr></thead>
                <tbody>
                @foreach (array_reverse($r['days']) as $d)
                    <tr style="border-top:1px solid rgba(120,113,108,.2)"><td dir="ltr">{{ $d['date'] }}</td><td>{{ $d['sales_count'] }}</td><td dir="ltr">{{ $m($d['revenue_minor']) }}</td><td dir="ltr">{{ $m($d['profit_minor']) }}</td></tr>
                @endforeach
                </tbody>
            </table>
        </x-filament::section>
        <x-filament::section :heading="__('admin.report.top_products')">
            <table class="dk-table" style="width:100%;font-size:.875rem">
                <thead><tr><th>{{ __('admin.report.product') }}</th><th>{{ __('admin.report.qty') }}</th><th>{{ __('admin.report.revenue') }}</th><th>{{ __('admin.report.profit') }}</th></tr></thead>
                <tbody>
                @forelse ($r['top'] as $p)
                    <tr style="border-top:1px solid rgba(120,113,108,.2)"><td>{{ $p['name'] }}</td><td dir="ltr">{{ \App\Filament\Support\Fmt::qty($p['qty_milli']) }}</td><td dir="ltr">{{ $m($p['revenue_minor']) }}</td><td dir="ltr">{{ $m($p['profit_minor']) }}</td></tr>
                @empty
                    <tr><td colspan="4" style="opacity:.6;padding:.5rem 0">{{ __('admin.report.no_sales') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </x-filament::section>
    </div>
</x-filament-panels::page>
