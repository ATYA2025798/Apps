<?php

namespace App\Filament\Resources\Assessments;

use App\Enums\AssessmentStatus;
use App\Enums\DamageElement;
use App\Enums\DamageLevel;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Concerns\ScopesToUser;
use App\Filament\Resources\Assessments\Pages\ListAssessments;
use App\Filament\Resources\Assessments\Pages\ViewAssessment;
use App\Filament\Resources\HousingUnits\HousingUnitResource;
use App\Filament\Support\Fmt;
use App\Models\Area;
use App\Models\Assessment;
use App\Support\Clock;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\KeyValueEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AssessmentResource extends Resource
{
    use LocalizedResource, ScopesToUser;

    protected static ?string $model = Assessment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static ?int $navigationSort = 10;

    protected static function labelKey(): string
    {
        return 'assessment';
    }

    protected static function groupKey(): string
    {
        return 'field';
    }

    public static function getNavigationBadge(): ?string
    {
        $user = auth()->user();
        if (! $user || ! ($user->isAdmin() || $user->isReviewer())) {
            return null;
        }
        $n = Assessment::query()->visibleTo($user)->where('status', AssessmentStatus::Submitted->value)->count();

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('submitted_at', 'asc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['unit.building.area', 'engineer'])->withCount('photos'))
            ->columns([
                TextColumn::make('unit.building.code')->label(__('admin.fields.unit'))->weight('bold')
                    ->description(fn (Assessment $a) => $a->unit ? __('imar.unit_short', ['floor' => $a->unit->floor, 'number' => $a->unit->unit_number]).'، '.$a->unit->owner_name : null)
                    ->searchable(query: fn (Builder $query, string $s) => $query->whereHas('unit', fn ($u) => $u->where('owner_name', 'like', "%{$s}%")
                        ->orWhereHas('building', fn ($b) => $b->where('code', 'like', "%{$s}%")))),
                TextColumn::make('unit.building.area.name')->label(__('admin.fields.area'))->toggleable(),
                TextColumn::make('engineer.name')->label(__('admin.fields.engineer'))->toggleable(),
                TextColumn::make('damage_level')->label(__('admin.fields.damage_level'))->badge(),
                TextColumn::make('occupied')->label(__('admin.fields.safety'))->state(fn (Assessment $a) => Fmt::lit($a->isUnsafeOccupied()))->html()->toggleable(),
                TextColumn::make('status')->label(__('admin.fields.assessment_status'))->badge(),
                TextColumn::make('version')->label(__('admin.fields.version'))->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('photos_count')->label(__('admin.fields.photos'))->toggleable(),
                TextColumn::make('estimated_cost')->label(__('admin.fields.estimated_cost'))->sortable()->formatStateUsing(fn ($state) => Money::format((int) $state)),
                TextColumn::make('submitted_at')->label(__('admin.fields.submitted_at'))->dateTime('Y-m-d H:i', Clock::TZ)->sortable()->since(Clock::TZ),
            ])
            ->filters([
                SelectFilter::make('status')->label(__('admin.fields.assessment_status'))->options(AssessmentStatus::class)->multiple(),
                SelectFilter::make('damage_level')->label(__('admin.fields.damage_level'))->options(DamageLevel::class)->multiple(),
                SelectFilter::make('area')->label(__('admin.fields.area'))
                    ->options(fn () => Area::query()->visibleTo(auth()->user())->orderBy('code')->get()->mapWithKeys(fn (Area $a) => [$a->id => $a->label()]))
                    ->query(fn (Builder $query, array $data) => $data['value'] ? $query->whereHas('unit.building', fn ($b) => $b->where('area_id', $data['value'])) : $query),
                Filter::make('unsafe_occupied')->label(__('admin.filters.unsafe_occupied'))
                    ->query(fn (Builder $query) => $query->where('habitable', false)->where('occupied', true)->where('status', '!=', AssessmentStatus::Rejected->value)),
            ])
            ->recordActions([
                ViewAction::make()->label(__('admin.actions.review')),
                ActionGroup::make([AssessmentActions::approve(), AssessmentActions::return(), AssessmentActions::reject()]),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(['default' => 1, 'lg' => 2])->columnSpanFull()->schema([
                Section::make(__('admin.sections.assessment'))->columns(2)->schema([
                    TextEntry::make('unit.label')->label(__('admin.fields.unit'))->state(fn (Assessment $a) => $a->unit?->label())->weight('bold')
                        ->url(fn (Assessment $a) => $a->unit ? HousingUnitResource::getUrl('view', ['record' => $a->unit]) : null),
                    TextEntry::make('unit.owner_name')->label(__('admin.fields.owner_name')),
                    TextEntry::make('status')->label(__('admin.fields.assessment_status'))->badge(),
                    TextEntry::make('version')->label(__('admin.fields.version')),
                    TextEntry::make('damage_level')->label(__('admin.fields.damage_level'))->badge()->size('lg'),
                    TextEntry::make('estimated_cost')->label(__('admin.fields.estimated_cost'))->formatStateUsing(fn ($state) => Money::format((int) $state))->weight('bold'),
                    TextEntry::make('habitable')->label(__('admin.fields.habitable'))->formatStateUsing(fn (bool $state) => __($state ? 'admin.yes' : 'admin.no')),
                    TextEntry::make('occupied')->label(__('admin.fields.occupied'))->html()->state(fn (Assessment $a) => Fmt::lit($a->isUnsafeOccupied()) ?? __($a->occupied ? 'admin.yes' : 'admin.no')),
                    TextEntry::make('unit.area_m2')->label(__('admin.fields.area_m2'))->suffix(' م²'),
                    TextEntry::make('unit.household_size')->label(__('admin.fields.household_size')),
                    TextEntry::make('engineer.name')->label(__('admin.fields.engineer')),
                    TextEntry::make('captured_at')->label(__('admin.fields.captured_at'))->dateTime('Y-m-d H:i', Clock::TZ),
                    TextEntry::make('gps')->label(__('admin.fields.gps'))
                        ->state(fn (Assessment $a) => $a->gps_lat !== null ? Fmt::ltr(number_format($a->gps_lat, 6).', '.number_format($a->gps_lng, 6)).' '.__('admin.help.accuracy', ['m' => (int) $a->gps_accuracy]) : '-')
                        ->url(fn (Assessment $a) => $a->gps_lat !== null ? 'https://www.openstreetmap.org/?mlat='.$a->gps_lat.'&mlon='.$a->gps_lng.'#map=19/'.$a->gps_lat.'/'.$a->gps_lng : null, true),
                    TextEntry::make('notes')->label(__('admin.fields.notes'))->placeholder('-')->columnSpanFull(),
                    TextEntry::make('review_note')->label(__('admin.fields.review_note'))->placeholder('-')->columnSpanFull(),
                    KeyValueEntry::make('damage_items')->label(__('admin.fields.damage_items'))->columnSpanFull()
                        ->keyLabel(__('admin.fields.element'))->valueLabel(__('admin.fields.damage_level'))
                        ->state(fn (Assessment $a) => collect($a->damage_items ?? [])->mapWithKeys(fn ($v, $k) => [
                            DamageElement::tryFrom((string) $k)?->label() ?? $k => DamageLevel::tryFrom((string) $v)?->label() ?? $v,
                        ])->all()),
                ]),
                Section::make(__('admin.sections.photos'))->schema([
                    ViewEntry::make('photos')->hiddenLabel()->view('filament.assessments.photos'),
                ]),
                Section::make(__('admin.sections.boq'))->columnSpanFull()->schema([
                    RepeatableEntry::make('items')->hiddenLabel()->table([
                        TableColumn::make(__('admin.fields.code')),
                        TableColumn::make(__('admin.fields.description')),
                        TableColumn::make(__('admin.fields.quantity')),
                        TableColumn::make(__('admin.fields.unit_price')),
                        TableColumn::make(__('admin.fields.line_total')),
                    ])->schema([
                        TextEntry::make('boqItem.code')->label(__('admin.fields.code'))->weight('bold'),
                        TextEntry::make('boqItem.description_ar')->label(__('admin.fields.description'))->state(fn ($record) => $record->boqItem->description()),
                        TextEntry::make('quantity')->label(__('admin.fields.quantity'))->formatStateUsing(fn ($state, $record) => rtrim(rtrim(number_format((float) $state, 2), '0'), '.').' '.$record->boqItem->unit->label()),
                        TextEntry::make('unit_price')->label(__('admin.fields.unit_price'))->formatStateUsing(fn ($state) => Money::format((int) $state)),
                        TextEntry::make('total')->label(__('admin.fields.line_total'))->formatStateUsing(fn ($state) => Money::format((int) $state))->weight('bold'),
                    ]),
                ]),
                Section::make(__('admin.sections.versions'))->columnSpanFull()->collapsed()
                    ->visible(fn (Assessment $a) => $a->versions()->exists())->schema([
                        RepeatableEntry::make('versions')->hiddenLabel()->columns(4)->schema([
                            TextEntry::make('version')->label(__('admin.fields.version'))->weight('bold'),
                            TextEntry::make('created_at')->label(__('admin.fields.returned_at'))->dateTime('Y-m-d H:i', Clock::TZ),
                            TextEntry::make('returnedBy.name')->label(__('admin.fields.reviewer')),
                            TextEntry::make('review_note')->label(__('admin.fields.review_note')),
                            TextEntry::make('snapshot')->label(__('admin.fields.snapshot'))->columnSpanFull()
                                ->state(fn ($record) => __('admin.help.snapshot', [
                                    'damage' => DamageLevel::tryFrom($record->snapshot['damage_level'] ?? '')?->label() ?? '-',
                                    'cost' => Money::format((int) ($record->snapshot['estimated_cost'] ?? 0)),
                                    'items' => count($record->snapshot['items'] ?? []),
                                    'photos' => count($record->snapshot['photos'] ?? []),
                                ])),
                        ]),
                    ]),
            ]),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAssessments::route('/'),
            'view' => ViewAssessment::route('/{record}'),
        ];
    }
}
