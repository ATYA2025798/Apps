<?php

namespace App\Filament\Resources\Guardians;

use App\Filament\Concerns\LocalizedResource;
use App\Filament\Resources\Guardians\Pages\ManageGuardians;
use App\Models\Guardian;
use App\Support\Phone;
use BackedEnum;
use Database\Support\ArabicNames;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class GuardianResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = Guardian::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHomeModern;

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name';

    protected static function labelKey(): string
    {
        return 'guardian';
    }

    protected static function groupKey(): string
    {
        return 'orphans';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('admin.fields.name'))->required()->maxLength(255),
            TextInput::make('relationship')->label(__('admin.fields.relationship'))->required()->maxLength(50)
                ->datalist(['الأم', 'الجد', 'الجدة', 'العم', 'الخال', 'الأخ الأكبر']),
            TextInput::make('phone')->label(__('admin.fields.phone'))->tel()->required()
                ->regex(Phone::LOCAL_REGEX)->placeholder('05XXXXXXXX')->extraInputAttributes(['dir' => 'ltr']),
            TextInput::make('region')->label(__('admin.fields.region'))->required()->datalist(ArabicNames::REGIONS),
            TextInput::make('address')->label(__('admin.fields.address'))->columnSpanFull(),
            Textarea::make('notes')->label(__('admin.fields.notes'))->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->emptyStateHeading(static::getEmptyStateHeading())->emptyStateDescription(null)
            ->columns([
                TextColumn::make('name')->label(__('admin.fields.name'))->searchable()->sortable(),
                TextColumn::make('relationship')->label(__('admin.fields.relationship')),
                TextColumn::make('phone')->label(__('admin.fields.phone'))->searchable()->copyable(),
                TextColumn::make('region')->label(__('admin.fields.region'))->sortable(),
                TextColumn::make('orphans_count')->counts('orphans')->label(__('admin.resources.orphan.many')),
            ])
            ->filters([
                SelectFilter::make('region')->label(__('admin.fields.region'))
                    ->options(fn () => Guardian::query()->distinct()->orderBy('region')->pluck('region', 'region')->all()),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageGuardians::route('/')];
    }
}
