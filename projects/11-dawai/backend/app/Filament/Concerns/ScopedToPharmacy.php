<?php

namespace App\Filament\Concerns;

use Illuminate\Database\Eloquent\Builder;

/** Network admin sees every pharmacy; a pharmacy owner only their own pharmacy's rows. */
trait ScopedToPharmacy
{
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();
        if ($user?->isAdmin()) {
            return $query;
        }

        return $query->where($query->getModel()->qualifyColumn('pharmacy_id'), $user?->pharmacy_id ?? 0);
    }

    public static function isAdminViewer(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }
}
