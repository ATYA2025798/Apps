<x-filament-widgets::widget style="height: 100%">
    <section class="ui-card">
        <div class="ui-card-head"><h2>{{ __('admin.widgets.pace') }}</h2></div>
        <div class="ui-card-body">
            <p class="ui-sub">{{ __('admin.widgets.success_rate') }}</p>
            <p class="ui-figure">{{ $rate !== null ? $rate.'%' : __('admin.widgets.no_deliveries') }}</p>
            <p class="ui-sub" style="margin-bottom: 1.25rem">{{ __('admin.widgets.success_rate_desc') }}</p>
            <dl class="ui-lines" style="margin-top: auto">
                <div><dt>{{ __('admin.widgets.avg_delivery') }}</dt><dd>{{ $minutes !== null ? __('admin.widgets.minutes', ['n' => $minutes]) : '-' }}</dd></div>
                <div><dt>{{ __('admin.widgets.created_today') }}</dt><dd>{{ number_format($created) }}</dd></div>
                <div><dt>{{ __('admin.widgets.returned_today') }}</dt><dd>{{ number_format($returned) }}</dd></div>
            </dl>
        </div>
    </section>
</x-filament-widgets::widget>
