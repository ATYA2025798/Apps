<x-filament-widgets::widget>
    <section class="ui-card" aria-labelledby="dk-book-title">
        <header class="ui-card-head">
            <h2 id="dk-book-title">{{ __('admin.widgets.debt_book') }}</h2>
            <a href="{{ $all }}">{{ __('admin.widgets.whole_book') }}</a>
        </header>
        @if ($customers->isEmpty())
            <p class="dk-none">{{ __('admin.widgets.no_debts') }}</p>
        @else
            <ol class="dk-book">
                @foreach ($customers as $c)
                    @php($limit = $c->credit_limit_minor)
                    @php($over = $limit === null ? 0 : $c->balanceMinor() - $limit)
                    <li>
                        <a href="{{ App\Filament\Resources\Customers\CustomerResource::getUrl('view', ['record' => $c]) }}">
                            <i>{{ $loop->iteration }}</i>
                            <span>
                                <strong>{{ $c->name }}</strong>
                                <small @class(['dk-over' => $over > 0])>{{ match (true) {
                                    $over > 0 => __('admin.widgets.over_by', ['amount' => App\Filament\Support\Fmt::money($over)]),
                                    $limit === null => __('admin.fields.no_limit'),
                                    default => __('admin.widgets.limit_is', ['amount' => App\Filament\Support\Fmt::money($limit)]),
                                } }}</small>
                            </span>
                            <b>{{ App\Filament\Support\Fmt::money($c->balanceMinor()) }}</b>
                        </a>
                    </li>
                @endforeach
            </ol>
        @endif
    </section>
</x-filament-widgets::widget>