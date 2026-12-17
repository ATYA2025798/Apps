@php use App\Support\Money; use App\Enums\PaymentMethod; @endphp
<x-filament-panels::page>
    <div style="display:flex;gap:12px;flex-wrap:wrap;align-items:end">
        <label class="text-sm">{{ __('admin.reports.from') }}
            <x-filament::input.wrapper><x-filament::input type="date" wire:model.live="from" /></x-filament::input.wrapper></label>
        <label class="text-sm">{{ __('admin.reports.to') }}
            <x-filament::input.wrapper><x-filament::input type="date" wire:model.live="to" /></x-filament::input.wrapper></label>
    </div>

    @php
        $cards = [
            [__('admin.reports.tickets_received'), number_format($r['received'])],
            [__('admin.reports.delivered'), number_format($r['delivered'])],
            [__('admin.reports.revenue'), Money::format($r['revenue'])],
            [__('admin.reports.gross_profit'), Money::format($r['gross_profit'])],
            [__('admin.reports.labor'), Money::format($r['labor'])],
            [__('admin.reports.parts_sales'), Money::format($r['parts_sales'])],
            [__('admin.reports.parts_cost'), Money::format($r['parts_cost'])],
            [__('admin.reports.approval_rate'), $r['approval_rate'] !== null ? $r['approval_rate'].'%' : '—'],
            [__('admin.reports.avg_turnaround'), $r['avg_turnaround'] !== null ? __('admin.reports.hours', ['n' => $r['avg_turnaround']]) : '—'],
            [__('admin.reports.warranty_returns'), number_format($r['warranty_returns'])],
        ];
    @endphp
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:12px">
        @foreach ($cards as [$label, $value])
            <x-filament::section compact>
                <div class="text-sm text-gray-500">{{ $label }}</div>
                <div style="font-size:1.4rem;font-weight:700">{{ $value }}</div>
            </x-filament::section>
        @endforeach
    </div>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:12px">
        @foreach ([
            [__('admin.reports.top_brands'), $r['top_brands'], fn ($v) => number_format($v)],
            [__('admin.reports.top_parts'), $r['top_parts'], fn ($v) => number_format($v)],
            [__('admin.reports.by_method'), collect($r['by_method'])->mapWithKeys(fn ($v, $k) => [PaymentMethod::tryFrom((string) $k)?->label() ?? '—' => $v])->all(), fn ($v) => Money::format((int) $v)],
        ] as [$title, $rows, $fmt])
            <x-filament::section :heading="$title">
                @php $max = max(1, ...array_values($rows ?: [1])); @endphp
                @forelse ($rows as $label => $v)
                    <div class="text-sm" style="margin-bottom:6px">
                        <div style="display:flex;justify-content:space-between"><span>{{ $label }}</span><b>{{ $fmt($v) }}</b></div>
                        {{-- flex row + inline-size: the bar grows from the inline start (right in Arabic, left in English) --}}
                        <div class="sy-bar" style="display:flex;justify-content:flex-start;block-size:6px;background:rgba(148,163,184,.25);border-radius:99px"><div style="flex:none;block-size:6px;border-radius:99px;background:#06B6D4;inline-size:{{ round($v * 100 / $max) }}%"></div></div>
                    </div>
                @empty
                    <p class="text-sm text-gray-500">—</p>
                @endforelse
            </x-filament::section>
        @endforeach
    </div>

    <x-filament::section :heading="__('admin.reports.technicians')">
        <table style="width:100%" class="text-sm">
            <thead><tr class="text-gray-500"><th style="text-align:start">{{ __('admin.fields.technician') }}</th><th style="text-align:start">{{ __('admin.widgets.open_tickets') }}</th><th style="text-align:start">{{ __('admin.widgets.repaired') }}</th><th style="text-align:start">{{ __('admin.widgets.avg_hours') }}</th></tr></thead>
            <tbody>
            @foreach ($r['technicians'] as $t)
                <tr><td style="padding:4px 0;font-weight:600">{{ $t['name'] }}</td><td>{{ $t['open'] }}</td><td>{{ $t['repaired'] }}</td><td>{{ $t['avg_hours'] ?? '—' }}</td></tr>
            @endforeach
            </tbody>
        </table>
    </x-filament::section>
</x-filament-panels::page>
