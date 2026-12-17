<?php

namespace App\Filament\Resources\Subscribers\RelationManagers;

use App\Filament\Resources\Bills\BillResource;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class BillsRelationManager extends RelationManager
{
    protected static string $relationship = 'bills';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.resources.bill.many');
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return BillResource::table($table)->modifyQueryUsing(fn ($query) => $query->with('period'));
    }
}
