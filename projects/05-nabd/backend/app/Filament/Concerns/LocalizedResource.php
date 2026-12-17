<?php

namespace App\Filament\Concerns;

use Filament\Tables\Table;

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

    public static function getNavigationLabel(): string
    {
        return static::getPluralModelLabel();
    }

    /** Arabic/English empty-state heading + description (lang/{ar,en}/admin.php → empty.<labelKey>). */
    public static function localizedEmptyState(Table $table, ?string $key = null): Table
    {
        $key ??= static::labelKey();

        return $table
            ->emptyStateHeading(__("admin.empty.{$key}.heading"))
            ->emptyStateDescription(__("admin.empty.{$key}.description"));
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.'.static::groupKey());
    }
}
