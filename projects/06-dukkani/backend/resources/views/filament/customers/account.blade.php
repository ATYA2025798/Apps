@php($c = $getRecord())
@php($balance = $c->balanceMinor())
@php($limit = $c->credit_limit_minor)
@php($over = $limit !== null && $balance > $limit)
<section class="ui-card dk-account">
    <div>
        <p>{{ $balance > 0 ? __('admin.account.owes') : ($balance < 0 ? __('admin.account.in_credit') : __('admin.account.settled')) }}</p>
        <strong>{{ App\Filament\Support\Fmt::money(abs($balance)) }}</strong>
        @if ($limit)
            <div class="dk-limit" style="--f: {{ round(min(1, max(0, $balance) / $limit), 3) }};@if ($over) --c: var(--ui-bad)@endif"></div>
        @endif
        <p>{{ match (true) {
            $limit === null => __('admin.account.no_limit'),
            $over => __('admin.widgets.over_by', ['amount' => App\Filament\Support\Fmt::money($balance - $limit)]),
            default => __('admin.account.left', ['amount' => App\Filament\Support\Fmt::money($limit - max(0, $balance)), 'limit' => App\Filament\Support\Fmt::money($limit)]),
        } }}</p>
    </div>
    <div>
        <dl><dt>{{ __('admin.fields.phone') }}</dt><dd>@if ($c->phone)<bdi dir="ltr">{{ $c->phone }}</bdi>@else{{ __('admin.account.none') }}@endif</dd></dl>
        <dl><dt>{{ __('admin.fields.statement_link') }}</dt><dd><a class="ui-link" href="{{ $c->statementUrl() }}" target="_blank" rel="noopener">{{ __('admin.account.open_statement') }}</a></dd></dl>
        @if ($c->notes)
            <dl style="grid-column: 1 / -1"><dt>{{ __('admin.fields.notes') }}</dt><dd>{{ $c->notes }}</dd></dl>
        @endif
    </div>
</section>