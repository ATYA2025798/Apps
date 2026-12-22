<?php

namespace App\Filament\Resources\Students;

use App\Enums\Direction;
use App\Enums\Gender;
use App\Enums\Role;
use App\Enums\StudentLevel;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Concerns\ScopesToUser;
use App\Filament\Resources\Students\Pages\CreateStudent;
use App\Filament\Resources\Students\Pages\EditStudent;
use App\Filament\Resources\Students\Pages\ListStudents;
use App\Filament\Resources\Students\Pages\ViewStudent;
use App\Filament\Resources\Students\RelationManagers\RecitationsRelationManager;
use App\Models\Circle;
use App\Models\Student;
use App\Models\User;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class StudentResource extends Resource
{
    use LocalizedResource, ScopesToUser;

    protected static ?string $model = Student::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    protected static function labelKey(): string
    {
        return 'student';
    }

    protected static function groupKey(): string
    {
        return 'people';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('admin.sections.student'))->columns(2)->schema([
                TextInput::make('name')->label(__('admin.fields.name'))->required()->maxLength(255),
                Select::make('gender')->label(__('admin.fields.gender'))->options(Gender::class)->required()->default(Gender::Male->value),
                DatePicker::make('birth_date')->label(__('admin.fields.birth_date'))->maxDate(now()),
                DatePicker::make('joined_on')->label(__('admin.fields.joined_on'))->default(now())->maxDate(now()->addDay()),
                Select::make('circle_id')->label(__('admin.fields.circle'))->searchable()->preload()
                    ->options(fn () => Circle::query()->visibleTo(auth()->user())->pluck('name', 'id')),
                Select::make('parent_id')->label(__('admin.fields.parent'))->searchable()
                    ->getSearchResultsUsing(fn (string $search) => User::role(Role::Parent->value)
                        ->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"))
                        ->limit(30)->get()->mapWithKeys(fn (User $u) => [$u->id => "{$u->name}، {$u->phone}"]))
                    ->getOptionLabelUsing(fn ($value) => ($u = User::find($value)) ? "{$u->name}، {$u->phone}" : null),
                Select::make('level')->label(__('admin.fields.level'))->options(StudentLevel::class)->required()->default(StudentLevel::Beginner->value),
                TextInput::make('prior_pages')->label(__('admin.fields.prior_pages'))->numeric()->minValue(0)->maxValue(604)->default(0)
                    ->helperText(__('admin.fields.prior_pages_help')),
                Toggle::make('is_active')->label(__('admin.fields.is_active'))->default(true),
                Textarea::make('notes')->label(__('admin.fields.notes'))->columnSpanFull(),
            ]),
            Section::make(__('admin.sections.plan'))->relationship('plan')->columns(3)->schema([
                TextInput::make('daily_new_lines')->label(__('admin.fields.daily_new_lines'))->numeric()->minValue(1)->maxValue(60)->default(5)
                    ->helperText(__('admin.fields.daily_new_lines_help')),
                TextInput::make('daily_review_pages')->label(__('admin.fields.daily_review_pages'))->numeric()->minValue(1)->maxValue(40)->default(5),
                Select::make('direction')->label(__('admin.fields.direction'))->options(Direction::class)->default(Direction::FromNas->value)->required(),
            ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            ViewEntry::make('shelf')->hiddenLabel()->view('filament.students.shelf')->columnSpanFull(),
            Section::make(__('admin.sections.student'))->columns(4)->columnSpanFull()->schema([
                TextEntry::make('circle.name')->label(__('admin.fields.circle')),
                TextEntry::make('circle.teacher.name')->label(__('admin.fields.teacher')),
                TextEntry::make('parent.name')->label(__('admin.fields.parent'))
                    ->suffix(fn (Student $r) => $r->parent ? '، '.$r->parent->phone : ''),
                TextEntry::make('level')->label(__('admin.fields.level'))->badge(),
                TextEntry::make('age')->label(__('admin.fields.age'))->state(fn (Student $r) => $r->age()),
                TextEntry::make('plan.daily_review_pages')->label(__('admin.fields.daily_review_pages')),
                TextEntry::make('plan.daily_new_lines')->label(__('admin.fields.daily_new_lines')),
                TextEntry::make('plan.direction')->label(__('admin.fields.direction'))->badge(),
            ]),
            Section::make(__('admin.sections.map'))->description(__('admin.sections.map_desc'))->columnSpanFull()->schema([
                ViewEntry::make('map')->hiddenLabel()->view('filament.students.mushaf-map'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('admin.fields.name'))->searchable()->sortable()->extraAttributes(['class' => 'ui-name']),
                TextColumn::make('circle.name')->label(__('admin.fields.circle'))->sortable(),
                TextColumn::make('parent.phone')->label(__('admin.fields.parent'))->searchable(),
                TextColumn::make('level')->label(__('admin.fields.level'))->badge(),
                TextColumn::make('memorized')->label(__('admin.fields.memorized_pages'))
                    ->state(fn (Student $r) => $r->page_progress_count)->sortable(query: fn (Builder $query, string $direction) => $query->orderBy('page_progress_count', $direction)),
                TextColumn::make('weak')->label(__('admin.fields.weak_pages'))
                    ->state(fn (Student $r) => $r->weak_pages_count),
                IconColumn::make('is_active')->label(__('admin.fields.is_active'))->boolean(),
            ])
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['circle', 'parent'])->withCount(['pageProgress', 'pageProgress as weak_pages_count' => fn ($w) => $w->where('status', 'weak')]))
            ->filters([
                SelectFilter::make('circle_id')->label(__('admin.fields.circle'))
                    ->options(fn () => Circle::query()->visibleTo(auth()->user())->pluck('name', 'id')),
                SelectFilter::make('level')->label(__('admin.fields.level'))->options(StudentLevel::class),
            ])
            ->recordActions([ViewAction::make(), EditAction::make()]);
    }

    public static function getRelations(): array
    {
        return [RecitationsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStudents::route('/'),
            'create' => CreateStudent::route('/create'),
            'view' => ViewStudent::route('/{record}'),
            'edit' => EditStudent::route('/{record}/edit'),
        ];
    }
}
