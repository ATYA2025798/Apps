<?php

use App\Actions\Recitations\RecordRecitation;
use App\Enums\Role;
use App\Models\Center;
use App\Models\Circle;
use App\Models\Plan;
use App\Models\Recitation;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(function () {
        $this->seed(RolesSeeder::class);
        Artisan::call('halaqat:import-quran');
    })
    ->in('Feature', 'Unit');

function userWithRole(Role $role, array $attrs = []): User
{
    return User::factory()->create($attrs)->assignRole($role->value);
}

function admin(): User
{
    return userWithRole(Role::Admin);
}

/**
 * A center with one circle, its teacher, a parent and two students (one belongs to the parent).
 *
 * @return array{center: Center, circle: Circle, teacher: User, manager: User, supervisor: User, parent: User, student: Student, other: Student}
 */
function circleSetup(): array
{
    $center = Center::factory()->create();
    $teacher = userWithRole(Role::Teacher, ['center_id' => $center->id]);
    $manager = userWithRole(Role::CenterManager, ['center_id' => $center->id]);
    $supervisor = userWithRole(Role::Supervisor, ['center_id' => $center->id]);
    $parent = userWithRole(Role::Parent, ['email' => null]);
    $circle = Circle::factory()->create(['center_id' => $center->id, 'teacher_id' => $teacher->id]);
    $student = Student::factory()->create(['circle_id' => $circle->id, 'parent_id' => $parent->id]);
    $other = Student::factory()->create(['circle_id' => $circle->id]);
    Plan::query()->create(['student_id' => $student->id, 'daily_review_pages' => 5, 'direction' => 'from_nas']);

    return compact('center', 'circle', 'teacher', 'manager', 'supervisor', 'parent', 'student', 'other');
}

/** A second, unrelated center/circle/student (for authorization tests). */
function foreignStudent(): Student
{
    $center = Center::factory()->create();
    $teacher = userWithRole(Role::Teacher, ['center_id' => $center->id]);

    return Student::factory()->create(['circle_id' => Circle::factory()->create(['center_id' => $center->id, 'teacher_id' => $teacher->id])->id]);
}

function recitationPayload(Student $student, array $over = []): array
{
    return $over + [
        'client_uuid' => (string) Str::uuid(),
        'student_id' => $student->id,
        'type' => 'new',
        'from_surah' => 2, 'from_ayah' => 1, 'to_surah' => 2, 'to_ayah' => 141,
        'grade' => 4, 'mistakes' => 2,
        'recited_on' => today('Asia/Gaza')->toDateString(),
    ];
}

function recite(Student $student, array $over = []): Recitation
{
    return app(RecordRecitation::class)->handle(recitationPayload($student, $over))['recitation'];
}
