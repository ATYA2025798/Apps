<?php

use App\Enums\Role;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Group;
use App\Models\GroupSession;
use App\Models\Installment;
use App\Models\Student;
use App\Models\Trainer;
use App\Models\User;

beforeEach(function () {
    $this->a = academy();
    $this->otherGroup = Group::factory()->create(['trainer_id' => Trainer::factory()->create()->id]);
    $this->otherSession = GroupSession::create(['group_id' => $this->otherGroup->id, 'number' => 1, 'date' => '2026-12-19', 'start_time' => '16:00', 'end_time' => '18:00', 'status' => 'scheduled']);
    $this->cert = Certificate::create(['enrollment_id' => $this->a['enrollment']->id, 'serial' => 'ACA-2026-000001', 'verify_token' => str_repeat('a', 40), 'attendance_pct' => 100, 'issued_at' => now()]);
});

it('gives the admin everything', function () {
    $u = $this->a['admin'];
    expect($u->can('create', Course::class))->toBeTrue()
        ->and($u->can('update', $this->a['group']))->toBeTrue()
        ->and($u->can('run', $this->otherSession))->toBeTrue()
        ->and($u->can('revoke', $this->cert))->toBeTrue()
        ->and($u->can('viewAny', User::class))->toBeTrue();
});

it('lets the registrar run registration and finance but not teaching or settings', function () {
    $u = $this->a['registrar'];
    expect($u->can('create', Student::class))->toBeTrue()
        ->and($u->can('create', Enrollment::class))->toBeTrue()
        ->and($u->can('pay', $this->a['enrollment']->installments[0]))->toBeTrue()
        ->and($u->can('issueCertificates', $this->a['group']))->toBeTrue()
        ->and($u->can('revoke', $this->cert))->toBeFalse()
        ->and($u->can('run', $this->a['today']))->toBeFalse()
        ->and($u->can('create', Course::class))->toBeFalse()
        ->and($u->can('update', $this->a['group']))->toBeFalse()
        ->and($u->can('viewAny', User::class))->toBeFalse();
});

it('limits the trainer to his own groups and sessions', function () {
    $u = $this->a['trainerUser'];
    expect($u->can('view', $this->a['group']))->toBeTrue()
        ->and($u->can('run', $this->a['today']))->toBeTrue()
        ->and($u->can('view', $this->otherGroup))->toBeFalse()
        ->and($u->can('run', $this->otherSession))->toBeFalse()
        ->and($u->can('viewAny', Student::class))->toBeFalse()
        ->and($u->can('viewAny', Installment::class))->toBeFalse()
        ->and($u->can('update', $this->a['group']))->toBeFalse();
});

it('lets a student see only his own records', function () {
    $u = $this->a['studentUser'];
    [, $other] = studentWithLogin('آخر');
    expect($u->can('view', $this->cert))->toBeTrue()
        ->and($other->can('view', $this->cert))->toBeFalse()
        ->and($u->can('view', $this->a['enrollment']->installments[0]))->toBeTrue()
        ->and($other->can('view', $this->a['enrollment']->installments[0]))->toBeFalse()
        ->and($u->can('viewAny', Student::class))->toBeFalse();
});

it('blocks deleting records that history depends on', function () {
    $admin = $this->a['admin'];
    expect($admin->can('delete', $this->a['course']))->toBeFalse()   // has groups
        ->and($admin->can('delete', $this->a['group']))->toBeFalse()  // has enrollments
        ->and($admin->can('delete', $this->a['student']))->toBeFalse()
        ->and($admin->can('delete', $admin))->toBeFalse();            // not yourself
    expect(userWithRole(Role::Admin)->can('delete', $this->a['registrar']))->toBeTrue();
});
