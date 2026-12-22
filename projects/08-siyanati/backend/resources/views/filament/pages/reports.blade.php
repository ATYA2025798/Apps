@php use App\Support\Money; use App\Enums\PaymentMethod; @endphp
<x-filament-panels::page>
    <div class="sy-range">
        <label>{{ __('admin.reports.from') }} <input type="date" lang="en-GB" wire:model.live="from"></label>
        <label>{{ __('admin.reports.to') }} <input type="date" lang="en-GB" wire:model.live="to"></label>
    </div>

    {{-- The profit as the sum it is. --}}
    <section class="ui-card" style="height: auto">
        <dl class="sy-sum">
            <div><dt>{{ __('admin.reports.labor') }}</dt><dd class="ui-n">{{ Money::format($r['labor']) }}</dd></div>
            <div><dt><i>+</i>{{ __('admin.reports.parts_sales') }}</dt><dd class="ui-n">{{ Money::format($r['parts_sales']) }}</dd></div>
            <div><dt><i>−</i>{{ __('admin.reports.parts_cost') }}</dt><dd class="ui-n">{{ Money::format($r['parts_cost']) }}</dd></div>
            @if ($r['discount'])<div><dt><i>−</i>{{ __('admin.reports.discount') }}</dt><dd class="ui-n">{{ Money::format($r['discount']) }}</dd></div>@endif
            <div class="sy-result"><dt><i>=</i>{{ __('admin.reports.gross_profit') }}</dt><dd class="ui-n">{{ Money::format($r['gross_profit']) }}</dd></div>
        </dl>
        <dl class="sy-facts">
            <div><dt>{{ __('admin.reports.revenue') }}</dt><dd class="ui-n">{{ Money::format($r['revenue']) }}</dd></div>
            <div><dt>{{ __('admin.reports.tickets_received') }}</dt><dd>{{ number_format($r['received']) }}</dd></div>
            <div><dt>{{ __('admin.reports.delivered') }}</dt><dd>{{ number_format($r['delivered']) }}</dd></div>
            <div><dt>{{ __('admin.reports.approval_rate') }}</dt><dd>{{ $r['approval_rate'] !== null ? $r['approval_rate'].'%' : __('admin.reports.none') }}</dd></div>
            <div><dt>{{ __('admin.reports.avg_turnaround') }}</dt><dd>{{ $r['avg_turnaround'] !== null ? __('admin.reports.hours', ['n' => $r['avg_turnaround']]) : __('admin.reports.none') }}</dd></div>
            <div><dt>{{ __('admin.reports.warranty_returns') }}</dt><dd>{{ number_format($r['warranty_returns']) }}</dd></div>
        </dl>
    </section>

    <div class="sy-three">
        @foreach ([
            [__('admin.reports.top_brands'), $r['top_brands'], fn ($v) => number_format($v)],
            [__('admin.reports.top_parts'), $r['top_parts'], fn ($v) => number_format($v)],
            [__('admin.reports.by_method'), collect($r['by_method'])->mapWithKeys(fn ($v, $k) => [PaymentMethod::tryFrom((string) $k)?->label() ?? __('admin.reports.none') => $v])->all(), fn ($v) => Money::format((int) $v)],
        ] as [$title, $rows, $fmt])
            <section class="ui-card">
                <header class="ui-card-head"><h2>{{ $title }}</h2></header>
                <div class="ui-card-body">
                    @php $max = max(1, ...array_values($rows ?: [1])); @endphp
                    @forelse ($rows as $label => $v)
                        <div class="sy-line"><span><bdi>{{ $label }}</bdi></span><b class="ui-n">{{ $fmt($v) }}</b></div>
                        {{-- inline-size: the bar grows from the inline start (right in Arabic, left in English) --}}
                        <div class="sy-bar"><div style="inline-size:{{ round($v * 100 / $max) }}%"></div></div>
                    @empty
                        <p class="ui-sub">{{ __('admin.reports.none') }}</p>
                    @endforelse
                </div>
            </section>
        @endforeach
    </div>

    <section class="ui-card" style="height: auto">
        <header class="ui-card-head"><h2>{{ __('admin.reports.technicians') }}</h2></header>
        @include('filament.partials.technicians', ['rows' => $r['technicians']])
    </section>
</x-filament-panels::page>
