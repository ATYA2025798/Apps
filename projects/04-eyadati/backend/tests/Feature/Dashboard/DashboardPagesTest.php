<?php

use App\Actions\Queue\AddWalkIn;
use App\Enums\AppointmentStatus;
use App\Enums\TicketStatus;
use App\Filament\Pages\Dashboard;
use App\Filament\Pages\QueueBoard;
use App\Filament\Resources;
use App\Filament\Widgets;
use App\Models\Appointment;
use App\Models\Clinic;
use App\Models\Doctor;
use App\Models\QueueTicket;
use App\Models\User;
use App\Support\Reminder;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

beforeEach(function () {
    $this->s = clinicSetup();
    $this->a = book($this->s['doctor'], '09:00', over: ['name' => 'ريم الاختبار']);
});

it('renders every dashboard page for the clinic admin', function (string $page) {
    $this->actingAs($this->s['admin']);
    Livewire::test($page)->assertOk();
})->with([
    Dashboard::class,
    QueueBoard::class,
    Resources\Appointments\Pages\ManageAppointments::class,
    Resources\Patients\Pages\ManagePatients::class,
    Resources\Doctors\Pages\ListDoctors::class,
    Resources\Doctors\Pages\CreateDoctor::class,
    Resources\Users\Pages\ManageUsers::class,
    Resources\Clinics\Pages\ManageClinics::class,
    Widgets\WaitingHall::class,
    Widgets\TodayStats::class,
    Widgets\PeakHoursChart::class,
    Widgets\DailyVisitsChart::class,
]);

it('renders the doctor edit page with schedules and exceptions', function () {
    $this->actingAs($this->s['admin']);
    Livewire::test(Resources\Doctors\Pages\EditDoctor::class, ['record' => $this->s['doctor']->id])->assertOk();
    foreach ([Resources\Doctors\RelationManagers\SchedulesRelationManager::class, Resources\Doctors\RelationManagers\ExceptionsRelationManager::class] as $rm) {
        Livewire::test($rm, ['ownerRecord' => $this->s['doctor'], 'pageClass' => Resources\Doctors\Pages\EditDoctor::class])->assertOk();
    }
});

it('lets reception into the daily pages but not the admin pages', function () {
    $this->actingAs($this->s['reception']);
    $this->get('/admin')->assertOk();
    $this->get(QueueBoard::getUrl())->assertOk();
    $this->get(Resources\Appointments\AppointmentResource::getUrl('index'))->assertOk();
    $this->get(Resources\Users\UserResource::getUrl('index'))->assertForbidden();
    $this->get(Resources\Clinics\ClinicResource::getUrl('index'))->assertForbidden();
    $this->get(Resources\Doctors\DoctorResource::getUrl('create'))->assertForbidden();
});

it('lets a doctor see only the queue board with his own column', function () {
    $other = Doctor::factory()->create(['clinic_id' => $this->s['clinic']->id, 'name' => 'د. طبيب آخر']);
    $this->actingAs($this->s['doctorUser']);
    $this->get(QueueBoard::getUrl())->assertOk()->assertSee('د. اختبار')->assertDontSee('د. طبيب آخر');
    $this->get(Resources\Patients\PatientResource::getUrl('index'))->assertForbidden();
});

it('keeps patients out of the dashboard', function () {
    $this->actingAs($this->s['patient']);
    $this->get('/admin')->assertForbidden();
});

it('scopes appointments to the user\'s clinic', function () {
    $foreignClinic = Clinic::factory()->create();
    $foreignDoctor = Doctor::factory()->create(['clinic_id' => $foreignClinic->id]);
    $foreignDoctor->schedules()->create(['weekday' => 'sat', 'starts_at' => '09:00', 'ends_at' => '12:00', 'slot_minutes' => 15, 'walk_in_capacity' => 5]);
    $foreign = book($foreignDoctor, '09:00', over: ['phone' => '0591010101']);
    $this->actingAs($this->s['reception']);
    Livewire::test(Resources\Appointments\Pages\ManageAppointments::class)
        ->assertCanSeeTableRecords([$this->a])->assertCanNotSeeTableRecords([$foreign]);
});

it('books by phone from the dashboard and checks in from the table', function () {
    $this->actingAs($this->s['reception']);
    Livewire::test(Resources\Appointments\Pages\ManageAppointments::class)
        ->callAction('create', ['doctor_id' => $this->s['doctor']->id, 'date' => '2026-12-19', 'time' => '10:30', 'source' => 'phone', 'phone' => '0591231231', 'name' => 'حجز هاتفي'])
        ->assertHasNoActionErrors();
    $a = Appointment::query()->where('time', '10:30')->sole();
    expect($a->source->value)->toBe('phone')->and($a->created_by)->toBe($this->s['reception']->id);

    Livewire::test(Resources\Appointments\Pages\ManageAppointments::class)
        ->callAction(TestAction::make('checkIn')->table($this->a));
    expect($this->a->refresh()->status)->toBe(AppointmentStatus::CheckedIn)->and($this->a->ticket->number)->toBe(1);

    Livewire::test(Resources\Appointments\Pages\ManageAppointments::class)
        ->callAction(TestAction::make('cancel')->table($a), ['reason' => 'اعتذر']);
    expect($a->refresh()->status)->toBe(AppointmentStatus::Cancelled)->and($a->cancel_reason)->toBe('اعتذر');
});

it('sends a WhatsApp reminder link and records it', function () {
    $this->actingAs($this->s['reception']);
    Livewire::test(Resources\Appointments\Pages\ManageAppointments::class)
        ->callAction(TestAction::make('remind')->table($this->a));
    expect($this->a->refresh()->reminded_at)->not->toBeNull()
        ->and(Reminder::url($this->a))->toStartWith('https://wa.me/970')->toContain(rawurlencode('/b/'.$this->a->code));
});

it('runs the queue from the board: walk-in, check-in, next, start, skip, restore, promote', function () {
    $this->actingAs($this->s['reception']);
    $board = Livewire::test(QueueBoard::class)
        ->callAction('checkIn', ['appointment_id' => $this->a->id])
        ->callAction('walkIn', ['doctor_id' => $this->s['doctor']->id, 'phone' => '0593213213', 'name' => 'مباشر']);
    expect(QueueTicket::count())->toBe(2);

    at('09:00');
    $board->call('callNext', $this->s['doctor']->id);
    $called = QueueTicket::query()->where('status', TicketStatus::Called)->sole();
    $board->call('ticket', 'start', $called->id);
    expect($called->refresh()->status)->toBe(TicketStatus::Serving);

    $waiting = QueueTicket::query()->where('status', TicketStatus::Waiting)->sole();
    $board->call('ticket', 'skip', $waiting->id)->call('ticket', 'restore', $waiting->id)->call('ticket', 'promote', $waiting->id);
    expect($waiting->refresh()->status)->toBe(TicketStatus::Waiting)->and($waiting->promoted_at)->not->toBeNull();
    $board->assertSee((string) $waiting->number);
});

it('refuses board actions on another clinic\'s tickets', function () {
    $foreignClinic = Clinic::factory()->create();
    $fd = Doctor::factory()->create(['clinic_id' => $foreignClinic->id]);
    $fd->schedules()->create(['weekday' => 'sat', 'starts_at' => '09:00', 'ends_at' => '12:00', 'slot_minutes' => 15, 'walk_in_capacity' => 5]);
    $t = app(AddWalkIn::class)->handle($fd->load('clinic'));
    $this->actingAs($this->s['reception']);
    Livewire::test(QueueBoard::class)->call('ticket', 'skip', $t->id)->assertNotFound();
    Livewire::test(QueueBoard::class)->call('callNext', $fd->id)->assertNotFound();
    expect($t->refresh()->status)->toBe(TicketStatus::Waiting);
});

it('lets the admin create a doctor, a schedule block and a delay', function () {
    $this->actingAs($this->s['admin']);
    Livewire::test(Resources\Doctors\Pages\CreateDoctor::class)
        ->fillForm(['name' => 'د. جديد', 'specialty' => 'أطفال', 'fee' => 45, 'currency' => 'ILS', 'room' => '4', 'is_active' => true])
        ->call('create')->assertHasNoFormErrors();
    $d = Doctor::query()->where('name', 'د. جديد')->sole();
    expect($d->fee)->toBe(4500)->and($d->clinic_id)->toBe($this->s['clinic']->id);

    Livewire::test(Resources\Doctors\RelationManagers\SchedulesRelationManager::class, ['ownerRecord' => $d, 'pageClass' => Resources\Doctors\Pages\EditDoctor::class])
        ->callAction(TestAction::make('create')->table(), ['weekday' => 'sun', 'starts_at' => '10:00', 'ends_at' => '12:00', 'slot_minutes' => 20, 'walk_in_capacity' => 4])
        ->assertHasNoActionErrors();
    expect($d->schedules()->count())->toBe(1);

    Livewire::test(Resources\Doctors\RelationManagers\ExceptionsRelationManager::class, ['ownerRecord' => $d, 'pageClass' => Resources\Doctors\Pages\EditDoctor::class])
        ->callAction(TestAction::make('create')->table(), ['date' => '2026-12-20', 'type' => 'delay', 'delay_minutes' => 30, 'note' => 'تأخير'])
        ->assertHasNoActionErrors();
    expect($d->exceptions()->sole()->delay_minutes)->toBe(30);
});

it('lets the admin manage staff accounts within the clinic', function () {
    $this->actingAs($this->s['admin']);
    Livewire::test(Resources\Users\Pages\ManageUsers::class)
        ->callAction('create', ['name' => 'موظف جديد', 'phone' => '0590909090', 'role' => 'receptionist', 'password' => 'password123', 'is_active' => true])
        ->assertHasNoActionErrors();
    $u = User::query()->where('phone', '0590909090')->sole();
    expect($u->clinic_id)->toBe($this->s['clinic']->id)->and($u->isReceptionist())->toBeTrue();
});

it('updates the clinic queue rules', function () {
    $this->actingAs($this->s['admin']);
    Livewire::test(Resources\Clinics\Pages\ManageClinics::class)
        ->callAction(TestAction::make('edit')->table($this->s['clinic']), ['name' => 'عيادة معدلة', 'walk_in_every' => 3, 'avg_visit_minutes' => 15, 'late_grace_minutes' => 10, 'no_show_minutes' => 8, 'booking_days_ahead' => 7])
        ->assertHasNoActionErrors();
    expect($this->s['clinic']->refresh()->walk_in_every)->toBe(3);
});

// E2E 2026-12-17: reception could not reach the days off / delays (only on the admin-only edit page).
it('lets reception add a day off or a delay from the doctor view page, without editing the doctor', function () {
    $this->actingAs($this->s['reception']);
    $doctor = $this->s['doctor'];
    $this->get(Resources\Doctors\DoctorResource::getUrl('edit', ['record' => $doctor]))->assertForbidden();
    $this->get(Resources\Doctors\DoctorResource::getUrl('view', ['record' => $doctor]))->assertOk()
        ->assertSee(__('admin.resources.exception.many'));

    Livewire::test(Resources\Doctors\RelationManagers\ExceptionsRelationManager::class, ['ownerRecord' => $doctor, 'pageClass' => Resources\Doctors\Pages\ViewDoctor::class])
        ->assertOk()
        ->callAction(TestAction::make('create')->table(), ['date' => '2026-12-22', 'type' => 'delay', 'delay_minutes' => 30, 'note' => 'تأخير'])
        ->assertHasNoFormErrors();
    expect($doctor->exceptions()->where('type', 'delay')->value('delay_minutes'))->toBe(30);

    // The weekly schedule stays read-only for reception.
    Livewire::test(Resources\Doctors\RelationManagers\SchedulesRelationManager::class, ['ownerRecord' => $doctor, 'pageClass' => Resources\Doctors\Pages\ViewDoctor::class])
        ->assertOk()->assertActionHidden(TestAction::make('create')->table());
});

it('labels the schedule and exception relation managers in Arabic (no raw model names)', function () {
    $this->actingAs($this->s['admin']);
    Livewire::test(Resources\Doctors\RelationManagers\ExceptionsRelationManager::class, ['ownerRecord' => $this->s['doctor'], 'pageClass' => Resources\Doctors\Pages\EditDoctor::class])
        ->assertSee(__('admin.resources.exception.one'))->assertDontSee('schedule exception');
    Livewire::test(Resources\Doctors\RelationManagers\SchedulesRelationManager::class, ['ownerRecord' => $this->s['doctor'], 'pageClass' => Resources\Doctors\Pages\EditDoctor::class])
        ->assertSee(__('admin.resources.schedule.one'))->assertDontSee('إضافة schedule');
});
