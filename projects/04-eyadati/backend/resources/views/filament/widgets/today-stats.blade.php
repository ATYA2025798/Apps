<x-filament-widgets::widget wire:poll.30s>
    <dl class="ey-strip">
        <{{ $urls['patients'] ? 'a href='.$urls['patients'] : 'div' }}>
            <dt>{{ __('admin.widgets.patients_today') }}</dt>
            <dd><b>{{ number_format($patients['total']) }}</b></dd>
            <p>{{ __('admin.widgets.patients_today_desc', $patients) }}</p>
        </{{ $urls['patients'] ? 'a' : 'div' }}>
        <div>
            <dt>{{ __('admin.widgets.avg_wait') }}</dt>
            <dd><b>{{ $wait ?? __('admin.widgets.none') }}</b>@if ($wait !== null) <small>{{ __('admin.widgets.minute') }}</small>@endif</dd>
            <p>{{ __('admin.widgets.avg_wait_desc') }}</p>
        </div>
        <div>
            <dt>{{ __('admin.widgets.no_show_rate') }}</dt>
            <dd><b class="ui-n">{{ $noShow['rate'] === null ? __('admin.widgets.none') : $noShow['rate'].'%' }}</b></dd>
            <p>{{ __('admin.widgets.no_show_desc', ['n' => number_format($noShow['no_show']), 'total' => number_format($noShow['total'])]) }}</p>
        </div>
        <{{ $urls['appointments'] ? 'a href='.$urls['appointments'] : 'div' }}>
            <dt>{{ __('admin.widgets.booked_today') }}</dt>
            <dd><b>{{ number_format($booked['total']) }}</b></dd>
            <p>{{ __('admin.widgets.booked_today_desc', ['n' => number_format($booked['pending'])]) }}</p>
        </{{ $urls['appointments'] ? 'a' : 'div' }}>
    </dl>
</x-filament-widgets::widget>
