<?php

namespace App\Filament\Pages;

use App\Actions\Queue\AddWalkIn;
use App\Actions\Queue\CallNext;
use App\Actions\Queue\CheckInAppointment;
use App\Actions\Queue\FinishVisit;
use App\Actions\Queue\TicketTransition;
use App\Domain\Queue\QueueEntry;
use App\Domain\Queue\QueueOrder;
use App\Domain\Queue\QueueSnapshot;
use App\Enums\AppointmentStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\QueueTicket;
use App\Support\Clock;
use App\Support\Phone;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;

/**
 * Spec §5 "Queue Board": one column per doctor (waiting / current / done) with call, start, no-show,
 * recall, restore and "move to next" actions. Refreshes every 5 s (wire:poll) — every change is also
 * broadcast over Reverb for the TV display and the apps.
 * Drag-and-drop from the spec is replaced by "move to next" (decision recorded in the spec).
 */
class QueueBoard extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQueueList;

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.queue-board';

    protected Width|string|null $maxContentWidth = Width::Full;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.daily');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.queue.title');
    }

    public function getTitle(): string
    {
        return __('admin.queue.title');
    }

    public static function canAccess(): bool
    {
        $u = auth()->user();

        return (bool) $u && ($u->isStaff() || ($u->isDoctor() && $u->doctor !== null));
    }

    /** @return Collection<int, Doctor> */
    public function doctors(): Collection
    {
        $u = auth()->user();
        $q = Doctor::query()->visibleTo($u)->active()->with('clinic')->orderBy('room')->orderBy('name');
        if (! $u->isStaff()) {
            $q->whereKey($u->doctor?->id ?? 0);
        }

        return $q->get();
    }

    public function getSubheading(): ?string
    {
        return __('admin.queue.auto_refresh');
    }

    protected function getViewData(): array
    {
        $today = Clock::today();
        $now = Clock::now();

        return [
            'columns' => $this->doctors()->map(function (Doctor $d) use ($today, $now) {
                $s = QueueSnapshot::build($d, $today, $now);
                $late = $d->clinic?->late_grace_minutes ?? 15;

                return [
                    'doctor' => $d,
                    'snapshot' => $s,
                    'late' => collect($s->waiting)->filter(fn (QueueTicket $t) => $t->appointment
                        && QueueOrder::isLate(new QueueEntry($t->id, $t->checked_in_at, $t->appointment->startsAt()), $late))->pluck('id')->all(),
                    'done' => $s->tickets->filter(fn ($t) => $t->status->value === 'done')->sortByDesc('done_at')->take(5),
                    'skipped' => $s->tickets->filter(fn ($t) => $t->status->value === 'skipped'),
                ];
            }),
            'canFront' => auth()->user()->isStaff(),
        ];
    }

    // ---- actions on the board (each authorised through the policies) ----

    public function callNext(int $doctorId): void
    {
        $doctor = Doctor::query()->visibleTo(auth()->user())->findOrFail($doctorId);
        $this->authorize('operateQueue', $doctor);
        $this->run(function () use ($doctor) {
            $r = app(CallNext::class)->handle($doctor);
            $r['called']
                ? Notification::make()->success()->title(__('admin.actions.called', ['number' => $r['called']->number]))->send()
                : Notification::make()->info()->title(__('admin.actions.nobody'))->send();
        });
    }

    public function ticket(string $op, int $ticketId): void
    {
        $ticket = QueueTicket::query()->visibleTo(auth()->user())->findOrFail($ticketId);
        $this->authorize('operate', $ticket);
        $this->run(function () use ($op, $ticket) {
            $t = app(TicketTransition::class);
            match ($op) {
                'start' => $t->start($ticket),
                'skip' => $t->skip($ticket),
                'recall' => $t->recall($ticket),
                'restore' => $t->restore($ticket),
                'promote' => $t->promote($ticket),
                'finish' => app(FinishVisit::class)->handle($ticket),
            };
        });
    }

    private function run(callable $fn): void
    {
        try {
            $fn();
        } catch (BusinessRuleException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('checkIn')->label(__('admin.actions.check_in'))->icon(Heroicon::OutlinedCheckCircle)
                ->visible(fn () => auth()->user()->isStaff())
                ->schema([
                    Select::make('appointment_id')->label(__('admin.queue.today_appointments'))->required()->searchable()
                        ->options(fn () => Appointment::query()->visibleTo(auth()->user())->where('date', Clock::today())
                            ->where('status', AppointmentStatus::Booked)->with(['patient', 'doctor'])->orderBy('time')->get()
                            ->mapWithKeys(fn (Appointment $a) => [$a->id => $a->time.'، '.$a->patient?->name.' '.$a->patient?->phone.'، '.$a->doctor?->name])),
                ])
                ->action(function (array $data) {
                    $a = Appointment::query()->visibleTo(auth()->user())->findOrFail($data['appointment_id']);
                    $this->authorize('update', $a);
                    $this->run(function () use ($a) {
                        $t = app(CheckInAppointment::class)->handle($a);
                        Notification::make()->success()->title(__('admin.actions.checked_in', ['number' => $t->number]))->send();
                    });
                }),
            Action::make('walkIn')->label(__('admin.actions.walk_in'))->icon(Heroicon::OutlinedUserPlus)->color('gray')
                ->visible(fn () => auth()->user()->isStaff())
                ->schema([
                    Select::make('doctor_id')->label(__('admin.fields.doctor'))->required()
                        ->options(fn () => $this->doctors()->pluck('name', 'id')),
                    TextInput::make('phone')->label(__('admin.fields.patient_phone'))->tel()->regex(Phone::ANY_REGEX)->extraInputAttributes(['dir' => 'ltr']),
                    TextInput::make('name')->label(__('admin.fields.patient_name'))->maxLength(120)->requiredWith('phone'),
                ])
                ->action(function (array $data) {
                    $doctor = Doctor::query()->visibleTo(auth()->user())->findOrFail($data['doctor_id']);
                    $this->authorize('operateQueue', $doctor);
                    $this->run(function () use ($doctor, $data) {
                        $t = app(AddWalkIn::class)->handle($doctor->load('clinic'), $data);
                        Notification::make()->success()->title(__('admin.actions.walk_in_added', ['number' => $t->number]))->send();
                    });
                }),
            Action::make('display')->label(__('admin.actions.open_display'))->icon(Heroicon::OutlinedTv)->color('gray')
                ->visible(fn () => auth()->user()->isStaff())
                ->url(fn () => auth()->user()->clinic?->displayUrl(), true),
        ];
    }
}
