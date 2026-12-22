<?php

namespace App\Filament\Resources\Doctors\RelationManagers;

use App\Enums\AppointmentStatus;
use App\Enums\ExceptionType;
use App\Filament\Resources\Appointments\AppointmentResource;
use App\Models\Appointment;
use App\Models\ScheduleException;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** Spec §2 schedule_exceptions: a day off, a late start (delay) or special hours for one date. */
class ExceptionsRelationManager extends RelationManager
{
    protected static string $relationship = 'exceptions';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.resources.exception.many');
    }

    protected static function getModelLabel(): ?string
    {
        return __('admin.resources.exception.one');
    }

    protected static function getPluralModelLabel(): ?string
    {
        return __('admin.resources.exception.many');
    }

    public function isReadOnly(): bool
    {
        return ! auth()->user()->can('manageExceptions', $this->getOwnerRecord());
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            DatePicker::make('date')->label(__('admin.fields.date'))->required()->minDate(now('Asia/Gaza')->startOfDay())
                ->unique(ignoreRecord: true, modifyRuleUsing: fn ($rule) => $rule->where('doctor_id', $this->getOwnerRecord()->id)),
            Select::make('type')->label(__('admin.fields.type'))->options(ExceptionType::class)->required()->live(),
            TextInput::make('delay_minutes')->label(__('admin.fields.delay_minutes'))->numeric()->minValue(5)->maxValue(480)
                ->visible(fn (Get $get) => $get('type') === ExceptionType::Delay->value || $get('type') === ExceptionType::Delay)
                ->required(fn (Get $get) => $get('type') === ExceptionType::Delay->value || $get('type') === ExceptionType::Delay),
            TimePicker::make('starts_at')->label(__('admin.fields.starts_at'))->seconds(false)->format('H:i')
                ->visible(fn (Get $get) => in_array($get('type'), [ExceptionType::CustomHours->value, ExceptionType::CustomHours], true))
                ->required(fn (Get $get) => in_array($get('type'), [ExceptionType::CustomHours->value, ExceptionType::CustomHours], true)),
            TimePicker::make('ends_at')->label(__('admin.fields.ends_at'))->seconds(false)->format('H:i')->after('starts_at')
                ->visible(fn (Get $get) => in_array($get('type'), [ExceptionType::CustomHours->value, ExceptionType::CustomHours], true))
                ->required(fn (Get $get) => in_array($get('type'), [ExceptionType::CustomHours->value, ExceptionType::CustomHours], true)),
            TextInput::make('note')->label(__('admin.fields.note'))->maxLength(255)->columnSpanFull(),
        ])->columns(2);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('date', 'desc')
            ->columns([
                TextColumn::make('date')->label(__('admin.fields.date'))->date('Y-m-d')->sortable(),
                TextColumn::make('type')->label(__('admin.fields.type'))->badge(),
                TextColumn::make('delay_minutes')->label(__('admin.fields.delay_minutes')),
                TextColumn::make('starts_at')->label(__('admin.fields.starts_at')),
                TextColumn::make('ends_at')->label(__('admin.fields.ends_at')),
                TextColumn::make('note')->label(__('admin.fields.note'))->limit(40),
            ])
            ->headerActions([CreateAction::make()->after(fn (ScheduleException $record) => $this->warnAboutBookings($record))])
            ->recordActions([EditAction::make()->after(fn (ScheduleException $record) => $this->warnAboutBookings($record)), DeleteAction::make()]);
    }

    /** People already booked do not know the day changed: tell reception how many and take them to the list. */
    private function warnAboutBookings(ScheduleException $exception): void
    {
        $date = $exception->date->toDateString();
        $count = Appointment::query()->where('doctor_id', $exception->doctor_id)->where('date', $date)
            ->where('status', AppointmentStatus::Booked)->with('doctor.exceptions')->get()
            ->filter(fn (Appointment $a) => $a->scheduleNotice() !== null)->count();
        if ($count === 0) {
            return;
        }
        Notification::make()->warning()->persistent()->title(trans_choice('admin.exception.affected', $count, ['date' => $date]))
            ->body(__('admin.exception.affected_help'))
            ->actions([Action::make('open')->label(__('admin.exception.open'))->button()->url(AppointmentResource::getUrl('index', ['filters' => [
                'today' => ['isActive' => false],
                'doctor_id' => ['value' => $exception->doctor_id],
                'status' => ['value' => AppointmentStatus::Booked->value],
                'range' => ['from' => $date, 'to' => $date],
            ]]))])
            ->send();
    }
}
