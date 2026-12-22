<?php

namespace App\Filament\Resources\Partners;

use App\Enums\PartnerType;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Concerns\ScopesToUser;
use App\Filament\Resources\Partners\Pages\ManagePartners;
use App\Models\Partner;
use App\Support\Money;
use App\Support\Phone;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PartnerResource extends Resource
{
    use LocalizedResource, ScopesToUser;

    protected static ?string $model = Partner::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static ?int $navigationSort = 30;

    protected static ?string $recordTitleAttribute = 'name';

    protected static function labelKey(): string
    {
        return 'partner';
    }

    protected static function groupKey(): string
    {
        return 'setup';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('admin.fields.name'))->required()->maxLength(255),
            Select::make('type')->label(__('admin.fields.partner_type'))->options(PartnerType::class)->required(),
            TextInput::make('contact_name')->label(__('admin.fields.contact_name'))->maxLength(255),
            TextInput::make('contact_phone')->label(__('admin.fields.phone'))->tel()->regex(Phone::ANY_REGEX)->extraInputAttributes(['dir' => 'ltr']),
            TextInput::make('email')->label(__('admin.fields.email'))->email(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount('cases')->withSum('allocations', 'amount'))
            ->columns([
                TextColumn::make('name')->label(__('admin.fields.name'))->searchable()->weight('bold'),
                TextColumn::make('type')->label(__('admin.fields.partner_type'))->badge(),
                TextColumn::make('contact_name')->label(__('admin.fields.contact_name'))->description(fn (Partner $p) => $p->contact_phone)->placeholder('-'),
                TextColumn::make('cases_count')->label(__('admin.fields.cases_count'))->sortable(),
                TextColumn::make('allocations_sum_amount')->label(__('admin.fields.allocated_total'))->formatStateUsing(fn ($state) => Money::format((int) $state))->sortable(),
            ])
            ->filters([SelectFilter::make('type')->label(__('admin.fields.partner_type'))->options(PartnerType::class)])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManagePartners::route('/')];
    }
}
