@php($s = $getRecord())
@php($m = fn (int $v) => App\Filament\Support\Fmt::money($v))
<div class="dk-sale">
    <div class="dk-slip-wrap">
        <section class="dk-slip">
            <header>
                <h2>{{ $s->shop->name }}</h2>
                <p>{{ $s->number }}، {{ App\Filament\Support\Fmt::local($s->sold_at) }}</p>
            </header>
            <ul>
                @foreach ($s->items as $i)
                    <li>
                        <span>{{ $i->name }}<small>{{ App\Filament\Support\Fmt::qty($i->qty_milli) }} × {{ $m($i->unit_price_minor) }}</small></span>
                        <span class="ui-n">{{ $m($i->line_total_minor) }}</span>
                    </li>
                @endforeach
            </ul>
            <dl>
                @if ($s->discount_minor)
                    <div><dt>{{ __('admin.fields.discount') }}</dt><dd>{{ $m(-$s->discount_minor) }}</dd></div>
                @endif
                <div class="dk-total"><dt>{{ __('admin.fields.total') }}</dt><dd>{{ $m($s->total_minor) }}</dd></div>
                @foreach ([['cash', $s->paid_cash_minor], ['app', $s->paid_app_minor], ['debt', $s->debt_minor]] as [$way, $amount])
                    @if ($amount)
                        <div><dt>{{ __('enums.payment_method.'.$way) }}</dt><dd>{{ $m($amount) }}</dd></div>
                    @endif
                @endforeach
                @if ($s->cash_foreign_minor)
                    <div><dt>{{ __('admin.fields.paid_in') }}</dt><dd>{{ App\Filament\Support\Fmt::money($s->cash_foreign_minor, $s->currency) }} × {{ rtrim(rtrim((string) $s->exchange_rate, '0'), '.') }}</dd></div>
                @endif
            </dl>
        </section>
    </div>
    <section class="ui-card">
        <header class="ui-card-head"><h2>{{ __('admin.sections.behind_sale') }}</h2></header>
        <div class="ui-card-body">
            @if ($s->limit_override === App\Enums\LimitOverride::Unverified && ! $s->reviewed_at)
                <p class="dk-review">{{ __('admin.widgets.needs_review_desc') }}</p>
            @endif
            <dl class="ui-lines">
                <div><dt>{{ __('admin.fields.profit') }}</dt><dd>{{ $m($s->profitMinor()) }}</dd></div>
                <div><dt>{{ __('admin.fields.cashier') }}</dt><dd>{{ $s->cashier->name }}</dd></div>
                <div><dt>{{ __('admin.resources.customer.one') }}</dt><dd>@if ($s->customer)<a class="ui-link" href="{{ App\Filament\Resources\Customers\CustomerResource::getUrl('view', ['record' => $s->customer]) }}">{{ $s->customer->name }}</a>@else{{ __('admin.account.walk_in') }}@endif</dd></div>
                <div><dt>{{ __('admin.fields.limit_override') }}</dt><dd>{{ $s->limit_override->label() }}</dd></div>
                <div><dt>{{ __('admin.fields.recorded') }}</dt><dd>{{ $s->created_offline ? __('admin.account.offline') : __('admin.account.online') }}</dd></div>
                @if ($s->reviewed_at)
                    <div><dt>{{ __('admin.fields.reviewed_at') }}</dt><dd>{{ App\Filament\Support\Fmt::local($s->reviewed_at) }}</dd></div>
                @endif
            </dl>
        </div>
    </section>
</div>