<?php

namespace App\Filament\Concerns;

/** Resource labels and navigation group from lang/{ar,en}/admin.php. */
trait LocalizedResource
{
    abstract protected static function labelKey(): string;

    abstract protected static function groupKey(): string;

    public static function getModelLabel(): string
    {
        return __('admin.resources.'.static::labelKey().'.one');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.'.static::labelKey().'.many');
    }

    /** Natural Arabic empty state («لا يوجد أيتام بعد») instead of Filament's «لا يوجد :model». */
    public static function getEmptyStateHeading(): string
    {
        return __('admin.resources.'.static::labelKey().'.empty');
    }

    public static function getNavigationLabel(): string
    {
        return static::getPluralModelLabel();
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.'.static::groupKey());
    }
}
