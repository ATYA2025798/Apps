<?php

namespace App\Filament\Concerns;

use Illuminate\Database\Eloquent\Builder;

/** Resource list queries only return what the signed-in user may see (model scope "visibleTo"). */
trait ScopesToUser
{
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->visibleTo(auth()->user());
    }
}
