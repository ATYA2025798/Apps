<?php

namespace App\Filament\Resources\Subscribers\RelationManagers;

use App\Filament\Resources\MeterReadings\MeterReadingResource;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ReadingsRelationManager extends RelationManager
{
    protected static string $relationship = 'readings';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.resources.meter_reading.many');
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return MeterReadingResource::table($table);
    }
}
