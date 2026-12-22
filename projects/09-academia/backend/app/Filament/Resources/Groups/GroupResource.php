<?php

namespace App\Filament\Resources\Groups;

use App\Actions\Certificates\BulkIssueCertificates;
use App\Actions\Groups\GenerateSessions;
use App\Enums\GroupStatus;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Resources\Groups\Pages\CreateGroup;
use App\Filament\Resources\Groups\Pages\EditGroup;
use App\Filament\Resources\Groups\Pages\ListGroups;
use App\Filament\Resources\Groups\Pages\ViewGroup;
use App\Filament\Resources\Groups\RelationManagers\AssessmentsRelationManager;
use App\Filament\Resources\Groups\RelationManagers\EnrollmentsRelationManager;
use App\Filament\Resources\Groups\RelationManagers\SessionsRelationManager;
use App\Models\Course;
use App\Models\Group;
use App\Models\Room;
use App\Models\Trainer;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class GroupResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = Group::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'code';

    protected static function labelKey(): string
    {
        return 'group';
    }

    protected static function groupKey(): string
    {
        return 'teaching';
    }

    /** Trainers only see their own groups. */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        return $user && ! $user->isOffice() ? $query->taughtBy($user) : $query;
    }

    /** @return array<int, string> */
    public static function weekdayOptions(): array
    {
        // Gaza week starts on Saturday
        return collect([6, 7, 1, 2, 3, 4, 5])->mapWithKeys(fn ($d) => [$d => __('admin.weekdays.'.$d)])->all();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('admin.sections.basic'))->schema([
                TextInput::make('code')->label(__('admin.fields.code'))->required()->maxLength(30)->unique(ignoreRecord: true)->extraInputAttributes(['dir' => 'ltr'])
                    ->default(fn () => 'G-'.now()->format('ym').'-'.str_pad((string) (Group::withTrashed()->count() + 1), 2, '0', STR_PAD_LEFT)),
                Select::make('course_id')->label(__('admin.fields.course'))->options(fn () => Course::query()->orderBy('title')->pluck('title', 'id'))->searchable()->required(),
                Select::make('trainer_id')->label(__('admin.fields.trainer'))->options(fn () => Trainer::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id'))->searchable()->required(),
                Select::make('room_id')->label(__('admin.fields.room'))->options(fn () => Room::query()->pluck('name', 'id')),
                TextInput::make('capacity')->label(__('admin.fields.capacity'))->numeric()->minValue(1)->maxValue(500)->default(20)->required(),
                Select::make('status')->label(__('admin.fields.status'))->options(GroupStatus::class)->default(GroupStatus::Open->value)->required(),
            ])->columns(3),
            Section::make(__('admin.sections.schedule'))->schema([
                DatePicker::make('start_date')->label(__('admin.fields.start_date'))->required(),
                DatePicker::make('end_date')->label(__('admin.fields.end_date'))->required()->afterOrEqual('start_date'),
                TimePicker::make('start_time')->label(__('admin.fields.start_time'))->seconds(false)->format('H:i')->required(),
                TimePicker::make('end_time')->label(__('admin.fields.end_time'))->seconds(false)->format('H:i')->required()->after('start_time'),
                CheckboxList::make('days')->label(__('admin.fields.days'))->options(static::weekdayOptions())->columns(7)->required()->columnSpanFull()
                    ->dehydrateStateUsing(fn ($state) => array_values(array_map('intval', (array) $state))),
            ])->columns(4),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('start_date', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['course', 'trainer', 'room'])->withCount('attendingEnrollments'))
            ->columns([
                TextColumn::make('code')->label(__('admin.fields.code'))->searchable()->sortable(),
                TextColumn::make('course.title')->label(__('admin.fields.course'))->searchable()->wrap()->extraCellAttributes(['style' => 'min-width: 13rem']),
                TextColumn::make('trainer.name')->label(__('admin.fields.trainer'))->description(fn (Group $g) => $g->room?->name),
                TextColumn::make('room.name')->label(__('admin.fields.room'))->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('start_date')->label(__('admin.fields.start_date'))->date('Y-m-d')->sortable(),
                TextColumn::make('end_date')->label(__('admin.fields.end_date'))->date('Y-m-d')->sortable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('days')->label(__('admin.fields.days'))
                    ->state(fn (Group $g) => collect($g->days)->map(fn ($d) => __('admin.weekdays.'.$d))->implode('، '))->description(fn (Group $g) => substr((string) $g->start_time, 0, 5)),
                TextColumn::make('attending_enrollments_count')->label(__('admin.fields.seats'))->state(fn (Group $g) => $g->attending_enrollments_count.' / '.$g->capacity),
                TextColumn::make('status')->label(__('admin.fields.status'))->badge(),
            ])
            ->filters([
                SelectFilter::make('status')->label(__('admin.fields.status'))->options(GroupStatus::class),
                SelectFilter::make('trainer_id')->label(__('admin.fields.trainer'))->options(fn () => Trainer::query()->pluck('name', 'id')),
                SelectFilter::make('course_id')->label(__('admin.fields.course'))->options(fn () => Course::query()->pluck('title', 'id')),
            ])
            ->recordActions([ViewAction::make(), EditAction::make()]);
    }

    /** Two groups in one hall, or one trainer in two halls: say it now, not when both arrive. */
    public static function warnClashes(Group $group): void
    {
        $lines = $group->clashes()->map(fn (Group $g) => __($g->room_id && $g->room_id === $group->room_id ? 'admin.actions.clash_room' : 'admin.actions.clash_trainer', [
            'code' => $g->code, 'from' => substr((string) $g->start_time, 0, 5), 'to' => substr((string) $g->end_time, 0, 5),
        ]));
        if ($lines->isNotEmpty()) {
            Notification::make()->warning()->persistent()->title(__('admin.actions.clash'))->body($lines->map(fn ($x) => e($x))->implode('<br>'))->send();
        }
    }

    public static function generateSessionsAction(): Action
    {
        return Action::make('generateSessions')->label(__('admin.actions.generate_sessions'))->icon(Heroicon::OutlinedCalendarDays)
            ->authorize(fn (Group $record) => auth()->user()->can('update', $record))
            ->requiresConfirmation()
            ->action(function (Group $record) {
                $n = app(GenerateSessions::class)->handle($record);
                Notification::make()->success()->title(__('admin.actions.sessions_generated', ['count' => $n]))->send();
            });
    }

    public static function bulkIssueAction(): Action
    {
        return Action::make('bulkIssue')->label(__('admin.actions.bulk_issue'))->icon(Heroicon::OutlinedTrophy)->color('gray')
            ->authorize(fn (Group $record) => auth()->user()->can('issueCertificates', $record))
            ->requiresConfirmation()
            ->action(function (Group $record) {
                $r = app(BulkIssueCertificates::class)->handle($record, auth()->user());
                $body = collect($r['skipped'])->map(fn ($s) => $s['student'].': '.implode('، ', $s['reasons']))->implode("\n");
                Notification::make()->success()
                    ->title(__('academia.certificate.bulk_done', ['issued' => count($r['issued']), 'skipped' => count($r['skipped'])]))
                    ->body($body !== '' ? __('admin.actions.skipped_list')."\n".$body : null)
                    ->persistent()->send();
            });
    }

    public static function getRelations(): array
    {
        return [SessionsRelationManager::class, EnrollmentsRelationManager::class, AssessmentsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGroups::route('/'),
            'create' => CreateGroup::route('/create'),
            'view' => ViewGroup::route('/{record}'),
            'edit' => EditGroup::route('/{record}/edit'),
        ];
    }
}
