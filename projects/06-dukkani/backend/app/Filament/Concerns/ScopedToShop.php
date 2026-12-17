<?php

namespace App\Filament\Concerns;

use Illuminate\Database\Eloquent\Builder;

/** Every dashboard list/record is limited to the signed-in owner's shop. */
trait ScopedToShop
{
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        return $query->where($query->getModel()->qualifyColumn('shop_id'), auth()->user()?->shop_id ?? 0);
    }
}
