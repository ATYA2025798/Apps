<?php

namespace App\Filament\Resources\Attendance;

use App\Actions\Attendance\RecordAttendance;
use App\Enums\AttendanceStatus;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Concerns\ScopesToUser;
use App\Filament\Resources\Attendance\Pages\ManageAttendance;
use App\Messaging\MessagingChannel;
use App\Models\Attendance;
use App\Models\Circle;
use App\Models\Student;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class AttendanceResource extends Resource
{
    use LocalizedResource, ScopesToUser;

    protected static ?string $model = Attendance::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?int $navigationSort = 2;

    protected static function labelKey(): string
    {
        return 'attendance';
    }

    protected static function groupKey(): string
    {
        return 'daily';
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('student_id')->label(__('admin.fields.student'))->required()->searchable()
                ->options(fn () => Student::query()->visibleTo(auth()->user())->where('is_active', true)->orderBy('name')->pluck('name', 'id')),
            DatePicker::make('date')->label(__('admin.fields.date'))->default(now('Asia/Gaza'))->maxDate(now('Asia/Gaza'))->required(),
            ToggleButtons::make('status')->label(__('admin.fields.status'))->options(AttendanceStatus::class)->inline()->required()
                ->default(AttendanceStatus::Present->value)->columnSpanFull(),
        ])->columns(2);
    }

    /** Create/overwrite through the business action (absence → parent notification). */
    public static function record(array $data): Attendance
    {
        $student = Student::query()->with(['circle', 'parent'])->findOrFail($data['student_id']);
        abort_unless(auth()->user()->can('teach', $student), 403);

        return app(RecordAttendance::class)->handle($student, $data['status'] instanceof AttendanceStatus ? $data['status'] : AttendanceStatus::from($data['status']), Carbon::parse($data['date']), auth()->user())['attendance'];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('date', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['student.parent', 'circle', 'recorder']))
            ->columns([
                TextColumn::make('date')->label(__('admin.fields.date'))->date('Y-m-d')->sortable(),
                TextColumn::make('student.name')->label(__('admin.fields.student'))->searchable()->extraAttributes(['class' => 'ui-name']),
                TextColumn::make('circle.name')->label(__('admin.fields.circle')),
                TextColumn::make('status')->label(__('admin.fields.status'))->badge(),
                IconColumn::make('parent_notified_at')->label(__('admin.fields.parent_notified'))->boolean()->falseIcon(false)
                    ->getStateUsing(fn (Attendance $r) => $r->parent_notified_at !== null),
                TextColumn::make('recorder.name')->label(__('admin.fields.recorded_by'))->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')->label(__('admin.fields.status'))->options(AttendanceStatus::class),
                SelectFilter::make('circle_id')->label(__('admin.fields.circle'))
                    ->options(fn () => Circle::query()->visibleTo(auth()->user())->pluck('name', 'id')),
                Filter::make('today')->label(__('admin.filters.today'))->query(fn (Builder $query) => $query->whereDate('date', today('Asia/Gaza')))->default(),
            ])
            ->recordActions([
                Action::make('whatsapp')->label(__('admin.actions.notify_whatsapp'))->icon(Heroicon::OutlinedChatBubbleLeftRight)->color('success')
                    ->visible(fn (Attendance $r) => $r->status === AttendanceStatus::Absent && $r->student?->parent?->phone)
                    ->url(fn (Attendance $r) => app(MessagingChannel::class)->send($r->student->parent->phone, __('halaqat.absence.whatsapp', [
                        'name' => $r->student->name, 'date' => $r->date->toDateString(), 'circle' => Circle::phraseAr($r->circle),
                    ], 'ar')), shouldOpenInNewTab: true),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageAttendance::route('/')];
    }
}
