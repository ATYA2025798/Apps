<?php

namespace App\Filament\Resources\Courses;

use App\Enums\CourseStatus;
use App\Enums\Currency;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Concerns\MoneyField;
use App\Filament\Resources\Courses\Pages\ManageCourses;
use App\Models\Course;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class CourseResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = Course::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'title';

    protected static function labelKey(): string
    {
        return 'course';
    }

    protected static function groupKey(): string
    {
        return 'academy';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('admin.sections.basic'))->schema([
                TextInput::make('title')->label(__('admin.fields.title'))->required()->maxLength(255)
                    ->live(onBlur: true)->afterStateUpdated(fn (Set $set, ?string $state, string $operation) => $operation === 'create' ? $set('slug', Str::slug((string) $state) ?: 'course-'.Str::lower(Str::random(6))) : null),
                TextInput::make('slug')->label(__('admin.fields.slug'))->required()->maxLength(255)->unique(ignoreRecord: true)->alphaDash()->extraInputAttributes(['dir' => 'ltr']),
                TextInput::make('category')->label(__('admin.fields.category'))->maxLength(60),
                TextInput::make('duration_hours')->label(__('admin.fields.duration_hours'))->numeric()->minValue(1)->maxValue(1000)->required(),
                MoneyField::make('price_minor', __('admin.fields.price'))->required(),
                Select::make('currency')->label(__('admin.fields.currency'))->options(Currency::class)->default(Currency::ILS->value)->required(),
                Select::make('status')->label(__('admin.fields.status'))->options(CourseStatus::class)->default(CourseStatus::Draft->value)->required(),
                FileUpload::make('image_path')->label(__('admin.fields.image'))->image()->disk('public')->directory('courses')->maxSize(1024),
                Textarea::make('description')->label(__('admin.fields.description'))->rows(4)->columnSpanFull(),
            ])->columns(2),
            Section::make(__('admin.sections.certificate_rules'))->schema([
                TextInput::make('min_attendance_pct')->label(__('admin.fields.min_attendance_pct'))->numeric()->minValue(0)->maxValue(100)->default(75)->suffix('%')->required(),
                TextInput::make('min_grade_pct')->label(__('admin.fields.min_grade_pct'))->numeric()->minValue(0)->maxValue(100)->default(60)->suffix('%')->required(),
            ])->columns(2),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('title')
            ->columns([
                TextColumn::make('title')->label(__('admin.fields.title'))->searchable()->sortable()->description(fn (Course $c) => $c->category),
                TextColumn::make('duration_hours')->label(__('admin.fields.duration_hours'))->sortable(),
                TextColumn::make('price_minor')->label(__('admin.fields.price'))->state(fn (Course $c) => $c->formattedPrice())->sortable(),
                TextColumn::make('groups_count')->counts('groups')->label(__('admin.resources.group.many')),
                TextColumn::make('min_attendance_pct')->label(__('admin.fields.min_attendance_pct'))->suffix('%')->toggleable(),
                TextColumn::make('min_grade_pct')->label(__('admin.fields.min_grade_pct'))->suffix('%')->toggleable(),
                TextColumn::make('status')->label(__('admin.fields.status'))->badge(),
            ])
            ->filters([
                SelectFilter::make('status')->label(__('admin.fields.status'))->options(CourseStatus::class),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageCourses::route('/')];
    }
}
