<?php

use App\Actions\Groups\GenerateSessions;
use App\Filament\Pages\AttendanceLive;
use App\Filament\Pages\Auth\Login;
use App\Filament\Pages\Dashboard;
use App\Filament\Pages\Gradebook;
use App\Filament\Pages\SessionAttendance;
use App\Filament\Pages\WeeklyCalendar;
use App\Filament\Resources;
use App\Filament\Widgets;
use App\Models\Assessment;
use App\Models\Attendance;
use App\Models\Certificate;
use App\Models\Grade;
use App\Models\Group;
use App\Models\Student;
use App\Models\Trainer;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

beforeEach(fn () => $this->a = academy());

it('renders every dashboard page and widget for the admin', function (string $page) {
    $this->actingAs($this->a['admin']);
    Livewire::test($page)->assertOk();
})->with([
    Dashboard::class,
    AttendanceLive::class,
    WeeklyCalendar::class,
    Gradebook::class,
    Resources\Courses\Pages\ManageCourses::class,
    Resources\Trainers\Pages\ManageTrainers::class,
    Resources\Rooms\Pages\ManageRooms::class,
    Resources\Users\Pages\ManageUsers::class,
    Resources\Groups\Pages\ListGroups::class,
    Resources\Groups\Pages\CreateGroup::class,
    Resources\Students\Pages\ManageStudents::class,
    Resources\Enrollments\Pages\ManageEnrollments::class,
    Resources\Installments\Pages\ManageInstallments::class,
    Resources\Certificates\Pages\ManageCertificates::class,
    Resources\RegistrationRequests\Pages\ManageRegistrationRequests::class,
    Widgets\TodayHalls::class,
    Widgets\AcademyStats::class,
    Widgets\AttendanceByGroupChart::class,
    Widgets\StartingSoonGroups::class,
    Widgets\DueInstallments::class,
]);

it('renders the group view/edit pages with sessions, roster and assessments', function () {
    $this->actingAs($this->a['admin']);
    $g = $this->a['group'];
    Livewire::test(Resources\Groups\Pages\EditGroup::class, ['record' => $g->id])->assertOk();
    Livewire::test(Resources\Groups\Pages\ViewGroup::class, ['record' => $g->id])->assertOk();
    foreach ([Resources\Groups\RelationManagers\SessionsRelationManager::class, Resources\Groups\RelationManagers\EnrollmentsRelationManager::class, Resources\Groups\RelationManagers\AssessmentsRelationManager::class] as $rm) {
        Livewire::test($rm, ['ownerRecord' => $g, 'pageClass' => Resources\Groups\Pages\ViewGroup::class])->assertOk();
    }
});

it('E2E: labels the "add assessment" button in Arabic (no English class name)', function () {
    $this->actingAs($this->a['admin']);
    Livewire::test(Resources\Groups\RelationManagers\AssessmentsRelationManager::class, ['ownerRecord' => $this->a['group'], 'pageClass' => Resources\Groups\Pages\ViewGroup::class])
        ->assertSee('إضافة تقييم')->assertDontSee('assessment');
});

it('creates a group from the form and generates its sessions', function () {
    $this->actingAs($this->a['admin']);
    Livewire::test(Resources\Groups\Pages\CreateGroup::class)
        ->fillForm([
            'code' => 'G-NEW', 'course_id' => $this->a['course']->id, 'trainer_id' => $this->a['trainer']->id, 'room_id' => $this->a['room']->id,
            'capacity' => 15, 'status' => 'open', 'start_date' => '2027-01-02', 'end_date' => '2027-01-31',
            'start_time' => '10:00', 'end_time' => '12:00', 'days' => [6, 2],
        ])->call('create')->assertHasNoFormErrors();
    $g = Group::where('code', 'G-NEW')->firstOrFail();
    expect($g->days)->toBe([6, 2])->and($g->sessions()->count())->toBe(9); // 5 Saturdays + 4 Tuesdays in Jan 2027
});

it('enrolls a student from the dashboard through the business rules', function () {
    $this->actingAs($this->a['registrar']);
    $s = Student::factory()->create();
    Livewire::test(Resources\Enrollments\Pages\ManageEnrollments::class)
        ->callAction('create', ['student_id' => $s->id, 'group_id' => $this->a['group']->id, 'payment_plan' => 'installments', 'installments' => 2, 'discount_minor' => 100])
        ->assertHasNoFormErrors();
    $e = $s->enrollments()->firstOrFail();
    expect($e->price_minor)->toBe(50000)->and($e->installments()->count())->toBe(2);
});

it('records a payment and sends a WhatsApp reminder from the installments list', function () {
    $this->actingAs($this->a['registrar']);
    $i = $this->a['enrollment']->installments[0];
    Livewire::test(Resources\Installments\Pages\ManageInstallments::class)
        ->assertCanSeeTableRecords([$i])
        ->callAction(TestAction::make('remind')->table($i))
        ->callAction(TestAction::make('pay')->table($i), ['method' => 'wallet']);
    $i->refresh();
    expect($i->paid_at)->not->toBeNull()->and($i->payment_method->value)->toBe('wallet')->and($i->reminded_at)->not->toBeNull();
});

it('activates a student app account and shows the temporary password', function () {
    $this->actingAs($this->a['registrar']);
    $s = Student::factory()->create();
    Livewire::test(Resources\Students\Pages\ManageStudents::class)->callAction(TestAction::make('activate')->table($s))->assertNotified();
    expect($s->refresh()->user)->not->toBeNull()->and($s->user->isStudent())->toBeTrue();
});

it('bulk-issues certificates and lets the admin revoke one', function () {
    $this->actingAs($this->a['admin']);
    $this->a['group']->sessions()->limit(2)->get()->each(fn ($s) => $s->update(['status' => 'closed']) && Attendance::create(['group_session_id' => $s->id, 'student_id' => $this->a['student']->id, 'status' => 'present', 'method' => 'manual']));
    $this->a['enrollment']->installments()->update(['paid_at' => now()]);
    $this->a['group']->update(['status' => 'finished']);
    Livewire::test(Resources\Groups\Pages\EditGroup::class, ['record' => $this->a['group']->id])->callAction('bulkIssue')->assertNotified();
    $c = Certificate::firstOrFail();
    Livewire::test(Resources\Certificates\Pages\ManageCertificates::class)
        ->callAction(TestAction::make('revoke')->table($c), ['reason' => 'خطأ'])->assertHasNoFormErrors();
    expect($c->refresh()->isRevoked())->toBeTrue();
});

it('saves grades in the gradebook for the group trainer', function () {
    $a = Assessment::create(['group_id' => $this->a['group']->id, 'title' => 'نهائي', 'weight' => 100, 'max_score' => 50]);
    $this->actingAs($this->a['trainerUser']);
    Livewire::test(Gradebook::class, ['group' => $this->a['group']->id])
        ->set('scores.'.$a->id.':'.$this->a['student']->id, '60')
        ->call('save')->assertNotified();
    expect(Grade::count())->toBe(0); // 60 out of 50 is a typing mistake: nothing is saved, the name is shown
    Livewire::test(Gradebook::class, ['group' => $this->a['group']->id])
        ->set('scores.'.$a->id.':'.$this->a['student']->id, '45.5')->call('save')->assertNotified();
    expect(Grade::first()->score)->toBe(45.5);
});

it('opens a session, marks attendance and closes it from Attendance Live', function () {
    $this->actingAs($this->a['trainerUser']);
    $sid = $this->a['today']->id;
    Livewire::test(AttendanceLive::class)->assertSee('دورة الاختبار')->call('open', $sid)->assertNotified();
    Livewire::test(SessionAttendance::class, ['session' => $sid])->call('mark', $this->a['student']->id, 'late')->assertOk();
    expect(Attendance::first()->status->value)->toBe('late');
    Livewire::test(AttendanceLive::class)->call('close', $sid)->assertNotified();
    expect($this->a['today']->refresh()->status->value)->toBe('closed');
});

it('limits the registrar and the trainer to their areas', function () {
    $this->actingAs($this->a['registrar']);
    $this->get('/admin')->assertOk();
    $this->get(Resources\Installments\InstallmentResource::getUrl('index'))->assertOk();
    $this->get(Resources\Users\UserResource::getUrl('index'))->assertForbidden();
    $this->get(Resources\Courses\CourseResource::getUrl('index'))->assertOk(); // read-only list
    $this->get(Resources\Groups\GroupResource::getUrl('create'))->assertForbidden();

    $this->actingAs($this->a['trainerUser']);
    $this->get(AttendanceLive::getUrl())->assertOk();
    $this->get(Resources\Groups\GroupResource::getUrl('view', ['record' => $this->a['group']]))->assertOk();
    $this->get(Resources\Groups\GroupResource::getUrl('edit', ['record' => $this->a['group']]))->assertForbidden();
    $this->get(Resources\Installments\InstallmentResource::getUrl('index'))->assertForbidden();
    $this->get(Resources\Students\StudentResource::getUrl('index'))->assertForbidden();

    $other = Group::factory()->create(['trainer_id' => Trainer::factory()->create()->id]);
    $this->get(Resources\Groups\GroupResource::getUrl('view', ['record' => $other]))->assertNotFound();
});

it('keeps students out of the dashboard', function () {
    $this->actingAs($this->a['studentUser'])->get('/admin')->assertForbidden();
});

it('shows the trainer only his groups in lists, calendar and live page', function () {
    $other = Group::factory()->create(['trainer_id' => Trainer::factory()->create()->id, 'code' => 'G-ALIEN', 'days' => [6]]);
    app(GenerateSessions::class)->handle($other);
    $this->actingAs($this->a['trainerUser']);
    Livewire::test(Resources\Groups\Pages\ListGroups::class)->assertCanSeeTableRecords([$this->a['group']])->assertCanNotSeeTableRecords([$other]);
    Livewire::test(WeeklyCalendar::class)->assertSee('دورة الاختبار')->assertDontSee($other->course->title);
});

it('uses phone login on the dashboard', function () {
    Livewire::test(Login::class)
        ->fillForm(['phone' => $this->a['registrar']->phone, 'password' => 'password'])->call('authenticate')->assertHasNoFormErrors();
    expect(auth()->id())->toBe($this->a['registrar']->id);
});
