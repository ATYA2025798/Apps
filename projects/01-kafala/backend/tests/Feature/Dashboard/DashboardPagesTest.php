<?php

use Livewire\Livewire;

it('renders list pages', function (string $page) {
    $this->actingAs(admin());
    Livewire::test($page)->assertOk();
})->with([
    App\Filament\Resources\Orphans\Pages\ListOrphans::class,
    App\Filament\Resources\Deliveries\Pages\ListDeliveries::class,
    App\Filament\Resources\Payments\Pages\ListPayments::class,
]);
