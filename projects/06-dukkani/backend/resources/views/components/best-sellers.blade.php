@props(['rows'])
@php($max = max(1, ...array_column($rows, 'revenue_minor') ?: [1]))
@if (! $rows)
    <p class="dk-none">{{ __('admin.report.no_sales') }}</p>
@else
    <ol class="dk-best">
        @foreach ($rows as $p)
            <li>
                <div>
                    <strong>{{ $p['name'] }}</strong>
                    <span>{{ __('admin.widgets.sold', ['qty' => App\Filament\Support\Fmt::qty($p['qty_milli'])]) }}</span>
                    <b>{{ App\Filament\Support\Fmt::money($p['revenue_minor']) }}</b>
                </div>
                <i style="--f: {{ round($p['revenue_minor'] / $max, 3) }}"></i>
            </li>
        @endforeach
    </ol>
@endif