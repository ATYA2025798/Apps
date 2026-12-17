<?php

namespace App\Filament\Resources\Recitations;

use App\Actions\Progress\RebuildStudentProgress;
use App\Actions\Recitations\RecordRecitation;
use App\Enums\RecitationType;
use App\Exceptions\BusinessRuleException;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Concerns\ScopesToUser;
use App\Filament\Resources\Recitations\Pages\ManageRecitations;
use App\Filament\Support\Fmt;
use App\Models\Circle;
use App\Models\Recitation;
use App\Models\Student;
use App\Models\Surah;
use App\Support\Quran\QuranIndex;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/** Recitations are immutable once recorded (they drive the review engine); delete rebuilds the student's map. */
class RecitationResource extends Resource
{
    use LocalizedResource, ScopesToUser;

    protected static ?string $model = Recitation::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static ?int $navigationSort = 1;

    protected static function labelKey(): string
    {
        return 'recitation';
    }

    protected static function groupKey(): string
    {
        return 'daily';
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    /** @return array<int, string> */
    private static function surahOptions(): array
    {
        return Surah::query()->orderBy('id')->get()->mapWithKeys(fn (Surah $s) => [$s->id => $s->id.'. '.$s->displayName()])->all();
    }

    private static function maxAyah(?int $surah): int
    {
        return $surah ? (int) Surah::query()->whereKey($surah)->value('ayah_count') : 286;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('student_id')->label(__('admin.fields.student'))->required()->searchable()
                ->options(fn () => Student::query()->visibleTo(auth()->user())->where('is_active', true)->orderBy('name')->pluck('name', 'id')),
            Select::make('type')->label(__('admin.fields.type'))->options(RecitationType::class)->required()->default(RecitationType::NewMemorization->value),
            DatePicker::make('recited_on')->label(__('admin.fields.date'))->default(now('Asia/Gaza'))->maxDate(now('Asia/Gaza'))->required(),
            Section::make(__('admin.sections.range'))->columns(4)->columnSpanFull()->schema([
                Select::make('from_surah')->label(__('admin.fields.from_surah'))->options(fn () => static::surahOptions())->searchable()->required()->live(),
                TextInput::make('from_ayah')->label(__('admin.fields.from_ayah'))->numeric()->minValue(1)->default(1)->required()
                    ->maxValue(fn (Get $get) => static::maxAyah((int) $get('from_surah'))),
                Select::make('to_surah')->label(__('admin.fields.to_surah'))->options(fn () => static::surahOptions())->searchable()->required()->live(),
                TextInput::make('to_ayah')->label(__('admin.fields.to_ayah'))->numeric()->minValue(1)->required()
                    ->maxValue(fn (Get $get) => static::maxAyah((int) $get('to_surah')))
                    ->rule(fn (Get $get) => function (string $attribute, mixed $value, \Closure $fail) use ($get) {
                        try {
                            app(QuranIndex::class)->pagesForRange((int) $get('from_surah'), (int) $get('from_ayah'), (int) $get('to_surah'), (int) $value);
                        } catch (BusinessRuleException $e) {
                            $fail($e->getMessage());
                        }
                    }),
            ]),
            Section::make(__('admin.sections.grading'))->columns(2)->columnSpanFull()->schema([
                Radio::make('grade')->label(__('admin.fields.grade'))->options([5 => '5 ★★★★★', 4 => '4 ★★★★', 3 => '3 ★★★', 2 => '2 ★★', 1 => '1 ★'])->inline()->required()->default(4),
                TextInput::make('mistakes')->label(__('admin.fields.mistakes'))->numeric()->minValue(0)->maxValue(200)->default(0),
                TextInput::make('note')->label(__('admin.fields.note'))->maxLength(500)->columnSpanFull(),
            ]),
        ])->columns(3);
    }

    /** Create through the business action (page computation + review engine). */
    public static function record(array $data): Recitation
    {
        $student = Student::query()->with('circle')->findOrFail($data['student_id']);
        abort_unless(auth()->user()->can('teach', $student), 403);

        return app(RecordRecitation::class)->handle($data + ['client_uuid' => (string) Str::uuid()], $student->circle?->teacher)['recitation'];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('recited_on', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['student', 'teacher', 'fromSurah', 'toSurah']))
            ->columns([
                TextColumn::make('recited_on')->label(__('admin.fields.date'))->date('Y-m-d')->sortable(),
                TextColumn::make('student.name')->label(__('admin.fields.student'))->searchable(),
                TextColumn::make('type')->label(__('admin.fields.type'))->badge(),
                TextColumn::make('range')->label(__('admin.fields.range'))->state(fn (Recitation $r) => $r->rangeLabel()),
                TextColumn::make('pages')->label(__('admin.fields.pages'))
                    ->state(fn (Recitation $r) => $r->from_page === $r->to_page ? (string) $r->from_page : $r->from_page.'–'.$r->to_page)
                    ->description(fn (Recitation $r) => $r->pages_count.' '.__('admin.fields.pages_count')),
                TextColumn::make('grade')->label(__('admin.fields.grade'))->formatStateUsing(fn (int $state) => Fmt::stars($state))
                    ->color(fn (int $state) => $state <= 2 ? 'danger' : ($state === 3 ? 'warning' : 'success'))->sortable(),
                TextColumn::make('mistakes')->label(__('admin.fields.mistakes'))->sortable(),
                TextColumn::make('teacher.name')->label(__('admin.fields.teacher'))->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('note')->label(__('admin.fields.note'))->limit(40)->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('type')->label(__('admin.fields.type'))->options(RecitationType::class),
                SelectFilter::make('circle')->label(__('admin.fields.circle'))
                    ->options(fn () => Circle::query()->visibleTo(auth()->user())->pluck('name', 'id'))
                    ->query(fn (Builder $query, array $data) => $data['value'] ? $query->whereHas('student', fn ($s) => $s->where('circle_id', $data['value'])) : $query),
                Filter::make('today')->label(__('admin.filters.today'))->query(fn (Builder $query) => $query->whereDate('recited_on', today('Asia/Gaza'))),
                Filter::make('last_7_days')->label(__('admin.filters.last_7_days'))->query(fn (Builder $query) => $query->where('recited_on', '>=', today('Asia/Gaza')->subDays(6))),
                SelectFilter::make('grade')->label(__('admin.fields.grade'))->options([1 => '1', 2 => '2', 3 => '3', 4 => '4', 5 => '5']),
            ])
            ->recordActions([
                DeleteAction::make()->after(fn (Recitation $record) => app(RebuildStudentProgress::class)->handle($record->student)),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageRecitations::route('/')];
    }
}
