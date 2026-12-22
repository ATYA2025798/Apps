<x-filament-widgets::widget>
    <section class="ui-card">
        <header class="ui-card-head"><h2>{{ __('admin.widgets.technicians') }}</h2></header>
        @include('filament.partials.technicians', ['rows' => $rows])
    </section>
</x-filament-widgets::widget>
