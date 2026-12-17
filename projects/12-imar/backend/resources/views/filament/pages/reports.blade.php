@php($m = fn ($v) => \App\Support\Money::format((int) $v))
<x-filament-panels::page>
    <style>
        .ir-table { width:100%; border-collapse:collapse; font-size:.86rem; }
        .ir-table th, .ir-table td { padding:.45rem .55rem; border-bottom:1px solid rgb(120 113 108 / .2); text-align:start; white-space:nowrap; }
        .ir-table th { font-weight:700; background: rgb(154 52 18 / .06); }
        .ir-table tfoot td { font-weight:800; }
        .ir-wrap { overflow-x:auto; border:1px solid rgb(120 113 108 / .25); border-radius:.8rem; }
        .ir-export { display:flex; flex-wrap:wrap; gap:.6rem; align-items:end; }
        .ir-export select { border:1px solid rgb(120 113 108 / .35); border-radius:.5rem; padding:.3rem .5rem; background:transparent; }
        .ir-btn { background:#9A3412; color:#fff; border-radius:.5rem; padding:.45rem .9rem; font-weight:700; }
    </style>

    <x-filament::section :heading="__('admin.reports.by_area')">
        <div class="ir-wrap">
            <table class="ir-table">
                <thead><tr>
                    <th>{{ __('admin.fields.area') }}</th>
                    @foreach (\App\Enums\DamageLevel::cases() as $d)<th>{{ $d->label() }}</th>@endforeach
                    <th>{{ __('admin.resources.case.many') }}</th><th>{{ __('admin.reports.people') }}</th><th>{{ __('admin.reports.delivered') }}</th>
                    <th>{{ __('admin.fields.estimated_cost') }}</th><th>{{ __('admin.fields.funded_amount') }}</th>
                </tr></thead>
                <tbody>
                @foreach ($byArea as $r)
                    <tr>
                        <td><b>{{ $r['code'] }}</b> {{ $r['area'] }}</td>
                        <td>{{ $r['total'] }}</td><td>{{ $r['severe'] }}</td><td>{{ $r['partial'] }}</td><td>{{ $r['minor'] }}</td><td>{{ $r['none'] }}</td>
                        <td>{{ $r['cases'] }}</td><td>{{ number_format($r['people']) }}</td><td>{{ $r['delivered'] }}</td>
                        <td>{{ $m($r['estimated']) }}</td><td>{{ $m($r['funded']) }}</td>
                    </tr>
                @endforeach
                </tbody>
                <tfoot><tr>
                    <td>{{ __('admin.reports.total') }}</td>
                    @foreach (['total', 'severe', 'partial', 'minor', 'none', 'cases'] as $k)<td>{{ number_format($byArea->sum($k)) }}</td>@endforeach
                    <td>{{ number_format($byArea->sum('people')) }}</td><td>{{ number_format($byArea->sum('delivered')) }}</td>
                    <td>{{ $m($byArea->sum('estimated')) }}</td><td>{{ $m($byArea->sum('funded')) }}</td>
                </tr></tfoot>
            </table>
        </div>
    </x-filament::section>

    <x-filament::section :heading="__('admin.reports.by_partner')">
        <div class="ir-wrap">
            <table class="ir-table">
                <thead><tr>
                    <th>{{ __('admin.fields.partner') }}</th><th>{{ __('admin.fields.partner_type') }}</th><th>{{ __('admin.resources.case.many') }}</th>
                    <th>{{ \App\Enums\CaseStage::InProgress->label() }}</th><th>{{ __('admin.reports.delivered') }}</th>
                    <th>{{ __('admin.fields.estimated_cost') }}</th><th>{{ __('admin.fields.allocated_total') }}</th>
                </tr></thead>
                <tbody>
                @forelse ($byPartner as $r)
                    <tr><td><b>{{ $r['partner'] }}</b></td><td>{{ $r['type'] }}</td><td>{{ $r['cases'] }}</td><td>{{ $r['in_progress'] }}</td><td>{{ $r['delivered'] }}</td>
                        <td>{{ $m($r['estimated']) }}</td><td>{{ $m($r['allocated']) }}</td></tr>
                @empty
                    <tr><td colspan="7" style="opacity:.7">—</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </x-filament::section>

    <x-filament::section :heading="__('admin.reports.export')" :description="__('admin.reports.export_help')">
        <div class="ir-export">
            <label>{{ __('admin.fields.area') }}<br>
                <select wire:model.live="areaId"><option value="">{{ __('admin.board.all_areas') }}</option>
                    @foreach ($areas as $a)<option value="{{ $a->id }}">{{ $a->label() }}</option>@endforeach</select></label>
            <label>{{ __('admin.fields.partner') }}<br>
                <select wire:model.live="partnerId"><option value="">{{ __('admin.reports.all_partners') }}</option>
                    @foreach ($partners as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></label>
            <label>{{ __('admin.fields.stage') }}<br>
                <select wire:model.live="stage"><option value="">{{ __('admin.map.all_stages') }}</option>
                    @foreach ($stages as $s)<option value="{{ $s->value }}">{{ $s->label() }}</option>@endforeach</select></label>
            <a class="ir-btn" href="{{ $this->exportUrl() }}">{{ __('admin.reports.download_csv') }}</a>
        </div>
    </x-filament::section>
</x-filament-panels::page>
