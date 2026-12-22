<?php

namespace App\Filament\Resources\Trainers;

use App\Enums\Role;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Resources\Trainers\Pages\ManageTrainers;
use App\Models\Trainer;
use App\Models\User;
use App\Support\Phone;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;

class TrainerResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = Trainer::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'name';

    protected static function labelKey(): string
    {
        return 'trainer';
    }

    protected static function groupKey(): string
    {
        return 'academy';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('admin.fields.name'))->required()->maxLength(255),
            TextInput::make('phone')->label(__('admin.fields.phone'))->tel()->required()->regex(Phone::ANY_REGEX)->extraInputAttributes(['dir' => 'ltr']),
            TextInput::make('email')->label(__('admin.fields.email'))->email()->maxLength(255),
            TextInput::make('specialty')->label(__('admin.fields.specialty'))->maxLength(255),
            Toggle::make('is_active')->label(__('admin.fields.is_active'))->default(true),
            Toggle::make('create_login')->label(__('admin.fields.create_login'))->default(true)->live()->dehydrated()->visibleOn('create'),
            TextInput::make('password')->label(__('admin.fields.password'))->password()->revealable()->minLength(8)->required(fn (Get $get) => (bool) $get('create_login'))->visibleOn('create'),
            Textarea::make('bio')->label(__('admin.fields.bio'))->rows(3)->columnSpanFull(),
        ])->columns(2);
    }

    /** Create the trainer and (optionally) a dashboard/app login with the trainer role. */
    public static function createTrainer(array $data): Trainer
    {
        return DB::transaction(function () use ($data) {
            $userId = null;
            if (($data['create_login'] ?? false) && ! empty($data['password'])) {
                $user = User::query()->firstOrCreate(['phone' => $data['phone']], ['name' => $data['name'], 'email' => $data['email'] ?? null, 'password' => $data['password']]);
                $user->assignRole(Role::Trainer->value);
                $userId = $user->id;
            }
            unset($data['create_login'], $data['password']);

            return Trainer::create($data + ['user_id' => $userId]);
        });
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label(__('admin.fields.name'))->searchable()->sortable()->description(fn (Trainer $t) => $t->specialty),
            TextColumn::make('phone')->label(__('admin.fields.phone'))->searchable(),
            TextColumn::make('groups_count')->counts('groups')->label(__('admin.resources.group.many')),
            IconColumn::make('user_id')->label(__('admin.fields.user'))->boolean()->state(fn (Trainer $t) => $t->user_id !== null),
            IconColumn::make('is_active')->label(__('admin.fields.is_active'))->boolean(),
        ])->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageTrainers::route('/')];
    }
}
