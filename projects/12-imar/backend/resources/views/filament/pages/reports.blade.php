@use('App\Enums\CaseStage')
@use('App\Enums\DamageLevel')
@use('App\Filament\Support\Fmt')
<x-filament-panels::page>
    <section class="ui-card" style="height: auto">
        <div class="ui-card-head"><h2>{{ __('admin.reports.by_area') }}</h2></div>
        <div class="im-scroll">
            <table class="im-table">
                <thead><tr>
                    <th>{{ __('admin.fields.area') }}</th><th>{{ __('admin.fields.damage_level') }}</th>
                    @foreach (DamageLevel::cases() as $d)<th>{{ $d->label() }}</th>@endforeach
                    <th>{{ __('admin.resources.case.many') }}</th><th>{{ __('admin.reports.people') }}</th><th>{{ __('admin.reports.delivered') }}</th>
                    <th>{{ __('admin.fields.estimated_cost') }}</th><th>{{ __('admin.fields.funded_amount') }}</th>
                </tr></thead>
                <tbody>
                @foreach ($byArea as $r)
                    <tr>
                        <td><strong>{{ $r['area'] }}</strong><small><bdi>{{ $r['code'] }}</bdi></small></td>
                        <td><span class="im-share" aria-hidden="true">@foreach (DamageLevel::cases() as $d)@if ($r[$d->value])<i style="flex: {{ $r[$d->value] }}; background: {{ $d->hex() }}"></i>@endif @endforeach</span></td>
                        @foreach (DamageLevel::cases() as $d)<td>{{ $r[$d->value] }}</td>@endforeach
                        <td>{{ $r['cases'] }}</td><td>{{ number_format($r['people']) }}</td><td>{{ $r['delivered'] }}</td>
                        <td>{{ Fmt::whole($r['estimated']) }}</td>
                        <td><span class="im-fund">{{ Fmt::whole($r['funded']) }}<i><u style="width: {{ $r['estimated'] ? min(100, round($r['funded'] / $r['estimated'] * 100)) : 0 }}%"></u></i></span></td>
                    </tr>
                @endforeach
                </tbody>
                <tfoot><tr>
                    <td colspan="2">{{ __('admin.reports.total') }}</td>
                    @foreach ([...array_column(DamageLevel::cases(), 'value'), 'cases', 'people', 'delivered'] as $k)<td>{{ number_format($byArea->sum($k)) }}</td>@endforeach
                    <td>{{ Fmt::whole((int) $byArea->sum('estimated')) }}</td><td>{{ Fmt::whole((int) $byArea->sum('funded')) }}</td>
                </tr></tfoot>
            </table>
        </div>
    </section>

    <section class="ui-card" style="height: auto">
        <div class="ui-card-head"><h2>{{ __('admin.reports.by_partner') }}</h2></div>
        <div class="im-scroll">
            <table class="im-table">
                <thead><tr>
                    <th>{{ __('admin.fields.partner') }}</th><th>{{ __('admin.resources.case.many') }}</th>
                    <th>{{ CaseStage::InProgress->label() }}</th><th>{{ __('admin.reports.delivered') }}</th>
                    <th>{{ __('admin.fields.estimated_cost') }}</th><th>{{ __('admin.fields.allocated_total') }}</th>
                </tr></thead>
                <tbody>
                @forelse ($byPartner as $r)
                    <tr><td><strong>{{ $r['partner'] }}</strong><small>{{ $r['type'] }}</small></td><td>{{ $r['cases'] }}</td><td>{{ $r['in_progress'] }}</td><td>{{ $r['delivered'] }}</td>
                        <td>{{ Fmt::whole((int) $r['estimated']) }}</td><td>{{ Fmt::whole((int) $r['allocated']) }}</td></tr>
                @empty
                    <tr><td colspan="6">{{ __('admin.reports.no_partners') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="ui-card" style="height: auto">
        <div class="ui-card-head"><h2>{{ __('admin.reports.export') }}</h2><p>{{ __('admin.reports.export_help') }}</p></div>
        <div class="ui-card-body">
            <div class="im-tools">
                <label>{{ __('admin.fields.area') }}
                    <select wire:model.live="areaId"><option value="">{{ __('admin.board.all_areas') }}</option>
                        @foreach ($areas as $a)<option value="{{ $a->id }}">{{ $a->label() }}</option>@endforeach</select></label>
                <label>{{ __('admin.fields.partner') }}
                    <select wire:model.live="partnerId"><option value="">{{ __('admin.reports.all_partners') }}</option>
                        @foreach ($partners as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></label>
                <label>{{ __('admin.fields.stage') }}
                    <select wire:model.live="stage"><option value="">{{ __('admin.map.all_stages') }}</option>
                        @foreach ($stages as $s)<option value="{{ $s->value }}">{{ $s->label() }}</option>@endforeach</select></label>
                <a class="im-button" href="{{ $this->exportUrl() }}">{{ __('admin.reports.download_csv') }}</a>
            </div>
        </div>
    </section>
</x-filament-panels::page>
