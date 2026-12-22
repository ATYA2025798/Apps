<x-filament-widgets::widget>
    <section class="ui-card">
        <header class="ui-card-head"><h2>{{ __('admin.widgets.starting_soon') }}</h2></header>
        <ul class="ac-soon">
            @forelse ($rows as $r)
                <li>
                    <a href="{{ $r['url'] }}">
                        <strong>{{ $r['group']->course->title }}</strong>
                        <span>{{ trans_choice('admin.widgets.starts_in', $r['days']) }}{{ __('admin.widgets.with', ['trainer' => $r['group']->trainer->name]) }}</span>
                        @include('filament.partials.seats', ['filled' => $r['taken'], 'all' => $r['group']->capacity, 'kind' => 'taken'])
                        <small>{{ __('admin.widgets.seats_taken', ['taken' => $r['taken'], 'all' => $r['group']->capacity]) }}</small>
                    </a>
                </li>
            @empty
                <li class="ac-empty">{{ __('admin.widgets.no_soon') }}</li>
            @endforelse
        </ul>
    </section>
</x-filament-widgets::widget>
