<?php

use App\Actions\Attendance\MarkAttendance;
use App\Actions\Enrollments\DropEnrollment;
use App\Actions\Enrollments\EnrollStudent;
use App\Actions\Enrollments\ReinstateEnrollment;
use App\Actions\Enrollments\TransferEnrollment;
use App\Actions\Groups\GenerateSessions;
use App\Actions\Payments\RecordPayment;
use App\Actions\Payments\VoidPayment;
use App\Actions\Registration\ConvertRegistrationRequest;
use App\Actions\Sessions\CloseSession;
use App\Actions\Sessions\OpenSession;
use App\Actions\Students\ActivateAppAccount;
use App\Enums\AttendanceStatus;
use App\Enums\EnrollmentStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentPlan;
use App\Exceptions\BusinessRuleException;
use App\Filament\Pages\AttendanceLive;
use App\Filament\Pages\Gradebook;
use App\Filament\Resources\Groups\Pages\EditGroup;
use App\Filament\Resources\Groups\Pages\ViewGroup;
use App\Filament\Resources\Groups\RelationManagers\SessionsRelationManager;
use App\Filament\Resources\Installments\Pages\ManageInstallments;
use App\Filament\Resources\RegistrationRequests\Pages\ManageRegistrationRequests;
use App\Filament\Resources\Students\Pages\ManageStudents;
use App\Filament\Resources\Trainers\Pages\ManageTrainers;
use App\Models\Assessment;
use App\Models\Enrollment;
use App\Models\Grade;
use App\Models\Group;
use App\Models\RegistrationRequest;
use App\Models\Student;
use Filament\Actions\Testing\TestAction;
use Filament\Notifications\Livewire\Notifications;
use Filament\Notifications\NotificationMailbox;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;

/** Mistakes and awkward moments of a real day at the centre: the registrar, the trainer, the student and the parent. */
beforeEach(fn () => $this->a = academy());

/** The notifications as the browser gets them (Filament cleans the body, so a link there can lose its address). */
function onScreen(): string
{
    $c = new Notifications;
    app(NotificationMailbox::class)->flush();
    $c->mount();
    $c->pullNotifications();

    return $c->notifications->map(fn ($n) => $n->toHtml())->implode("\n");
}

function secondGroup(array $attrs = []): Group
{
    $first = Group::where('code', 'G-TEST-01')->first();
    $g = Group::factory()->create($attrs + ['code' => 'G-TEST-02', 'course_id' => $first->course_id, 'trainer_id' => $first->trainer_id, 'room_id' => $first->room_id,
        'start_date' => '2026-12-05', 'end_date' => '2027-01-27', 'days' => [6], 'start_time' => '17:00', 'end_time' => '19:00', 'capacity' => 20, 'status' => 'running']);
    app(GenerateSessions::class)->handle($g);

    return $g;
}

it('keeps a request for each child when a parent registers both with one phone', function () {
    $url = '/courses/'.$this->a['course']->slug.'/register';
    $this->post($url, ['name' => 'ليان عمر', 'phone' => '059 700-0111'])->assertSessionHasNoErrors();
    $this->post($url, ['name' => 'آدم عمر', 'phone' => '٠٥٩٧٠٠٠١١١'])->assertSessionHasNoErrors();
    expect(RegistrationRequest::where('phone', '0597000111')->pluck('name')->all())->toBe(['ليان عمر', 'آدم عمر']);
});

it('never enrolls a child under the name of a brother or sister with the same phone', function () {
    $sister = Student::factory()->create(['name' => 'ليان عمر', 'phone' => '0597000222']);
    $request = RegistrationRequest::create(['course_id' => $this->a['course']->id, 'name' => 'آدم عمر', 'phone' => '0597000222', 'status' => 'new']);
    $convert = app(ConvertRegistrationRequest::class);
    expect(fn () => $convert->handle($request, $this->a['group'], PaymentPlan::Full))->toThrow(BusinessRuleException::class, 'ليان عمر');

    $this->actingAs($this->a['registrar']);
    Livewire::test(ManageRegistrationRequests::class)->callAction(TestAction::make('convert')->table($request), [
        'phone' => '0597000223', 'group_id' => $this->a['group']->id, 'payment_plan' => 'full', 'discount_minor' => 0,
    ])->assertHasNoFormErrors();
    expect($request->refresh()->student->name)->toBe('آدم عمر')->and($sister->enrollments()->count())->toBe(0);

    $again = RegistrationRequest::create(['course_id' => $this->a['course']->id, 'name' => 'ليان عمر محمد', 'phone' => '0597000222', 'status' => 'new']);
    expect($convert->handle($again, $this->a['group'], PaymentPlan::Full, samePerson: true)->student_id)->toBe($sister->id);
});

it('lets only the admin take back a payment put on the wrong student, and never reuses its receipt number', function () {
    $i = $this->a['enrollment']->installments[0];
    $paid = app(RecordPayment::class)->handle($i, PaymentMethod::Cash, $this->a['registrar']);
    expect($this->a['registrar']->can('void', $paid))->toBeFalse();

    $this->actingAs($this->a['admin']);
    Livewire::test(ManageInstallments::class)->removeTableFilters()->callAction(TestAction::make('void')->table($paid), ['reason' => 'طالبة أخرى'])->assertHasNoFormErrors();
    expect($i->refresh()->isPaid())->toBeFalse()->and($this->a['enrollment']->refresh()->isFullyPaid())->toBeFalse();
    $this->assertDatabaseHas('activity_log', ['event' => 'voided', 'subject_id' => $i->id, 'causer_id' => $this->a['admin']->id]);

    $other = app(EnrollStudent::class)->handle(Student::factory()->create(), $this->a['group'], PaymentPlan::Full);
    expect(app(RecordPayment::class)->handle($other->installments[0], PaymentMethod::Cash, $this->a['registrar'])->receipt_no)->not->toBe($paid->receipt_no);
    expect(fn () => app(VoidPayment::class)->handle($i, $this->a['admin'], 'x'))->toThrow(BusinessRuleException::class, __('academia.payment.not_paid'));
});

it('takes back a student who withdrew by mistake, unless the seat is gone', function () {
    $e = $this->a['enrollment'];
    app(DropEnrollment::class)->handle($e);
    expect(fn () => app(EnrollStudent::class)->handle($this->a['student'], $this->a['group'], PaymentPlan::Full))->toThrow(BusinessRuleException::class, __('academia.enroll.dropped_before'));
    $this->a['group']->update(['capacity' => 0]);
    expect(fn () => app(ReinstateEnrollment::class)->handle($e))->toThrow(BusinessRuleException::class, __('academia.enroll.full'));
    $this->a['group']->update(['capacity' => 1]);
    expect(app(ReinstateEnrollment::class)->handle($e)->status)->toBe(EnrollmentStatus::Active)->and($e->dropped_at)->toBeNull();
});

it('moves a student to another group of the course with what was paid', function () {
    $s = Student::factory()->create();
    $e = app(EnrollStudent::class)->handle($s, $this->a['group'], PaymentPlan::Installments, 0, 3);
    app(RecordPayment::class)->handle($e->installments[0], PaymentMethod::Cash, $this->a['registrar']);
    $evening = secondGroup();
    app(TransferEnrollment::class)->handle($e, $evening);
    expect($e->refresh()->group_id)->toBe($evening->id)->and($e->paidMinor())->toBe(20000)->and($e->balanceMinor())->toBe(40000)
        ->and(Enrollment::where('student_id', $s->id)->count())->toBe(1);
    $evening->update(['capacity' => 1]);
    expect(fn () => app(TransferEnrollment::class)->handle($this->a['enrollment'], $evening))->toThrow(BusinessRuleException::class, __('academia.enroll.full'));
});

it('stops asking a student who withdrew for the unpaid installments', function () {
    $e = app(EnrollStudent::class)->handle($this->a['student'], secondGroup(), PaymentPlan::Installments, 0, 3);
    app(RecordPayment::class)->handle($e->installments[0], PaymentMethod::Cash, $this->a['registrar']);
    app(DropEnrollment::class)->handle($e);
    Sanctum::actingAs($this->a['studentUser']);
    $rows = collect($this->getJson('/api/v1/me/installments')->assertOk()->json('data'));
    expect($rows)->toHaveCount(2)->and($rows->whereNull('paid_at')->pluck('id')->all())->toBe([$this->a['enrollment']->installments[0]->id]);
});

it('lets the trainer fix a session forgotten yesterday, and lists it until it is closed', function () {
    $s = $this->a['today'];
    at('2026-12-20 09:00');
    $this->actingAs($this->a['trainerUser']);
    Livewire::test(AttendanceLive::class)->assertSee(__('admin.live.left_over'))->call('open', $s->id);
    app(MarkAttendance::class)->handle($s->refresh(), $this->a['student']->id, AttendanceStatus::Present, $this->a['trainerUser']);
    expect((new AttendanceLive)->leftOver()->pluck('id')->all())->toContain($s->id);
    expect(app(CloseSession::class)->handle($s->refresh(), $this->a['trainerUser']))->toBe(0);
    expect((new AttendanceLive)->leftOver()->pluck('id')->all())->not->toContain($s->id);
    $tomorrow = $this->a['group']->sessions()->whereDate('date', '>', '2026-12-20')->first();
    expect(fn () => app(OpenSession::class)->handle($tomorrow, $this->a['trainerUser']))->toThrow(BusinessRuleException::class, __('academia.session.not_today'));
});

it('shows a cancelled session to the student and gives the office the names to message', function () {
    $this->actingAs($this->a['admin']);
    Livewire::test(SessionsRelationManager::class, ['ownerRecord' => $this->a['group'], 'pageClass' => ViewGroup::class])
        ->callAction(TestAction::make('edit')->table($this->a['today']), ['status' => 'cancelled'])->assertHasNoFormErrors();
    expect(onScreen())->toContain($this->a['student']->phone)->toContain('https://wa.me/');

    switchUser();
    Sanctum::actingAs($this->a['studentUser']);
    $row = collect($this->getJson('/api/v1/me/schedule')->assertOk()->json('data'))->firstWhere('id', $this->a['today']->id);
    expect($row['status'])->toBe('cancelled');
});

it('moves the coming sessions as soon as the schedule is saved and leaves the past alone', function () {
    $g = $this->a['group'];
    $g->sessions()->whereDate('date', '<', '2026-12-14')->update(['status' => 'closed']);
    $past = $g->sessions()->whereDate('date', '<', '2026-12-19')->pluck('date')->all();
    $this->actingAs($this->a['admin']);
    Livewire::test(EditGroup::class, ['record' => $g->id])->fillForm(['days' => [7], 'start_time' => '10:00', 'end_time' => '12:00'])->call('save')->assertHasNoFormErrors();
    $next = $g->sessions()->whereDate('date', '>=', '2026-12-19')->get();
    expect($g->sessions()->whereDate('date', '<', '2026-12-19')->pluck('date')->all())->toEqual($past)
        ->and($next->map(fn ($s) => $s->date->isoWeekday())->unique()->values()->all())->toBe([7])
        ->and(substr((string) $next->first()->start_time, 0, 5))->toBe('10:00');
});

it('warns when a hall or a trainer is needed twice at the same hour', function () {
    expect(secondGroup()->clashes()->pluck('code')->all())->toBe(['G-TEST-01'])
        ->and(secondGroup(['code' => 'G-3', 'start_time' => '18:00', 'end_time' => '19:00', 'days' => [1]])->clashes())->toBeEmpty();
    $this->actingAs($this->a['admin']);
    Livewire::test(EditGroup::class, ['record' => $this->a['group']->id])->fillForm(['capacity' => 15])->call('save')->assertHasNoFormErrors();
    expect(onScreen())->toContain('G-TEST-02');
});

it('owes nothing on a full scholarship', function () {
    $e = app(EnrollStudent::class)->handle(Student::factory()->create(), $this->a['group'], PaymentPlan::Full, 60000);
    expect($e->installments()->count())->toBe(0)->and($e->isFullyPaid())->toBeTrue();
});

it('moves the app sign-in with the phone, and shares an email between brothers', function () {
    $this->actingAs($this->a['registrar']);
    Livewire::test(ManageStudents::class)->callAction(TestAction::make('edit')->table($this->a['student']), ['phone' => '0597999888'])->assertHasNoFormErrors();
    expect($this->a['studentUser']->refresh()->phone)->toBe('0597999888');

    [$x, $y] = [Student::factory()->create(['email' => 'fam@example.test']), Student::factory()->create(['email' => 'fam@example.test'])];
    app(ActivateAppAccount::class)->handle($x);
    expect(app(ActivateAppAccount::class)->handle($y)['user']->email)->toBeNull();
});

it('keeps the grades a colleague saved meanwhile', function () {
    [$other] = studentWithLogin('طالب ثان');
    app(EnrollStudent::class)->handle($other, $this->a['group'], PaymentPlan::Full);
    $x = Assessment::create(['group_id' => $this->a['group']->id, 'title' => 'نهائي', 'weight' => 100, 'max_score' => 100]);
    $this->actingAs($this->a['trainerUser']);
    $page = Livewire::test(Gradebook::class, ['group' => $this->a['group']->id]);
    Grade::create(['assessment_id' => $x->id, 'student_id' => $other->id, 'score' => 90, 'graded_by' => $this->a['admin']->id]);
    $page->set('scores.'.$x->id.':'.$this->a['student']->id, '70')->call('save');
    expect((float) Grade::where('student_id', $other->id)->value('score'))->toBe(90.0)
        ->and((float) Grade::where('student_id', $this->a['student']->id)->value('score'))->toBe(70.0);
});

it('asks for a password when the new trainer should have a login', function () {
    $this->actingAs($this->a['admin']);
    Livewire::test(ManageTrainers::class)->callAction('create', ['name' => 'مدرب جديد', 'phone' => '0597555444', 'is_active' => true, 'create_login' => true])->assertHasFormErrors(['password']);
});
