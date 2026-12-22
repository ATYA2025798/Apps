@php
    use App\Filament\Resources\Subscribers\SubscriberResource;
    use App\Filament\Support\Fmt;
    $r = $this->getReport();
    $t = $r['profit']['totals'];
    $m = fn ($v) => $v === null ? '-' : Fmt::money((int) $v);
    $whole = max($t['revenue_minor'], $t['cost_minor'], 1);
    $overCap = ($t['sale_per_kwh_minor'] ?? 0) > $r['cap'];
@endphp
<x-filament-panels::page>
    <div class="mw-filters">
        <label>{{ __('admin.fields.from') }}<input type="date" lang="en-GB" wire:model.live="from"></label>
        <label>{{ __('admin.fields.to') }}<input type="date" lang="en-GB" wire:model.live="to"></label>
        <x-filament::button color="gray" wire:click="last4Weeks">{{ __('admin.reports.last_4_weeks') }}</x-filament::button>
        <x-filament::button color="gray" wire:click="thisMonth">{{ __('admin.reports.this_month') }}</x-filament::button>
        <x-filament::button color="gray" wire:click="lastMonth">{{ __('admin.reports.last_month') }}</x-filament::button>
        <x-filament::button tag="a" :href="$r['pdf']" target="_blank" icon="heroicon-o-printer">PDF</x-filament::button>
    </div>

    @if ($overCap)
        <p class="mw-warnline">{{ __('admin.cap.report', ['cap' => $m($r['cap'])]) }}</p>
    @endif

    {{-- Where the billed money goes: one bar for the whole revenue, then the same figures as a statement. --}}
    <div class="mw-split">
        <section class="mw-card">
            <div class="mw-card-head">
                <h2>{{ __('admin.reports.revenue') }}</h2>
                <p>{{ __('admin.reports.collected') }}: <span class="mw-n">{{ $m($t['collected_minor']) }}</span></p>
            </div>
            <div class="mw-card-body">
                <p class="mw-owed"><span class="mw-n">{{ $m($t['revenue_minor']) }}</span></p>
                <div class="mw-flow" aria-hidden="true">
                    <i class="mw-c-fuel" style="width: {{ $t['fuel_minor'] * 100 / $whole }}%"></i>
                    <i class="mw-c-exp" style="width: {{ $t['expenses_minor'] * 100 / $whole }}%"></i>
                    @if ($t['margin_minor'] > 0)
                        <i class="mw-c-margin" style="width: {{ $t['margin_minor'] * 100 / $whole }}%"></i>
                    @endif
                </div>
                <dl class="mw-lines">
                    <div><dt><i class="mw-c-fuel"></i>{{ __('admin.reports.fuel') }}</dt><dd class="mw-n">{{ $m($t['fuel_minor']) }}</dd></div>
                    <div><dt><i class="mw-c-exp"></i>{{ __('admin.reports.expenses') }}</dt><dd class="mw-n">{{ $m($t['expenses_minor']) }}</dd></div>
                    <div><dt><i class="mw-c-margin"></i>{{ __('admin.reports.margin') }}</dt><dd class="mw-n {{ $t['margin_minor'] < 0 ? 'mw-bad' : 'mw-good' }}">{{ $m($t['margin_minor']) }}</dd></div>
                </dl>
            </div>
        </section>

        <section class="mw-card">
            <div class="mw-card-head"><h2>{{ __('admin.price.title') }}</h2></div>
            <div class="mw-card-body">
                <dl class="mw-lines" style="margin-top: 0">
                    <div><dt>{{ __('admin.reports.kwh') }}</dt><dd class="mw-u">{{ number_format($t['kwh_billed']) }} kWh</dd></div>
                    <div><dt>{{ __('admin.reports.cost_per_kwh') }}</dt><dd class="mw-n">{{ $m($t['cost_per_kwh_minor']) }}</dd></div>
                    <div><dt>{{ __('admin.reports.sale_per_kwh') }}</dt><dd class="mw-n {{ $overCap ? 'mw-bad' : '' }}">{{ $m($t['sale_per_kwh_minor']) }}</dd></div>
                    <div><dt>{{ __('admin.price.cap') }}</dt><dd class="mw-n">{{ $m($r['cap']) }}</dd></div>
                </dl>
            </div>
        </section>
    </div>

    <section class="mw-card">
        <div class="mw-card-head">
            <h2>{{ __('admin.reports.by_source') }}</h2>
            <p>{{ __('admin.reports.shared_note', ['amount' => $m($r['profit']['shared_expenses_minor'])]) }}</p>
        </div>
        <div class="mw-table-scroll">
            <table class="mw-table">
                <thead><tr><th>{{ __('admin.fields.power_source') }}</th><th>{{ __('admin.reports.revenue') }}</th><th>{{ __('admin.reports.kwh') }}</th><th>{{ __('admin.reports.fuel') }}</th><th>{{ __('admin.reports.expenses') }}</th><th>{{ __('admin.reports.cost_per_kwh') }}</th><th>{{ __('admin.reports.sale_per_kwh') }}</th><th>{{ __('admin.reports.margin') }}</th></tr></thead>
                <tbody>
                @foreach ($r['profit']['rows'] as $row)
                    <tr>
                        <td>{{ $row['name'] }}</td>
                        <td><span class="mw-n">{{ $m($row['revenue_minor']) }}</span></td>
                        <td><span class="mw-n">{{ number_format($row['kwh_billed']) }}</span></td>
                        <td><span class="mw-n">{{ $m($row['fuel_minor']) }}</span></td>
                        <td><span class="mw-n">{{ $m($row['expenses_minor']) }}</span></td>
                        <td><span class="mw-n">{{ $m($row['cost_per_kwh_minor']) }}</span></td>
                        <td><span class="mw-n">{{ $m($row['sale_per_kwh_minor']) }}</span></td>
                        <td><b class="mw-n {{ $row['margin_minor'] < 0 ? 'mw-bad' : 'mw-good' }}">{{ $m($row['margin_minor']) }}</b></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <div class="mw-halves">
        <section class="mw-card">
            <div class="mw-card-head"><h2>{{ __('admin.reports.by_line') }}</h2></div>
            <div class="mw-table-scroll">
                <table class="mw-table">
                    <thead><tr><th>{{ __('admin.fields.line') }}</th><th>{{ __('admin.reports.subscribers') }}</th><th>{{ __('admin.reports.kwh') }}</th><th>{{ __('admin.reports.revenue') }}</th></tr></thead>
                    <tbody>
                    @foreach ($r['byLine'] as $l)
                        <tr><td>{{ $l['line'] }}<div class="mw-sub">{{ $l['source'] }}</div></td><td>{{ $l['subscribers'] }}</td><td>{{ number_format($l['kwh']) }}</td><td><span class="mw-n">{{ $m($l['revenue_minor']) }}</span></td></tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </section>
        <section class="mw-card">
            <div class="mw-card-head"><h2>{{ __('admin.reports.top_debtors') }}</h2></div>
            <div class="mw-table-scroll">
                <table class="mw-table">
                    <thead><tr><th>{{ __('admin.fields.subscriber') }}</th><th>{{ __('admin.fields.line') }}</th><th>{{ __('admin.fields.balance') }}</th></tr></thead>
                    <tbody>
                    @forelse ($r['debtors'] as $d)
                        <tr><td><a class="mw-link" href="{{ SubscriberResource::getUrl('view', ['record' => $d]) }}">{{ $d->name }}</a><div class="mw-sub">{{ $d->account_no }}</div></td><td>{{ $d->line?->name }}</td><td><b class="mw-n mw-bad">{{ $m($d->balance_minor) }}</b></td></tr>
                    @empty
                        <tr><td colspan="3" class="mw-sub">{{ __('admin.reports.no_debtors') }}</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-filament-panels::page>
