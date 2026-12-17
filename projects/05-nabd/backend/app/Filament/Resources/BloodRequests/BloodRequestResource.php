<?php

namespace App\Filament\Resources\BloodRequests;

use App\Actions\Requests\CreateBloodRequest;
use App\Enums\BloodType;
use App\Enums\Component;
use App\Enums\RequestStatus;
use App\Enums\Urgency;
use App\Exceptions\BusinessRuleException;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Concerns\ScopesToUser;
use App\Filament\Resources\BloodRequests\Pages\CreateBloodRequestPage;
use App\Filament\Resources\BloodRequests\Pages\ListBloodRequests;
use App\Filament\Resources\BloodRequests\Pages\ViewBloodRequest;
use App\Filament\Resources\BloodRequests\RelationManagers\ResponsesRelationManager;
use App\Models\BloodRequest;
use App\Models\Hospital;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Exceptions\Halt;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class BloodRequestResource extends Resource
{
    use LocalizedResource, ScopesToUser;

    protected static ?string $model = BloodRequest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBellAlert;

    protected static ?int $navigationSort = 1;

    protected static function labelKey(): string
    {
        return 'request';
    }

    protected static function groupKey(): string
    {
        return 'requests';
    }

    public static function getNavigationBadge(): ?string
    {
        $user = auth()->user();
        $n = $user ? BloodRequest::query()->visibleTo($user)->open()->count() : 0;

        return $n > 0 ? (string) $n : null;
    }

    public static function form(Schema $schema): Schema
    {
        $isAdmin = (bool) auth()->user()?->isAdmin();

        return $schema->components([
            Section::make(__('admin.sections.need'))->columns(2)->schema([
                Select::make('hospital_id')->label(__('admin.fields.hospital'))->visible($isAdmin)->required($isAdmin)
                    ->options(fn () => Hospital::query()->verified()->orderBy('name')->pluck('name', 'id'))
                    ->helperText(__('admin.help.verified_only')),
                Select::make('blood_type')->label(__('admin.fields.blood_type'))->options(BloodType::options())->required(),
                Select::make('component')->label(__('admin.fields.component'))->options(Component::class)->default(Component::Whole->value)->required(),
                TextInput::make('units_needed')->label(__('admin.fields.units_needed'))->numeric()->minValue(1)->maxValue(50)->default(1)->required(),
                Select::make('urgency')->label(__('admin.fields.urgency'))->options(Urgency::class)->default(Urgency::Urgent->value)->required(),
                TextInput::make('expires_in_hours')->label(__('admin.fields.expires_in_hours'))->numeric()
                    ->minValue(config('nabd.request_hours.min'))->maxValue(config('nabd.request_hours.max'))
                    ->default(config('nabd.request_hours.default'))->suffix(__('admin.units.hours'))->required(),
            ]),
            Section::make(__('admin.sections.patient'))->columns(2)->schema([
                TextInput::make('patient_initials')->label(__('admin.fields.patient_initials'))->required()->maxLength(5)
                    ->regex('/^[\p{L}][\p{L}.\s]{0,3}[\p{L}.]?$/u')->helperText(__('admin.help.initials')),
                TextInput::make('department')->label(__('admin.fields.department'))->maxLength(80),
                TextInput::make('notes')->label(__('admin.fields.notes'))->maxLength(255)->columnSpanFull()->helperText(__('admin.help.no_health_data')),
            ]),
        ]);
    }

    /** @param array<string, mixed> $data */
    public static function createFromForm(array $data): BloodRequest
    {
        try {
            $result = app(CreateBloodRequest::class)->handle($data, auth()->user());
            Notification::make()->success()
                ->title(__('admin.actions.request_created', ['n' => $result['request']->notifications()->count()]))->send();

            return $result['request'];
        } catch (BusinessRuleException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
            throw new Halt;
        }
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(4)->columnSpanFull()->schema([
                TextEntry::make('blood_type')->label(__('admin.fields.blood_type'))->badge()->size('lg'),
                TextEntry::make('component')->label(__('admin.fields.component'))->badge(),
                TextEntry::make('urgency')->label(__('admin.fields.urgency'))->badge(),
                TextEntry::make('status')->label(__('admin.fields.status'))->badge(),
                TextEntry::make('units')->label(__('admin.fields.units'))
                    ->state(fn (BloodRequest $r) => __('admin.units.received_of', ['r' => $r->units_received, 'n' => $r->units_needed])),
                TextEntry::make('hospital.name')->label(__('admin.fields.hospital')),
                TextEntry::make('patient_initials')->label(__('admin.fields.patient_initials')),
                TextEntry::make('department')->label(__('admin.fields.department'))->placeholder('—'),
                TextEntry::make('created_at')->label(__('admin.fields.created_at'))->since(),
                TextEntry::make('expires_at')->label(__('admin.fields.expires_at'))->since(),
                TextEntry::make('last_batch_no')->label(__('admin.fields.batches'))
                    ->state(fn (BloodRequest $r) => __('admin.units.batches', ['b' => $r->last_batch_no, 'n' => $r->notifications()->count()])),
                TextEntry::make('fulfilled_at')->label(__('admin.fields.fulfilled_at'))->since()->placeholder('—'),
                TextEntry::make('notes')->label(__('admin.fields.notes'))->placeholder('—')->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return static::localizedEmptyState($table)
            ->defaultSort('created_at', 'desc')
            ->poll('30s')
            ->modifyQueryUsing(fn (Builder $query) => $query->with('hospital'))
            ->columns([
                TextColumn::make('blood_type')->label(__('admin.fields.blood_type'))->badge()->sortable(),
                TextColumn::make('component')->label(__('admin.fields.component'))->badge(),
                TextColumn::make('urgency')->label(__('admin.fields.urgency'))->badge(),
                TextColumn::make('units')->label(__('admin.fields.units'))
                    ->state(fn (BloodRequest $r) => $r->units_received.' / '.$r->units_needed),
                TextColumn::make('hospital.name')->label(__('admin.fields.hospital'))->searchable(),
                TextColumn::make('department')->label(__('admin.fields.department'))->toggleable(),
                TextColumn::make('status')->label(__('admin.fields.status'))->badge(),
                TextColumn::make('created_at')->label(__('admin.fields.created_at'))->since()->sortable(),
                TextColumn::make('expires_at')->label(__('admin.fields.expires_at'))->since()->sortable()->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status')->label(__('admin.fields.status'))->options(RequestStatus::class)->default(RequestStatus::Open->value),
                SelectFilter::make('blood_type')->label(__('admin.fields.blood_type'))->options(BloodType::options()),
                SelectFilter::make('urgency')->label(__('admin.fields.urgency'))->options(Urgency::class),
                ...(auth()->user()?->isAdmin() ? [SelectFilter::make('hospital_id')->label(__('admin.fields.hospital'))
                    ->options(fn () => Hospital::query()->pluck('name', 'id'))] : []),
            ])
            ->recordActions([ViewAction::make()]);
    }

    public static function getRelations(): array
    {
        return [ResponsesRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBloodRequests::route('/'),
            'create' => CreateBloodRequestPage::route('/create'),
            'view' => ViewBloodRequest::route('/{record}'),
        ];
    }
}
