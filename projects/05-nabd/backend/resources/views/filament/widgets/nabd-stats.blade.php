<x-filament-widgets::widget wire:poll.30s>
    <dl class="nb-strip">
        <a href="{{ $url }}">
            <dt>{{ __('admin.widgets.open_requests') }}</dt>
            <dd>{{ number_format($open['open']) }}</dd>
            <p>{{ __('admin.widgets.open_requests_desc', ['c' => $open['critical'], 'm' => $open['missing']]) }}</p>
        </a>
        <div>
            <dt>{{ __('admin.widgets.avg_fulfilment') }}</dt>
            <dd>{{ $average }}</dd>
            <p>{{ __('admin.widgets.avg_fulfilment_desc') }}</p>
        </div>
        <div>
            <dt>{{ __('admin.widgets.eligible_donors') }}</dt>
            <dd>{{ number_format($eligible) }}</dd>
            <p>{{ __('admin.widgets.eligible_donors_desc') }}</p>
        </div>
        <div>
            <dt>{{ __('admin.widgets.donations_30') }}</dt>
            <dd>{{ number_format($donations) }}</dd>
            <p>{{ __('admin.widgets.donations_30_desc') }}</p>
        </div>
    </dl>
</x-filament-widgets::widget>