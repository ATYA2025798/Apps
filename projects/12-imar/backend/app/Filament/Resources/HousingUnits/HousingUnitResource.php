<?php

namespace App\Filament\Resources\HousingUnits;

use App\Enums\AssessmentStatus;
use App\Enums\DamageLevel;
use App\Enums\Vulnerability;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Concerns\ScopesToUser;
use App\Filament\Resources\Assessments\AssessmentResource;
use App\Filament\Resources\Buildings\BuildingResource;
use App\Filament\Resources\Cases\CaseFileResource;
use App\Filament\Resources\HousingUnits\Pages\EditHousingUnit;
use App\Filament\Resources\HousingUnits\Pages\ListHousingUnits;
use App\Filament\Resources\HousingUnits\Pages\ViewHousingUnit;
use App\Filament\Support\Fmt;
use App\Models\Area;
use App\Models\DuplicateFlag;
use App\Models\HousingUnit;
use App\Support\Money;
use App\Support\OwnerId;
use App\Support\Phone;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Unique;

class HousingUnitResource extends Resource
{
    use LocalizedResource, ScopesToUser;

    protected static ?string $model = HousingUnit::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    protected static ?int $navigationSort = 21;

    protected static ?string $recordTitleAttribute = 'owner_name';

    protected static function labelKey(): string
    {
        return 'housing_unit';
    }

    protected static function groupKey(): string
    {
        return 'field';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('admin.sections.unit'))->columnSpanFull()->columns(3)->schema([
                TextInput::make('floor')->label(__('admin.fields.floor'))->integer()->required()->minValue(-3)->maxValue(80),
                TextInput::make('unit_number')->label(__('admin.fields.unit_number'))->required()->maxLength(20)
                    ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, Get $get, HousingUnit $record) => $rule
                        ->where('building_id', $record->building_id)->where('floor', $get('floor')))
                    ->validationMessages(['unique' => __('imar.errors.unit_number_taken')]),
                TextInput::make('area_m2')->label(__('admin.fields.area_m2'))->numeric()->minValue(0)->required(),
                TextInput::make('rooms')->label(__('admin.fields.rooms'))->integer()->minValue(0),
            ]),
            Section::make(__('admin.sections.household'))->columnSpanFull()->columns(3)->schema([
                TextInput::make('owner_name')->label(__('admin.fields.owner_name'))->required()->maxLength(255),
                TextInput::make('owner_phone')->label(__('admin.fields.owner_phone'))->tel()->regex(Phone::ANY_REGEX)->extraInputAttributes(['dir' => 'ltr']),
                TextInput::make('household_size')->label(__('admin.fields.household_size'))->integer()->minValue(1)->required(),
                CheckboxList::make('vulnerabilities')->label(__('admin.fields.vulnerabilities'))->options(Vulnerability::class)->columns(3)->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        $staff = auth()->user()?->isAdmin() || auth()->user()?->isReviewer();

        return $table
            ->defaultSort('id', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['building.area', 'latestAssessment', 'case']))
            ->columns([
                TextColumn::make('building.code')->label(__('admin.fields.building'))->searchable()->weight('bold')
                    ->description(fn (HousingUnit $u) => __('imar.unit_short', ['floor' => $u->floor, 'number' => $u->unit_number])),
                TextColumn::make('building.area.name')->label(__('admin.fields.area'))->toggleable(),
                TextColumn::make('owner_name')->label(__('admin.fields.owner_name'))->searchable()
                    ->description(fn (HousingUnit $u) => $staff ? $u->owner_phone : null),
                TextColumn::make('household_size')->label(__('admin.fields.household_size'))->sortable(),
                TextColumn::make('vulnerabilities')->label(__('admin.fields.vulnerabilities'))->badge()->color('gray')
                    ->formatStateUsing(fn ($state) => Vulnerability::tryFrom((string) $state)?->label() ?? $state)->limitList(2)->toggleable(),
                TextColumn::make('latestAssessment.damage_level')->label(__('admin.fields.damage_level'))->badge(),
                TextColumn::make('safety')->label(__('admin.fields.safety'))->state(fn (HousingUnit $u) => Fmt::lit((bool) $u->latestAssessment?->isUnsafeOccupied()))->html()->toggleable(),
                TextColumn::make('case.stage')->label(__('admin.fields.stage'))->badge()->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('area')->label(__('admin.fields.area'))
                    ->options(fn () => Area::query()->visibleTo(auth()->user())->orderBy('code')->get()->mapWithKeys(fn (Area $a) => [$a->id => $a->label()]))
                    ->query(fn (Builder $query, array $data) => $data['value'] ? $query->whereHas('building', fn ($b) => $b->where('area_id', $data['value'])) : $query),
                SelectFilter::make('damage')->label(__('admin.fields.damage_level'))->options(DamageLevel::class)
                    ->query(fn (Builder $query, array $data) => $data['value'] ? $query->whereHas('latestAssessment', fn ($a) => $a->where('damage_level', $data['value'])) : $query),
                SelectFilter::make('vulnerability')->label(__('admin.fields.vulnerabilities'))->options(Vulnerability::class)
                    ->query(fn (Builder $query, array $data) => $data['value'] ? $query->whereJsonContains('vulnerabilities', $data['value']) : $query),
                Filter::make('unsafe_occupied')->label(__('admin.filters.unsafe_occupied'))
                    ->query(fn (Builder $query) => $query->whereHas('latestAssessment', fn ($a) => $a->where('habitable', false)->where('occupied', true)
                        ->where('status', '!=', AssessmentStatus::Rejected->value))),
                Filter::make('flagged')->label(__('admin.filters.flagged'))
                    ->query(fn (Builder $query) => $query->where(fn ($w) => $w->whereIn('id', DuplicateFlag::query()->open()->select('unit_a_id'))
                        ->orWhereIn('id', DuplicateFlag::query()->open()->select('unit_b_id')))),
            ])
            ->recordActions([ViewAction::make(), EditAction::make()]);
    }

    public static function infolist(Schema $schema): Schema
    {
        $personal = fn (HousingUnit $u) => auth()->user()->can('viewPersonalData', $u);

        return $schema->components([
            Grid::make(['default' => 1, 'lg' => 3])->columnSpanFull()->schema([
                Section::make(__('admin.sections.unit'))->columnSpan(['lg' => 2])->columns(3)->schema([
                    TextEntry::make('building.code')->label(__('admin.fields.building'))->weight('bold')
                        ->url(fn (HousingUnit $u) => BuildingResource::getUrl('view', ['record' => $u->building_id])),
                    TextEntry::make('building.area.name')->label(__('admin.fields.area'))->formatStateUsing(fn ($s, HousingUnit $u) => $u->building->area->label()),
                    TextEntry::make('floor')->label(__('admin.fields.floor')),
                    TextEntry::make('unit_number')->label(__('admin.fields.unit_number')),
                    TextEntry::make('area_m2')->label(__('admin.fields.area_m2'))->suffix(' م²'),
                    TextEntry::make('rooms')->label(__('admin.fields.rooms')),
                ]),
                Section::make(__('admin.sections.case'))->columnSpan(1)->schema([
                    TextEntry::make('case.file_number')->label(__('admin.fields.file_number'))->weight('bold')->placeholder('-')
                        ->url(fn (HousingUnit $u) => $u->case ? CaseFileResource::getUrl('view', ['record' => $u->case]) : null),
                    TextEntry::make('case.stage')->label(__('admin.fields.stage'))->badge()->placeholder('-'),
                    TextEntry::make('merged_into_id')->label(__('admin.fields.merged_into'))->placeholder('-')->visible(fn (HousingUnit $u) => $u->merged_into_id !== null),
                ]),
                Section::make(__('admin.sections.household'))->columnSpan(['lg' => 3])->columns(3)->schema([
                    TextEntry::make('owner_name')->label(__('admin.fields.owner_name')),
                    TextEntry::make('owner_national_id')->label(__('admin.fields.owner_national_id'))
                        ->state(fn (HousingUnit $u) => Fmt::ltr(OwnerId::mask($u->owner_national_id)))->visible($personal),
                    TextEntry::make('owner_phone')->label(__('admin.fields.owner_phone'))->placeholder('-')->visible($personal)->formatStateUsing(fn (string $state) => Fmt::ltr($state))
                        ->url(fn (HousingUnit $u) => $u->owner_phone ? 'tel:'.$u->owner_phone : null),
                    TextEntry::make('household_size')->label(__('admin.fields.household_size')),
                    TextEntry::make('vulnerabilities')->label(__('admin.fields.vulnerabilities'))->badge()->color('gray')->placeholder('-')
                        ->formatStateUsing(fn ($state) => Vulnerability::tryFrom((string) $state)?->label() ?? $state)->columnSpan(2),
                ]),
                Section::make(__('admin.sections.assessments'))->columnSpan(['lg' => 3])->schema([
                    RepeatableEntry::make('assessments')->hiddenLabel()->columns(6)->schema([
                        TextEntry::make('captured_at')->label(__('admin.fields.captured_at'))->dateTime('Y-m-d', 'Asia/Gaza')
                            ->url(fn ($record) => AssessmentResource::getUrl('view', ['record' => $record])),
                        TextEntry::make('engineer.name')->label(__('admin.fields.engineer')),
                        TextEntry::make('damage_level')->label(__('admin.fields.damage_level'))->badge(),
                        TextEntry::make('status')->label(__('admin.fields.assessment_status'))->badge(),
                        TextEntry::make('version')->label(__('admin.fields.version')),
                        TextEntry::make('estimated_cost')->label(__('admin.fields.estimated_cost'))->formatStateUsing(fn ($state) => Money::format((int) $state)),
                    ]),
                ]),
            ]),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListHousingUnits::route('/'),
            'view' => ViewHousingUnit::route('/{record}'),
            'edit' => EditHousingUnit::route('/{record}/edit'),
        ];
    }
}
