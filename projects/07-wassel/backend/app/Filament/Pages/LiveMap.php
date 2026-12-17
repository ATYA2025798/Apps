<?php

namespace App\Filament\Pages;

use App\Enums\OrderStatus;
use App\Models\Driver;
use App\Models\Zone;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;

/**
 * Spec §5 "Live Map" (Leaflet + OpenStreetMap). Shows only drivers who are on the way with a fresh position —
 * nobody is tracked outside deliveries. Updates on "driver.moved" events and every 15 s.
 */
class LiveMap extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMap;

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.live-map';

    protected Width|string|null $maxContentWidth = Width::Full;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.operations');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.map.title');
    }

    public function getTitle(): string
    {
        return __('admin.map.title');
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->isStaff() ?? false;
    }

    /** @return array{drivers: list<array<string, mixed>>, zones: list<array<string, mixed>>} */
    public function points(): array
    {
        $fresh = now()->subMinutes((int) config('wassel.location_fresh_minutes'));
        $drivers = Driver::query()->active()->whereNotNull('last_lat')->where('last_location_at', '>=', $fresh)
            ->whereHas('orders', fn ($q) => $q->where('status', OrderStatus::OnTheWay))
            ->with(['orders' => fn ($q) => $q->where('status', OrderStatus::OnTheWay)->with('zone')])->get();

        return [
            'drivers' => $drivers->map(fn (Driver $d) => [
                'id' => $d->id, 'name' => $d->name, 'lat' => $d->last_lat, 'lng' => $d->last_lng,
                'ago' => $d->last_location_at->diffForHumans(),
                'orders' => $d->orders->map(fn ($o) => $o->number.' → '.$o->zone?->name)->implode('، '),
            ])->values()->all(),
            'zones' => Zone::query()->active()->whereNotNull('center_lat')->get()->map(fn (Zone $z) => [
                'name' => $z->name, 'lat' => $z->center_lat, 'lng' => $z->center_lng, 'polygon' => $z->polygon,
            ])->values()->all(),
        ];
    }
}
