@use('App\Filament\Support\Fmt')
@php($r = $this->getReport())
@php($s = $r['summary'])
@php($later = max(0, $s['at_risk_cost_minor'] - $s['d30_cost_minor'] - $s['d90_cost_minor']))
<x-filament-panels::page>
    <div class="dw-tools">
        <div class="dw-pick" role="group" aria-label="{{ __('admin.fields.expiry_band') }}">
            @foreach ([30, 90, 180] as $d)
                <button type="button" wire:click="$set('days', {{ $d }})" aria-pressed="{{ $days === $d ? 'true' : 'false' }}">{{ __('admin.reports.within_days', ['n' => $d]) }}</button>
            @endforeach
        </div>
        @if ($r['pharmacies'])
            <select wire:model.live="pharmacy" aria-label="{{ __('admin.resources.pharmacy.one') }}">
                <option value="">{{ __('admin.reports.all_pharmacies') }}</option>
                @foreach ($r['pharmacies'] as $id => $name)
                    <option value="{{ $id }}">{{ $name }}</option>
                @endforeach
            </select>
        @endif
    </div>

    <section class="ui-card dw-risk">
        <p>{{ __('admin.reports.at_risk_cost') }}</p>
        <b>{{ Fmt::money($s['at_risk_cost_minor']) }}</b>
        @if ($s['at_risk_cost_minor'])
            <div class="dw-split" aria-hidden="true">
                @foreach (['d30' => $s['d30_cost_minor'], 'd90' => $s['d90_cost_minor'], 'later' => $later] as $part => $v)
                    @if ($v)<i data-part="{{ $part }}" style="flex: {{ $v }} 1 0"></i>@endif
                @endforeach
            </div>
        @endif
        <dl class="dw-parts">
            <div data-part="d30"><dt>{{ __('admin.reports.d30_cost') }}</dt><dd>{{ Fmt::money($s['d30_cost_minor']) }}</dd></div>
            @if ($days > 30)<div data-part="d90"><dt>{{ __('admin.reports.d90_cost') }}</dt><dd>{{ Fmt::money($s['d90_cost_minor']) }}</dd></div>@endif
            @if ($days > 90)<div data-part="later"><dt>{{ __('admin.reports.later_cost') }}</dt><dd>{{ Fmt::money($later) }}</dd></div>@endif
        </dl>
    </section>

    <section class="ui-card" style="height: auto">
        <div class="ui-card-head">
            <h3>{{ __('admin.reports.batches_list') }}</h3>
            <p class="ui-sub">{{ __('admin.reports.totals', ['batches' => number_format($s['batches']), 'packs' => number_format($s['at_risk_packs']), 'sale' => Fmt::money($s['at_risk_sale_minor'])]) }}</p>
        </div>
        @if ($r['rows']->isEmpty())
            <p class="dw-empty">{{ __('admin.reports.nothing_expiring') }}</p>
        @else
            <div class="dw-scroll">
                <table class="dw-table">
                    <thead><tr>
                        <th>{{ __('admin.fields.expiry_date') }}</th>
                        <th>{{ __('admin.resources.medicine.one') }}</th>
                        @if ($r['pharmacies'])<th>{{ __('admin.resources.pharmacy.one') }}</th>@endif
                        <th>{{ __('admin.fields.batch_no') }}</th>
                        <th>{{ __('admin.fields.quantity') }}</th><th>{{ __('admin.fields.purchase_price') }}</th><th>{{ __('admin.reports.value_cost') }}</th>
                    </tr></thead>
                    <tbody>
                    @foreach ($r['rows'] as $b)
                        <tr>
                            <td data-num>{{ Fmt::life($b->expiry_date) }}</td>
                            <td><strong>{{ Fmt::medicine($b->medicine) }}</strong></td>
                            @if ($r['pharmacies'])<td>{{ $b->pharmacy?->name }}</td>@endif
                            <td data-num><bdi>{{ $b->batch_no }}</bdi></td>
                            <td data-num>{{ $b->quantity }}</td>
                            <td data-num>{{ Fmt::money($b->purchase_price_minor) }}</td>
                            <td data-num><strong>{{ Fmt::money($b->quantity * $b->purchase_price_minor) }}</strong></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</x-filament-panels::page>
