<?php

use App\Actions\Enrollments\EnrollStudent;
use App\Actions\Groups\GenerateSessions;
use App\Enums\PaymentPlan;
use App\Enums\Role;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Group;
use App\Models\GroupSession;
use App\Models\Room;
use App\Models\Student;
use App\Models\Trainer;
use App\Models\User;
use App\Support\Clock;
use Carbon\CarbonImmutable;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(function () {
        $this->seed(RolesSeeder::class);
        // Saturday 2026-12-19, 15:55 Gaza time — five minutes before the test group's session.
        Date::setTestNow(CarbonImmutable::parse('2026-12-19 15:55', 'Asia/Gaza'));
    })
    ->afterEach(fn () => Date::setTestNow())
    ->in('Feature');

pest()->extend(TestCase::class)->in('Unit');

function userWithRole(Role $role, array $attrs = []): User
{
    return User::factory()->create($attrs)->assignRole($role->value);
}

/**
 * An academy with: admin, registrar, a trainer (login + profile), a course (min attendance 75%, min grade 60%),
 * a room and a running group meeting Sat/Mon/Wed 16:00–18:00 from 2026-12-05 to 2027-01-27 (sessions generated),
 * plus one student with an app login enrolled (full payment, 600 ₪).
 *
 * @return array{admin: User, registrar: User, trainerUser: User, trainer: Trainer, course: Course, room: Room, group: Group, studentUser: User, student: Student, enrollment: Enrollment, today: GroupSession}
 */
function academy(array $courseAttrs = [], array $groupAttrs = []): array
{
    $admin = userWithRole(Role::Admin);
    $registrar = userWithRole(Role::Registrar);
    $trainerUser = userWithRole(Role::Trainer, ['name' => 'م. مدرب الاختبار']);
    $trainer = Trainer::factory()->create(['user_id' => $trainerUser->id, 'name' => $trainerUser->name, 'phone' => $trainerUser->phone]);
    $course = Course::factory()->create($courseAttrs + ['title' => 'دورة الاختبار', 'price_minor' => 60000]);
    $room = Room::create(['name' => 'قاعة 1', 'capacity' => 20]);
    $group = Group::factory()->create($groupAttrs + [
        'code' => 'G-TEST-01', 'course_id' => $course->id, 'trainer_id' => $trainer->id, 'room_id' => $room->id,
        'start_date' => '2026-12-05', 'end_date' => '2027-01-27', 'days' => [6, 1, 3],
        'start_time' => '16:00', 'end_time' => '18:00', 'capacity' => 20, 'status' => 'running',
    ]);
    app(GenerateSessions::class)->handle($group);
    [$student, $studentUser] = studentWithLogin('طالبة الاختبار');
    $enrollment = app(EnrollStudent::class)->handle($student, $group, PaymentPlan::Full);
    $today = $group->sessions()->whereDate('date', Clock::today())->firstOrFail();

    return compact('admin', 'registrar', 'trainerUser', 'trainer', 'course', 'room', 'group', 'studentUser', 'student', 'enrollment', 'today');
}

/** @return array{0: Student, 1: User} */
function studentWithLogin(string $name = 'طالب'): array
{
    $user = userWithRole(Role::Student, ['name' => $name, 'email' => null]);
    $student = Student::factory()->create(['name' => $name, 'phone' => $user->phone, 'user_id' => $user->id]);

    return [$student, $user];
}

/** Move the clock to a local Gaza date/time. */
function at(string $datetime): void
{
    Date::setTestNow(CarbonImmutable::parse($datetime, 'Asia/Gaza'));
}

/** Sanctum caches the resolved user per test; call this before switching to another token. */
function switchUser(): void
{
    app('auth')->forgetGuards();
}
