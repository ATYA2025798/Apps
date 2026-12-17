<?php

use App\Models\Center;
use App\Models\Circle;
use App\Models\Exam;
use App\Models\Recitation;
use App\Models\Student;
use App\Models\User;

beforeEach(function () {
    $this->s = circleSetup();
    $this->foreign = foreignStudent();
});

it('lets each role see exactly the students in its scope', function () {
    $count = fn (User $u) => Student::query()->visibleTo($u)->count();
    expect($count(admin()))->toBe(3)
        ->and($count($this->s['manager']))->toBe(2)
        ->and($count($this->s['supervisor']))->toBe(2)
        ->and($count($this->s['teacher']))->toBe(2)
        ->and($count($this->s['parent']))->toBe(1);
});

it('applies the student policy per role', function () {
    $st = $this->s['student'];
    foreach (['manager', 'supervisor', 'teacher', 'parent'] as $role) {
        expect($this->s[$role]->can('view', $st))->toBeTrue("{$role} view own")
            ->and($this->s[$role]->can('view', $this->foreign))->toBeFalse("{$role} view foreign");
    }
    expect($this->s['parent']->can('view', $this->s['other']))->toBeFalse()
        ->and($this->s['manager']->can('update', $st))->toBeTrue()
        ->and($this->s['manager']->can('update', $this->foreign))->toBeFalse()
        ->and($this->s['supervisor']->can('update', $st))->toBeFalse()
        ->and($this->s['teacher']->can('update', $st))->toBeFalse()
        ->and($this->s['teacher']->can('teach', $st))->toBeTrue()
        ->and($this->s['teacher']->can('teach', $this->foreign))->toBeFalse()
        ->and($this->s['parent']->can('teach', $st))->toBeFalse()
        ->and($this->s['supervisor']->can('create', Student::class))->toBeFalse()
        ->and(admin()->can('update', $this->foreign))->toBeTrue();
});

it('applies center and circle policies', function () {
    $other = Center::factory()->create();
    expect($this->s['manager']->can('update', $this->s['center']))->toBeTrue()
        ->and($this->s['manager']->can('update', $other))->toBeFalse()
        ->and($this->s['manager']->can('create', Center::class))->toBeFalse()
        ->and($this->s['supervisor']->can('update', $this->s['center']))->toBeFalse()
        ->and($this->s['manager']->can('update', $this->s['circle']))->toBeTrue()
        ->and($this->s['manager']->can('update', $this->foreign->circle))->toBeFalse()
        ->and($this->s['teacher']->can('view', $this->s['circle']))->toBeTrue()
        ->and($this->s['teacher']->can('view', $this->foreign->circle))->toBeFalse()
        ->and(Circle::query()->visibleTo($this->s['supervisor'])->count())->toBe(1);
});

it('lets supervisors record exams but not recitations in the dashboard', function () {
    expect($this->s['supervisor']->can('create', Exam::class))->toBeTrue()
        ->and($this->s['supervisor']->can('create', Recitation::class))->toBeFalse()
        ->and($this->s['manager']->can('create', Recitation::class))->toBeTrue();
    $exam = Exam::query()->create(['student_id' => $this->s['student']->id, 'juz_from' => 30, 'juz_to' => 30, 'score' => 90, 'exam_date' => today()]);
    expect($this->s['supervisor']->can('update', $exam))->toBeTrue();
    $foreignExam = Exam::query()->create(['student_id' => $this->foreign->id, 'juz_from' => 30, 'juz_to' => 30, 'score' => 90, 'exam_date' => today()]);
    expect($this->s['supervisor']->can('update', $foreignExam))->toBeFalse();
});

it('scopes records through the student', function () {
    recite($this->s['student']);
    recite($this->foreign);
    expect(Recitation::query()->visibleTo($this->s['manager'])->count())->toBe(1)
        ->and(Recitation::query()->visibleTo(admin())->count())->toBe(2);
});

it('limits user management: managers handle their center staff and parents, never admins', function () {
    $m = $this->s['manager'];
    expect($m->can('update', $this->s['teacher']))->toBeTrue()
        ->and($m->can('update', $this->s['parent']))->toBeTrue()
        ->and($m->can('update', admin()))->toBeFalse()
        ->and($m->can('update', $this->foreign->circle->teacher))->toBeFalse()
        ->and($m->can('delete', $m))->toBeFalse()
        ->and($this->s['teacher']->can('viewAny', User::class))->toBeFalse()
        ->and(User::query()->visibleTo($m)->pluck('id'))->toContain($this->s['parent']->id)->not->toContain($this->foreign->circle->teacher_id);
});

it('gives dashboard access only to admin, center managers and supervisors', function () {
    $panel = filament()->getPanel('admin');
    expect(admin()->canAccessPanel($panel))->toBeTrue()
        ->and($this->s['manager']->canAccessPanel($panel))->toBeTrue()
        ->and($this->s['supervisor']->canAccessPanel($panel))->toBeTrue()
        ->and($this->s['teacher']->canAccessPanel($panel))->toBeFalse()
        ->and($this->s['parent']->canAccessPanel($panel))->toBeFalse();
});
