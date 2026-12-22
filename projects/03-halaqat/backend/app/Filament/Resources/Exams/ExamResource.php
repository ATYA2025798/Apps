<?php

namespace App\Filament\Resources\Exams;

use App\Filament\Concerns\LocalizedResource;
use App\Filament\Concerns\ScopesToUser;
use App\Filament\Resources\Exams\Pages\ManageExams;
use App\Models\Exam;
use App\Models\Student;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ExamResource extends Resource
{
    use LocalizedResource, ScopesToUser;

    protected static ?string $model = Exam::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static ?int $navigationSort = 3;

    protected static function labelKey(): string
    {
        return 'exam';
    }

    protected static function groupKey(): string
    {
        return 'daily';
    }

    public static function form(Schema $schema): Schema
    {
        $juz = array_combine(range(1, 30), range(1, 30));

        return $schema->components([
            Select::make('student_id')->label(__('admin.fields.student'))->required()->searchable()
                ->options(fn () => Student::query()->visibleTo(auth()->user())->orderBy('name')->pluck('name', 'id')),
            DatePicker::make('exam_date')->label(__('admin.fields.date'))->default(now('Asia/Gaza'))->required(),
            Select::make('juz_from')->label(__('admin.fields.juz_from'))->options($juz)->required(),
            Select::make('juz_to')->label(__('admin.fields.juz_to'))->options($juz)->required()->gte('juz_from'),
            TextInput::make('score')->label(__('admin.fields.score'))->numeric()->minValue(0)->maxValue(100)->required()->suffix('/100'),
            TextInput::make('notes')->label(__('admin.fields.notes'))->maxLength(500),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('exam_date', 'desc')
            ->columns([
                TextColumn::make('exam_date')->label(__('admin.fields.date'))->date('Y-m-d')->sortable(),
                TextColumn::make('student.name')->label(__('admin.fields.student'))->searchable()->extraAttributes(['class' => 'ui-name']),
                TextColumn::make('juz')->label(__('admin.fields.juz'))
                    ->state(fn (Exam $r) => $r->juz_from === $r->juz_to ? (string) $r->juz_from : $r->juz_from.'–'.$r->juz_to),
                TextColumn::make('score')->label(__('admin.fields.score'))->sortable()->badge()
                    ->color(fn (int $state) => $state >= 85 ? 'success' : ($state >= 65 ? 'warning' : 'danger')),
                TextColumn::make('examiner.name')->label(__('admin.fields.examiner')),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageExams::route('/')];
    }
}
