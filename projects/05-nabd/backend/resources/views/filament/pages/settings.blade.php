<x-filament-panels::page>
    <form wire:submit="save" class="nb-form">
        {{ $this->form }}

        <div>
            <x-filament::button type="submit">{{ __('admin.actions.save') }}</x-filament::button>
        </div>
    </form>

    <p class="nb-note">{{ __('nabd.disclaimer') }}</p>
</x-filament-panels::page>
