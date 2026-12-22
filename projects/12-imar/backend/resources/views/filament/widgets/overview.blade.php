@use('App\Filament\Support\Fmt')
<x-filament-widgets::widget wire:poll.60s>
    <section class="ui-card im-figures" style="display: grid">
        <a href="{{ $urls['units'] }}"><span>{{ __('admin.widgets.units') }}</span><b>{{ number_format($units) }}</b>{{ __('admin.widgets.people_in', ['count' => number_format($people)]) }}</a>
        @if ($staff)
            <a href="{{ $urls['waiting'] }}"><span>{{ __('admin.widgets.awaiting_review') }}</span><b>{{ number_format($waiting) }}</b>{{ __('admin.widgets.awaiting_review_desc') }}</a>
            <a href="{{ $urls['flags'] }}"><span>{{ __('admin.widgets.open_flags') }}</span><b>{{ number_format($flags) }}</b>{{ __('admin.widgets.open_flags_desc') }}</a>
        @endif
        <div><span>{{ __('admin.widgets.cost') }}</span><b>{{ Fmt::short($estimated) }}</b>{{ __('admin.widgets.cost_desc') }}</div>
        <div><span>{{ __('admin.widgets.funded') }}</span><b>{{ Fmt::short($funded) }}</b>{{ __('admin.widgets.funded_desc', ['pct' => $percent]) }}</div>
    </section>
</x-filament-widgets::widget>
