<?php

use App\Filament\Pages\Dashboard;
use App\Filament\Pages\Reports;
use App\Filament\Resources;
use App\Filament\Widgets;
use App\Models\Attendance;
use App\Models\PageProgress;
use App\Models\Recitation;
use App\Models\Student;
use App\Models\User;
use App\Notifications\StudentAbsent;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function () {
    $this->s = circleSetup();
    recite($this->s['student'], ['grade' => 4]);
});

it('renders every dashboard page for a center manager', function (string $page) {
    $this->actingAs($this->s['manager']);
    Livewire::test($page)->assertOk();
})->with([
    Dashboard::class,
    Resources\Centers\Pages\ManageCenters::class,
    Resources\Circles\Pages\ManageCircles::class,
    Resources\Users\Pages\ManageUsers::class,
    Resources\Students\Pages\ListStudents::class,
    Resources\Students\Pages\CreateStudent::class,
    Resources\Recitations\Pages\ManageRecitations::class,
    Resources\Attendance\Pages\ManageAttendance::class,
    Resources\Exams\Pages\ManageExams::class,
    Reports::class,
]);

it('renders the pages for an admin and a supervisor', function () {
    foreach ([admin(), $this->s['supervisor']] as $u) {
        $this->actingAs($u);
        Livewire::test(Resources\Students\Pages\ListStudents::class)->assertOk()->assertCanSeeTableRecords([$this->s['student']]);
        Livewire::test(Dashboard::class)->assertOk();
    }
});

it('shows the student page with the 604-cell mushaf map', function () {
    $this->actingAs($this->s['manager']);
    $html = Livewire::test(Resources\Students\Pages\ViewStudent::class, ['record' => $this->s['student']->id])->assertOk()->html();
    expect(substr_count($html, 'data-page='))->toBe(604)
        ->and(substr_count($html, 'data-status="memorized"'))->toBe(20);
    Livewire::test(Resources\Students\RelationManagers\RecitationsRelationManager::class, [
        'ownerRecord' => $this->s['student'], 'pageClass' => Resources\Students\Pages\ViewStudent::class,
    ])->assertOk()->assertSee('البقرة 1 – البقرة 141');
});

it('scopes the students table to the manager\'s center', function () {
    $foreign = foreignStudent();
    $this->actingAs($this->s['manager']);
    Livewire::test(Resources\Students\Pages\ListStudents::class)
        ->assertCanSeeTableRecords([$this->s['student'], $this->s['other']])->assertCanNotSeeTableRecords([$foreign]);
});

it('creates a student with a plan and seeds prior memorization', function () {
    $this->actingAs($this->s['manager']);
    Livewire::test(Resources\Students\Pages\CreateStudent::class)
        ->fillForm([
            'name' => 'طالب جديد للاختبار', 'gender' => 'male', 'circle_id' => $this->s['circle']->id, 'level' => 'beginner',
            'prior_pages' => 10, 'is_active' => true,
            'plan.daily_new_lines' => 10, 'plan.daily_review_pages' => 4, 'plan.direction' => 'from_nas',
        ])->call('create')->assertHasNoFormErrors();
    $st = Student::where('name', 'طالب جديد للاختبار')->sole();
    expect($st->plan->daily_review_pages)->toBe(4)
        ->and(PageProgress::where('student_id', $st->id)->pluck('page')->sort()->values()->all())->toBe(range(595, 604));
});

it('rebuilds the map when prior pages change on edit', function () {
    $this->actingAs($this->s['manager']);
    Livewire::test(Resources\Students\Pages\EditStudent::class, ['record' => $this->s['student']->id])
        ->fillForm(['prior_pages' => 5])->call('save')->assertHasNoFormErrors();
    expect(PageProgress::where('student_id', $this->s['student']->id)->count())->toBe(25);
});

it('records a recitation from the dashboard through the review engine', function () {
    $this->actingAs($this->s['manager']);
    Livewire::test(Resources\Recitations\Pages\ManageRecitations::class)
        ->callAction('create', [
            'student_id' => $this->s['other']->id, 'type' => 'new', 'recited_on' => today('Asia/Gaza')->toDateString(),
            'from_surah' => 78, 'from_ayah' => 1, 'to_surah' => 78, 'to_ayah' => 40, 'grade' => 5, 'mistakes' => 0,
        ])->assertHasNoActionErrors();
    $r = Recitation::where('student_id', $this->s['other']->id)->sole();
    expect([$r->from_page, $r->to_page])->toBe([582, 583])
        ->and(PageProgress::where('student_id', $this->s['other']->id)->count())->toBe(2);
});

it('shows a validation error for an impossible ayah range in the dashboard', function () {
    $this->actingAs($this->s['manager']);
    Livewire::test(Resources\Recitations\Pages\ManageRecitations::class)
        ->callAction('create', [
            'student_id' => $this->s['other']->id, 'type' => 'new', 'recited_on' => today('Asia/Gaza')->toDateString(),
            'from_surah' => 2, 'from_ayah' => 50, 'to_surah' => 2, 'to_ayah' => 10, 'grade' => 5,
        ])->assertHasActionErrors(['to_ayah']);
    expect(Recitation::where('student_id', $this->s['other']->id)->count())->toBe(0);
});

it('deleting a recitation rebuilds the student map', function () {
    $this->actingAs($this->s['manager']);
    $r = Recitation::where('student_id', $this->s['student']->id)->sole();
    Livewire::test(Resources\Recitations\Pages\ManageRecitations::class)->callTableAction('delete', $r);
    expect(PageProgress::where('student_id', $this->s['student']->id)->count())->toBe(0);
});

it('marks attendance from the dashboard and notifies the parent on absence', function () {
    Notification::fake();
    $this->actingAs($this->s['manager']);
    Livewire::test(Resources\Attendance\Pages\ManageAttendance::class)
        ->callAction('create', ['student_id' => $this->s['student']->id, 'date' => today('Asia/Gaza')->toDateString(), 'status' => 'absent'])
        ->assertHasNoActionErrors();
    expect(Attendance::sole()->status->value)->toBe('absent');
    Notification::assertSentTo($this->s['parent'], StudentAbsent::class);
});

it('creates users with one role, forced to the manager\'s center', function () {
    $this->actingAs($this->s['manager']);
    Livewire::test(Resources\Users\Pages\ManageUsers::class)
        ->callAction('create', ['name' => 'معلم جديد', 'phone' => '0597777777', 'role' => 'teacher', 'password' => 'password123', 'is_active' => true])
        ->assertHasNoActionErrors();
    $u = User::where('phone', '0597777777')->sole();
    expect($u->hasRole('teacher'))->toBeTrue()->and($u->center_id)->toBe($this->s['center']->id);
});

it('renders the dashboard widgets with real numbers', function () {
    $this->actingAs($this->s['manager']);
    $shelf = Livewire::test(Widgets\MemorizedShelf::class)->assertOk()->assertSee('data-scene', false)->assertViewHas('shelf', fn (array $s) => $s['students'] === 2 && $s['totals'] === ['known' => 20, 'review_due' => 0, 'weak' => 0]);
    $shelf->call('shift', 1)->assertSet('circleId', $this->s['circle']->id)->assertSee($this->s['circle']->name)->call('shift', 1)->assertSet('circleId', $this->s['circle']->id)
        ->call('shift', -1)->assertSet('circleId', 0);
    Livewire::test(Widgets\CircleComparison::class)->assertOk()->assertSee($this->s['circle']->name);
    Livewire::test(Widgets\TopStudents::class)->assertOk()->assertSee($this->s['student']->name);
    Livewire::test(Widgets\NewPagesChart::class)->assertOk();
});

it('shows the circle report and downloads it as an Arabic PDF', function () {
    $this->actingAs($this->s['manager']);
    Livewire::test(Reports::class)->assertOk()->assertSee($this->s['student']->name);
    $res = $this->get(route('report.circle.pdf', ['circle' => $this->s['circle']->id, 'from' => today()->subDays(29)->toDateString(), 'to' => today()->toDateString()]));
    $res->assertOk()->assertHeader('Content-Type', 'application/pdf');
    expect(substr($res->getContent(), 0, 4))->toBe('%PDF');
    $this->get(route('report.circle.pdf', ['circle' => foreignStudent()->circle_id, 'from' => '2026-12-01', 'to' => '2026-12-17']))->assertForbidden();
});
