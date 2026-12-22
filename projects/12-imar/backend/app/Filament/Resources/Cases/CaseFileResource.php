<?php

namespace App\Filament\Resources\Cases;

use App\Enums\CaseStage;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Concerns\ScopesToUser;
use App\Filament\Resources\Cases\Pages\ListCaseFiles;
use App\Filament\Resources\Cases\Pages\ViewCaseFile;
use App\Filament\Resources\HousingUnits\HousingUnitResource;
use App\Models\Appeal;
use App\Models\Area;
use App\Models\CaseFile;
use App\Models\Partner;
use App\Support\Clock;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;

class CaseFileResource extends Resource
{
    use LocalizedResource, ScopesToUser;

    protected static ?string $model = CaseFile::class;

    protected static ?string $slug = 'cases';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFolderOpen;

    protected static ?int $navigationSort = 10;

    protected static ?string $recordTitleAttribute = 'file_number';

    protected static function labelKey(): string
    {
        return 'case';
    }

    protected static function groupKey(): string
    {
        return 'cases';
    }

    public static function canEdit($record): bool
    {
        return false; // stages move only through actions
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['unit.building.area', 'unit.latestAssessment', 'partner']))
            ->columns([
                TextColumn::make('file_number')->label(__('admin.fields.file_number'))->searchable()->sortable()->weight('bold')->copyable(),
                TextColumn::make('unit.owner_name')->label(__('admin.fields.owner_name'))
                    ->description(fn (CaseFile $c) => $c->unit?->label())
                    ->searchable(query: fn (Builder $query, string $s) => $query->whereHas('unit', fn ($u) => $u->where('owner_name', 'like', "%{$s}%"))),
                TextColumn::make('unit.building.area.name')->label(__('admin.fields.area'))->toggleable(),
                TextColumn::make('unit.latestAssessment.damage_level')->label(__('admin.fields.damage_level'))->badge(),
                TextColumn::make('stage')->label(__('admin.fields.stage'))->badge(),
                TextColumn::make('estimated_cost')->label(__('admin.fields.estimated_cost'))->sortable()->formatStateUsing(fn ($state) => Money::format((int) $state)),
                TextColumn::make('funded_amount')->label(__('admin.fields.funded_amount'))->sortable()->formatStateUsing(fn ($state) => Money::format((int) $state))->toggleable(),
                TextColumn::make('partner.name')->label(__('admin.fields.partner'))->placeholder('-')->toggleable(),
                TextColumn::make('stage_changed_at')->label(__('admin.fields.stage_changed_at'))->since(Clock::TZ)->sortable()->toggleable(),
            ])
            ->filters([
                SelectFilter::make('stage')->label(__('admin.fields.stage'))->options(CaseStage::class)->multiple(),
                SelectFilter::make('area')->label(__('admin.fields.area'))
                    ->options(fn () => Area::query()->visibleTo(auth()->user())->orderBy('code')->get()->mapWithKeys(fn (Area $a) => [$a->id => $a->label()]))
                    ->query(fn (Builder $query, array $data) => $data['value'] ? $query->whereHas('unit.building', fn ($b) => $b->where('area_id', $data['value'])) : $query),
                SelectFilter::make('partner_id')->label(__('admin.fields.partner'))->visible(fn () => ! auth()->user()->isPartner())
                    ->options(fn () => Partner::query()->orderBy('name')->pluck('name', 'id')),
            ])
            ->recordActions([
                ViewAction::make(),
                ActionGroup::make([CaseActions::advance(), CaseActions::allocate(), CaseActions::assignPartner(), CaseActions::issueCode(), CaseActions::pdf()]),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(['default' => 1, 'lg' => 3])->columnSpanFull()->schema([
                Section::make(__('admin.sections.case'))->columnSpan(['lg' => 2])->columns(3)->schema([
                    TextEntry::make('file_number')->label(__('admin.fields.file_number'))->weight('bold')->copyable()->size('lg'),
                    TextEntry::make('stage')->label(__('admin.fields.stage'))->badge(),
                    TextEntry::make('unit.latestAssessment.damage_level')->label(__('admin.fields.damage_level'))->badge(),
                    TextEntry::make('unit.label')->label(__('admin.fields.unit'))->state(fn (CaseFile $c) => $c->unit?->label())
                        ->url(fn (CaseFile $c) => $c->unit && ! $c->unit->trashed() ? HousingUnitResource::getUrl('view', ['record' => $c->unit]) : null),
                    TextEntry::make('unit.building.area.name')->label(__('admin.fields.area'))->state(fn (CaseFile $c) => $c->unit?->building?->area?->label()),
                    TextEntry::make('unit.owner_name')->label(__('admin.fields.owner_name')),
                    TextEntry::make('unit.household_size')->label(__('admin.fields.household_size')),
                    TextEntry::make('partner.name')->label(__('admin.fields.partner'))->placeholder('-'),
                    TextEntry::make('owner_access')->label(__('admin.fields.owner_access'))
                        ->state(fn (CaseFile $c) => $c->owner_access_code ? __('admin.help.code_issued') : __('admin.help.code_not_issued')),
                ]),
                Section::make(__('admin.sections.money'))->columnSpan(1)->schema([
                    TextEntry::make('estimated_cost')->label(__('admin.fields.estimated_cost'))->formatStateUsing(fn ($state) => Money::format((int) $state))->weight('bold'),
                    TextEntry::make('funded_amount')->label(__('admin.fields.funded_amount'))->formatStateUsing(fn ($state) => Money::format((int) $state)),
                    TextEntry::make('gap')->label(__('admin.fields.funding_gap'))->state(fn (CaseFile $c) => Money::format(max(0, $c->estimated_cost - $c->funded_amount)))
                        ->color(fn (CaseFile $c) => $c->estimated_cost > $c->funded_amount ? 'danger' : 'gray'),
                ]),
                Section::make(__('admin.sections.stage_path'))->columnSpan(['lg' => 3])->schema([
                    TextEntry::make('path')->hiddenLabel()->html()->state(fn (CaseFile $c) => new HtmlString(view('filament.cases.stage-path', ['case' => $c])->render())),
                ]),
                Section::make(__('admin.sections.timeline'))->columnSpan(['lg' => 2])->schema([
                    RepeatableEntry::make('events')->hiddenLabel()->table([
                        TableColumn::make(__('admin.fields.date')),
                        TableColumn::make(__('admin.fields.stage')),
                        TableColumn::make(__('admin.fields.by')),
                        TableColumn::make(__('admin.fields.note')),
                    ])->schema([
                        TextEntry::make('at')->label(__('admin.fields.date'))->dateTime('Y-m-d H:i', Clock::TZ),
                        TextEntry::make('to_stage')->label(__('admin.fields.stage'))->badge(),
                        TextEntry::make('user.name')->label(__('admin.fields.by'))->placeholder('-'),
                        TextEntry::make('note')->label(__('admin.fields.note'))->placeholder('-'),
                    ]),
                ]),
                Section::make(__('admin.sections.allocations'))->columnSpan(1)->schema([
                    RepeatableEntry::make('allocations')->hiddenLabel()->schema([
                        TextEntry::make('partner.name')->hiddenLabel()->weight('bold'),
                        TextEntry::make('amount')->hiddenLabel()->formatStateUsing(fn ($state, $record) => __('admin.help.allocated_on', ['amount' => Money::format((int) $state), 'date' => $record->allocated_on->format('Y-m-d')])),
                    ])->placeholder(__('admin.help.no_allocations')),
                ]),
                Section::make(__('admin.sections.appeals'))->columnSpan(['lg' => 3])->collapsible()->schema([
                    RepeatableEntry::make('appeals')->hiddenLabel()->columns(4)->schema([
                        TextEntry::make('created_at')->label(__('admin.fields.date'))->dateTime('Y-m-d', Clock::TZ),
                        TextEntry::make('status')->label(__('admin.fields.status'))->badge(),
                        TextEntry::make('text')->label(__('admin.fields.appeal_text'))->columnSpan(2),
                        TextEntry::make('response')->label(__('admin.fields.response'))->placeholder('-')->columnSpanFull(),
                        TextEntry::make('photos')->label(__('admin.fields.photos'))->html()->columnSpanFull()->visible(fn (Appeal $record) => (bool) $record->photos)
                            ->state(fn (Appeal $record) => new HtmlString(view('filament.appeals.photos', ['appeal' => $record])->render())),
                    ])->placeholder(__('admin.help.no_appeals')),
                ]),
            ]),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCaseFiles::route('/'),
            'view' => ViewCaseFile::route('/{record}'),
        ];
    }
}
