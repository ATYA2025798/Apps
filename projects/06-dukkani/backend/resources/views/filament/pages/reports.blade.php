@php($r = $this->getReport())
@php($m = fn ($v) => App\Filament\Support\Fmt::money((int) $v))
<x-filament-panels::page>
    <div class="dk-range">
        <label>{{ __('admin.fields.from') }}<input type="date" wire:model.live="from"></label>
        <label>{{ __('admin.fields.to') }}<input type="date" wire:model.live="to"></label>
        <x-filament::button color="gray" wire:click="today">{{ __('admin.report.today') }}</x-filament::button>
        <x-filament::button color="gray" wire:click="thisMonth">{{ __('admin.report.this_month') }}</x-filament::button>
        <x-filament::button color="gray" wire:click="lastMonth">{{ __('admin.report.last_month') }}</x-filament::button>
    </div>

    <div class="dk-report">
        <x-slip :title="__('admin.report.summary')" :s="$r['summary']" :outstanding="$r['outstanding']" />
        <div class="dk-stack">
            <section class="ui-card">
                <header class="ui-card-head"><h2>{{ __('admin.report.by_day') }}</h2></header>
                <div class="dk-scroll">
                    <table class="dk-table">
                        <thead><tr><th>{{ __('admin.report.date') }}</th><th>{{ __('admin.report.sales_count') }}</th><th>{{ __('admin.report.revenue') }}</th><th>{{ __('admin.report.profit') }}</th></tr></thead>
                        <tbody>
                            @foreach (array_reverse($r['days']) as $d)
                                <tr><td>{{ $d['date'] }}</td><td>{{ $d['sales_count'] }}</td><td>{{ $m($d['revenue_minor']) }}</td><td>{{ $m($d['profit_minor']) }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
            <section class="ui-card">
                <header class="ui-card-head"><h2>{{ __('admin.report.top_products') }}</h2></header>
                <x-best-sellers :rows="$r['top']" />
            </section>
        </div>
    </div>
</x-filament-panels::page>