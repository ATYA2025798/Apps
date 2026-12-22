<x-filament-widgets::widget wire:poll.60s>
    <x-slip :title="__('admin.widgets.till_today')" :s="$s" :outstanding="$outstanding" />
</x-filament-widgets::widget>