<x-filament-widgets::widget>
    <section class="ui-card" aria-labelledby="dk-best-title">
        <header class="ui-card-head">
            <h2 id="dk-best-title">{{ __('admin.widgets.top_products') }}</h2>
            <p>{{ __('admin.widgets.last_30') }}</p>
        </header>
        <x-best-sellers :rows="$this->getRows()" />
    </section>
</x-filament-widgets::widget>