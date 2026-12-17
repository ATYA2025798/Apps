<x-filament-widgets::widget>
    <x-filament::section :heading="__('admin.widgets.top_products')">
        <style>.dk-table th,.dk-table td{text-align:start;padding:.35rem .5rem}</style><table class="dk-table" style="width:100%;font-size:.875rem">
            <thead><tr><th style="text-align:start">#</th><th style="text-align:start">{{ __('admin.report.product') }}</th><th style="text-align:start">{{ __('admin.report.qty') }}</th><th style="text-align:start">{{ __('admin.report.revenue') }}</th></tr></thead>
            <tbody>
            @forelse ($this->getRows() as $i => $p)
                <tr style="border-top:1px solid rgba(120,113,108,.2)">
                    <td>{{ $i + 1 }}</td><td>{{ $p['name'] }}</td>
                    <td dir="ltr">{{ \App\Filament\Support\Fmt::qty($p['qty_milli']) }}</td>
                    <td dir="ltr">{{ \App\Filament\Support\Fmt::money($p['revenue_minor']) }}</td>
                </tr>
            @empty
                <tr><td colspan="4" style="opacity:.6;padding:.5rem 0">{{ __('admin.report.no_sales') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </x-filament::section>
</x-filament-widgets::widget>
