<?php

namespace App\Filament\Resources\Appointments;

use App\Actions\Booking\BookAppointment;
use App\Actions\Booking\CancelAppointment;
use App\Actions\Queue\CheckInAppointment;
use App\Domain\Booking\SlotFinder;
use App\Enums\AppointmentSource;
use App\Enums\AppointmentStatus;
use App\Exceptions\BusinessRuleException;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Concerns\ScopesToUser;
use App\Filament\Resources\Appointments\Pages\ManageAppointments;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Patient;
use App\Support\Clock;
use App\Support\Phone;
use App\Support\Reminder;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Exceptions\Halt;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AppointmentResource extends Resource
{
    use LocalizedResource, ScopesToUser;

    protected static ?string $model = Appointment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?int $navigationSort = 2;

    protected static function labelKey(): string
    {
        return 'appointment';
    }

    protected static function groupKey(): string
    {
        return 'daily';
    }

    public static function canEdit($record): bool
    {
        return false; // changes go through actions (check in / cancel); rebook to move a slot
    }

    /** @return array<int, string> */
    public static function doctorOptions(): array
    {
        return Doctor::query()->visibleTo(auth()->user())->active()->orderBy('name')->pluck('name', 'id')->all();
    }

    /** Booking form used by reception (phone bookings). Slots come from the same SlotFinder as the app and web page. */
    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('doctor_id')->label(__('admin.fields.doctor'))->options(fn () => static::doctorOptions())->required()->live()
                ->afterStateUpdated(fn (Set $set) => $set('time', null)),
            DatePicker::make('date')->label(__('admin.fields.date'))->required()->live()->default(Clock::today())
                ->minDate(Clock::today())->afterStateUpdated(fn (Set $set) => $set('time', null)),
            Select::make('time')->label(__('admin.fields.time'))->required()
                ->options(function (Get $get) {
                    $doctor = $get('doctor_id') ? Doctor::query()->visibleTo(auth()->user())->find($get('doctor_id')) : null;
                    if (! $doctor || ! $get('date')) {
                        return [];
                    }
                    $slots = app(SlotFinder::class)->slots($doctor, substr((string) $get('date'), 0, 10));

                    return collect($slots)->where('available', true)->mapWithKeys(fn ($s) => [$s['time'] => $s['time']])->all();
                }),
            Select::make('source')->label(__('admin.fields.source'))->options([
                AppointmentSource::Phone->value => AppointmentSource::Phone->label(),
                AppointmentSource::WalkIn->value => AppointmentSource::WalkIn->label(),
            ])->default(AppointmentSource::Phone->value)->required(),
            TextInput::make('phone')->label(__('admin.fields.patient_phone'))->tel()->required()->regex(Phone::ANY_REGEX)
                ->extraInputAttributes(['dir' => 'ltr'])->live(onBlur: true)
                ->afterStateUpdated(function (Set $set, ?string $state) {
                    $known = $state ? Patient::query()->visibleTo(auth()->user())->where('phone', $state)->value('name') : null;
                    if ($known) {
                        $set('name', $known);
                    }
                }),
            TextInput::make('name')->label(__('admin.fields.patient_name'))->required()->maxLength(120),
        ])->columns(2);
    }

    public static function book(array $data): Appointment
    {
        try {
            $data['date'] = substr((string) $data['date'], 0, 10);

            return app(BookAppointment::class)->handle($data, AppointmentSource::from($data['source']), auth()->user())['appointment'];
        } catch (BusinessRuleException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
            throw new Halt;
        }
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort(fn (Builder $query) => $query->orderBy('date', 'desc')->orderBy('time'))
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['doctor.exceptions', 'patient', 'ticket']))
            ->columns([
                TextColumn::make('date')->label(__('admin.fields.date'))->date('Y-m-d')->sortable(),
                TextColumn::make('time')->label(__('admin.fields.time'))->sortable(),
                TextColumn::make('doctor.name')->label(__('admin.fields.doctor')),
                TextColumn::make('patient.name')->state(fn (Appointment $a) => $a->personName())->label(__('admin.fields.patient'))->extraAttributes(['class' => 'ui-name'])->description(fn (Appointment $a) => $a->patient?->phone)
                    ->searchable(query: fn (Builder $query, string $search) => $query->where(fn (Builder $q) => $q->where('visitor_name', 'like', "%{$search}%")
                        ->orWhereHas('patient', fn ($p) => $p->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%")))),
                TextColumn::make('source')->label(__('admin.fields.source'))->badge(),
                TextColumn::make('status')->label(__('admin.fields.status'))->badge()->description(fn (Appointment $a) => $a->scheduleNotice() ? __('admin.exception.row') : null),
                TextColumn::make('ticket.number')->label(__('admin.fields.ticket'))->placeholder(__('admin.widgets.none')),
                TextColumn::make('code')->label(__('admin.fields.code'))->toggleable(isToggledHiddenByDefault: true)->copyable(),
                TextColumn::make('reminded_at')->label(__('admin.fields.reminded_at'))->since()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Filter::make('today')->label(__('admin.filters.today'))->default()->query(fn (Builder $query) => $query->where('date', Clock::today())),
                Filter::make('upcoming')->label(__('admin.filters.upcoming'))->query(fn (Builder $query) => $query->where('date', '>=', Clock::today())),
                SelectFilter::make('doctor_id')->label(__('admin.fields.doctor'))->options(fn () => static::doctorOptions()),
                SelectFilter::make('status')->label(__('admin.fields.status'))->options(AppointmentStatus::class),
                SelectFilter::make('source')->label(__('admin.fields.source'))->options(AppointmentSource::class),
                Filter::make('range')->schema([
                    DatePicker::make('from')->label(__('admin.filters.date_from')),
                    DatePicker::make('to')->label(__('admin.filters.date_to')),
                ])->query(fn (Builder $query, array $data) => $query
                    ->when($data['from'] ?? null, fn ($q, $v) => $q->where('date', '>=', substr((string) $v, 0, 10)))
                    ->when($data['to'] ?? null, fn ($q, $v) => $q->where('date', '<=', substr((string) $v, 0, 10)))),
            ])
            ->recordActions([
                Action::make('checkIn')->label(__('admin.actions.check_in'))->icon(Heroicon::OutlinedCheckCircle)
                    ->visible(fn (Appointment $a) => $a->status === AppointmentStatus::Booked && $a->date->toDateString() === Clock::today())
                    ->authorize(fn (Appointment $record) => auth()->user()->can('update', $record))
                    ->action(function (Appointment $record) {
                        try {
                            $t = app(CheckInAppointment::class)->handle($record);
                            Notification::make()->success()->title(__('admin.actions.checked_in', ['number' => $t->number]))->send();
                        } catch (BusinessRuleException $e) {
                            Notification::make()->danger()->title($e->getMessage())->send();
                        }
                    }),
                Action::make('remind')->label(__('admin.actions.remind'))->icon(Heroicon::OutlinedChatBubbleLeftEllipsis)->color('gray')
                    ->visible(fn (Appointment $a) => $a->status === AppointmentStatus::Booked && $a->date->toDateString() >= Clock::today())
                    ->authorize(fn (Appointment $record) => auth()->user()->can('update', $record))
                    ->action(function (Appointment $record, $livewire) {
                        $record->update(['reminded_at' => now()]);
                        $livewire->js('window.open('.json_encode(Reminder::url($record)).', "_blank")');
                    }),
                Action::make('cancel')->label(__('admin.actions.cancel'))->icon(Heroicon::OutlinedXCircle)->color('danger')
                    ->visible(fn (Appointment $a) => $a->status === AppointmentStatus::Booked)
                    ->authorize(fn (Appointment $record) => auth()->user()->can('cancel', $record))
                    ->schema([TextInput::make('reason')->label(__('admin.fields.cancel_reason'))->maxLength(255)])
                    ->action(function (Appointment $record, array $data) {
                        app(CancelAppointment::class)->handle($record, $data['reason'] ?? null);
                        Notification::make()->success()->persistent()->title(__('admin.actions.cancelled', ['name' => $record->personName()]))
                            ->actions([Action::make('tell')->label(__('admin.actions.tell_patient'))->button()->url(Reminder::cancelledUrl($record), true)])
                            ->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageAppointments::route('/')];
    }
}
