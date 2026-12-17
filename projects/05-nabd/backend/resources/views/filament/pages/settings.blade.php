<x-filament-panels::page>
    <form wire:submit="save" class="space-y-6">
        {{ $this->form }}

        <div>
            <x-filament::button type="submit">{{ __('admin.actions.save') }}</x-filament::button>
        </div>
    </form>

    <p class="text-sm text-gray-500">{{ __('nabd.disclaimer') }}</p>
</x-filament-panels::page>
