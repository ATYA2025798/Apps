<?php

namespace App\Filament\Resources\Trainers;

use App\Filament\Concerns\LocalizedResource;
use App\Filament\Resources\Trainers\Pages\ManageTrainers;
use App\Filament\Support\LoginActions;
use App\Models\Trainer;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TrainerResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = Trainer::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTrophy;

    protected static ?int $navigationSort = 3;

    protected static function labelKey(): string
    {
        return 'trainer';
    }

    protected static function groupKey(): string
    {
        return 'classes';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')->label(__('admin.fields.name'))->required()->maxLength(120),
            TextInput::make('phone')->label(__('admin.fields.phone'))->tel()->required()
                ->unique('users', 'phone', ignorable: fn (?Trainer $record) => $record?->user)
                ->regex('/^(05\d{8}|\+[1-9]\d{7,14})$/')->extraInputAttributes(['dir' => 'ltr'])
                ->helperText(fn (string $operation) => $operation === 'create' ? __('admin.messages.trainer_user_help') : null),
            TextInput::make('specialty')->label(__('admin.fields.specialty'))->maxLength(120),
            Toggle::make('is_active')->label(__('admin.fields.is_active'))->default(true),
            Textarea::make('bio')->label(__('admin.fields.bio'))->maxLength(1000)->columnSpanFull(),
            Select::make('members')->label(__('admin.fields.members'))->relationship('members', 'name')->multiple()->searchable()
                ->getOptionLabelFromRecordUsing(fn ($record) => $record->name.' ('.$record->membership_no.')')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('user')->withCount('members'))
            ->columns([
                TextColumn::make('user.name')->label(__('admin.fields.name'))->searchable()->extraAttributes(['class' => 'ui-name']),
                TextColumn::make('user.phone')->label(__('admin.fields.phone')),
                TextColumn::make('specialty')->label(__('admin.fields.specialty')),
                TextColumn::make('members_count')->label(__('admin.fields.members_count')),
                IconColumn::make('is_active')->label(__('admin.fields.is_active'))->boolean(),
            ])
            ->recordActions([
                EditAction::make()
                    ->mutateRecordDataUsing(fn (array $data, Trainer $record) => $data + ['name' => $record->user?->name, 'phone' => $record->user?->phone])
                    ->using(function (Trainer $record, array $data) {
                        $record->user?->update(['name' => $data['name'], 'phone' => $data['phone']]);
                        $record->update(collect($data)->only(['specialty', 'bio', 'is_active'])->all());

                        return $record;
                    }),
                LoginActions::newPassword(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageTrainers::route('/')];
    }
}
