<x-filament-widgets::widget>
    <section class="ui-card">
        <header class="ui-card-head"><h2>{{ __('admin.widgets.month') }}</h2></header>
        <dl class="ac-figures">
            <div><dt>{{ __('admin.widgets.month_revenue') }}</dt><dd><bdi dir="ltr">{{ $revenue }} ₪</bdi></dd><dd>{{ __('admin.widgets.month_revenue_desc') }}</dd></div>
            <div><dt>{{ __('admin.widgets.active_students') }}</dt><dd>{{ number_format($students) }}</dd><dd>{{ trans_choice('admin.widgets.in_groups', $groups) }}</dd></div>
            <div @if ($overdue['count']) data-bad @endif>
                <dt>{{ __('admin.widgets.overdue') }}</dt><dd>{{ number_format($overdue['count']) }}</dd>
                <dd>@if ($overdue['count'])<a class="ui-link" href="{{ $installments }}">{{ __('admin.widgets.overdue_link', ['amount' => number_format($overdue['amount_ils'] / 100)]) }}</a>@else{{ __('admin.widgets.none_overdue') }}@endif</dd>
            </div>
        </dl>
    </section>
</x-filament-widgets::widget>
