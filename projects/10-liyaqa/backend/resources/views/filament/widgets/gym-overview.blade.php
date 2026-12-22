<x-filament-widgets::widget>
    <section class="ui-card">
        <div class="lq-figures">
            <a href="{{ $membersUrl }}"><span>{{ __('admin.widgets.active_members') }}</span><b>{{ number_format($members['active']) }}</b>{{ __('admin.widgets.active_members_desc', ['frozen' => $members['frozen'], 'expiring' => $members['expiring']]) }}</a>
            <a href="{{ $paymentsUrl }}"><span>{{ __('admin.widgets.revenue_month') }}</span><b>{{ $revenue }}</b>{{ trans_choice('admin.widgets.revenue_month_desc', $payments) }}</a>
            <div><span>{{ __('admin.widgets.bookings_today') }}</span><b>{{ number_format($bookings['bookings']) }}</b>{{ trans_choice('admin.widgets.bookings_today_desc', $bookings['sessions']) }}</div>
        </div>
    </section>
</x-filament-widgets::widget>