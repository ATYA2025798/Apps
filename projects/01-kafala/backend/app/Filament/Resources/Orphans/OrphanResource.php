<?php

namespace App\Filament\Resources\Orphans;

use App\Enums\Gender;
use App\Enums\OrphanStatus;
use App\Enums\ParentStatus;
use App\Enums\PrivacyLevel;
use App\Enums\Role;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Resources\Guardians\GuardianResource;
use App\Filament\Resources\Orphans\Pages\CreateOrphan;
use App\Filament\Resources\Orphans\Pages\EditOrphan;
use App\Filament\Resources\Orphans\Pages\ListOrphans;
use App\Filament\Resources\Orphans\Pages\ViewOrphan;
use App\Filament\Resources\Orphans\RelationManagers\DocumentsRelationManager;
use App\Filament\Resources\Orphans\RelationManagers\SponsorshipsRelationManager;
use App\Filament\Resources\Orphans\RelationManagers\UpdatesRelationManager;
use App\Models\Orphan;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class OrphanResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = Orphan::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'full_name';

    protected static function labelKey(): string
    {
        return 'orphan';
    }

    protected static function groupKey(): string
    {
        return 'orphans';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('admin.sections.identity'))->columns(2)->schema([
                TextInput::make('full_name')->label(__('admin.fields.full_name'))->required()->maxLength(255),
                TextInput::make('display_name')->label(__('admin.fields.display_name'))->required()->maxLength(60),
                DatePicker::make('birth_date')->label(__('admin.fields.birth_date'))->required()->maxDate(now()),
                Select::make('gender')->label(__('admin.fields.gender'))->options(Gender::class)->required(),
                TextInput::make('education_stage')->label(__('admin.fields.education_stage')),
                FileUpload::make('photo_path')->label(__('admin.fields.photo'))->image()->disk('local')
                    ->directory('orphan-photos')->visibility('private')->maxSize(4096),
                Textarea::make('health_summary')->label(__('admin.fields.health_summary'))->columnSpanFull(),
            ]),
            Section::make(__('admin.sections.family'))->columns(2)->schema([
                Select::make('guardian_id')->label(__('admin.fields.guardian'))->relationship('guardian', 'name')
                    ->searchable()->preload()->required()
                    ->createOptionForm(fn (Schema $s) => GuardianResource::form($s)),
                Select::make('agent_id')->label(__('admin.fields.agent'))
                    ->options(fn () => User::role(Role::Agent->value)->pluck('name', 'id'))->searchable(),
                Select::make('father_status')->label(__('admin.fields.father_status'))->options(ParentStatus::class)->required()->default(ParentStatus::Deceased),
                Select::make('mother_status')->label(__('admin.fields.mother_status'))->options(ParentStatus::class)->required()->default(ParentStatus::Alive),
            ]),
            Section::make(__('admin.sections.status'))->columns(2)->schema([
                Select::make('privacy_level')->label(__('admin.fields.privacy_level'))->options(PrivacyLevel::class)
                    ->default(PrivacyLevel::Initials)->required()->helperText(__('admin.messages.privacy_hint')),
                Select::make('status')->label(__('admin.fields.status'))->options(OrphanStatus::class)
                    ->default(OrphanStatus::Waiting)->required(),
            ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(['default' => 1, 'xl' => 5])->components([
            Section::make(__('admin.sections.identity'))->columnSpan(['xl' => 3])->columns(3)->schema([
                ImageEntry::make('photo_path')->label(__('admin.fields.photo'))->disk('local')->visibility('private')->circular()->placeholder('-'),
                TextEntry::make('code')->label(__('admin.fields.code'))->copyable(),
                TextEntry::make('full_name')->label(__('admin.fields.full_name')),
                TextEntry::make('display_name')->label(__('admin.fields.display_name')),
                TextEntry::make('birth_date')->label(__('admin.fields.birth_date'))->date()
                    ->suffix(fn (Orphan $r) => ' ('.$r->age().')'),
                TextEntry::make('gender')->label(__('admin.fields.gender'))->badge(),
                TextEntry::make('education_stage')->label(__('admin.fields.education_stage'))->placeholder('-'),
                TextEntry::make('health_summary')->label(__('admin.fields.health_summary'))->placeholder('-')->columnSpan(2),
            ]),
            Group::make([
                Section::make(__('admin.sections.family'))->columns(2)->schema([
                    TextEntry::make('guardian.name')->label(__('admin.fields.guardian'))
                        ->suffix(fn (Orphan $r) => ' ('.$r->guardian?->relationship.')'),
                    TextEntry::make('guardian.phone')->label(__('admin.fields.phone')),
                    TextEntry::make('guardian.region')->label(__('admin.fields.region')),
                    TextEntry::make('agent.name')->label(__('admin.fields.agent'))->placeholder('-'),
                    TextEntry::make('father_status')->label(__('admin.fields.father_status'))->badge(),
                    TextEntry::make('mother_status')->label(__('admin.fields.mother_status'))->badge(),
                ]),
                Section::make(__('admin.sections.status'))->columns(2)->schema([
                    TextEntry::make('status')->label(__('admin.fields.status'))->badge(),
                    TextEntry::make('privacy_level')->label(__('admin.fields.privacy_level'))->badge(),
                    TextEntry::make('documents_reviewed_at')->label(__('admin.fields.documents_reviewed_at'))->dateTime()->placeholder('-'),
                ]),
            ])->columnSpan(['xl' => 2]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->emptyStateHeading(static::getEmptyStateHeading())->emptyStateDescription(null)
            ->columns([
                TextColumn::make('code')->label(__('admin.fields.code'))->searchable()->toggleable(),
                TextColumn::make('full_name')->label(__('admin.fields.full_name'))->extraAttributes(['class' => 'ui-name'])->searchable()->sortable(),
                TextColumn::make('birth_date')->label(__('admin.fields.age'))->sortable()
                    ->formatStateUsing(fn (Orphan $record) => $record->age()),
                TextColumn::make('gender')->label(__('admin.fields.gender'))->badge()->toggleable(),
                TextColumn::make('guardian.name')->label(__('admin.fields.guardian'))->searchable()->toggleable(),
                TextColumn::make('guardian.region')->label(__('admin.fields.region'))->toggleable(),
                TextColumn::make('agent.name')->label(__('admin.fields.agent'))->placeholder('-')->toggleable(),
                TextColumn::make('privacy_level')->label(__('admin.fields.privacy_level'))->badge()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('status')->label(__('admin.fields.status'))->badge()->sortable(),
                TextColumn::make('documents_reviewed_at')->label(__('admin.fields.documents_reviewed_at'))->date()->placeholder('-')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('status')->label(__('admin.fields.status'))->options(OrphanStatus::class),
                SelectFilter::make('agent_id')->label(__('admin.fields.agent'))
                    ->options(fn () => User::role(Role::Agent->value)->pluck('name', 'id')),
                SelectFilter::make('privacy_level')->label(__('admin.fields.privacy_level'))->options(PrivacyLevel::class),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                static::markReviewedAction(),
            ]);
    }

    public static function markReviewedAction(): Action
    {
        return Action::make('markReviewed')
            ->label(__('admin.actions.mark_reviewed'))
            ->icon(Heroicon::OutlinedDocumentCheck)
            ->color('success')
            ->requiresConfirmation()
            ->visible(fn (Orphan $record) => $record->documents_reviewed_at === null)
            ->action(function (Orphan $record) {
                // Flow 1: documents are reviewed before matching — approving an empty file is not a review.
                if (! $record->documents()->exists()) {
                    Notification::make()->title(__('admin.messages.no_documents'))->danger()->send();

                    return;
                }
                $record->update(['documents_reviewed_at' => now()]);
                Notification::make()->title(__('admin.messages.reviewed'))->success()->send();
            });
    }

    public static function getRelations(): array
    {
        return [
            DocumentsRelationManager::class,
            SponsorshipsRelationManager::class,
            UpdatesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrphans::route('/'),
            'create' => CreateOrphan::route('/create'),
            'view' => ViewOrphan::route('/{record}'),
            'edit' => EditOrphan::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getNavigationBadge(): ?string
    {
        $n = Orphan::query()->where('status', OrphanStatus::Waiting)->whereNotNull('documents_reviewed_at')->count();

        return $n ? (string) $n : null;
    }
}
