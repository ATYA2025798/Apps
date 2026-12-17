<?php

use App\Models\CheckIn;
use App\Models\GymClass;
use App\Models\Measurement;
use App\Models\Member;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Section;
use App\Models\Subscription;
use App\Models\Trainer;
use App\Models\User;
use App\Models\WorkoutPlan;

it('lets the admin manage everything except editing the append-only check-in log', function () {
    $a = admin();
    foreach ([Member::class, Plan::class, Subscription::class, Payment::class, Trainer::class, GymClass::class, Section::class, User::class] as $model) {
        expect($a->can('viewAny', $model))->toBeTrue()->and($a->can('create', $model))->toBeTrue();
    }
    $c = CheckIn::create(['section_id' => Section::factory()->create()->id, 'checked_at' => now(), 'result' => 'denied', 'reason' => 'unknown_card']);
    expect($a->can('viewAny', CheckIn::class))->toBeTrue()->and($a->can('update', $c))->toBeFalse()->and($a->can('delete', $c))->toBeFalse();
});

it('lets reception run the front desk but not configure the gym', function () {
    $r = reception();
    $m = Member::factory()->create();
    $s = subscribe($m);
    expect($r->can('create', Member::class))->toBeTrue()->and($r->can('update', $m))->toBeTrue()->and($r->can('delete', $m))->toBeFalse()
        ->and($r->can('create', Subscription::class))->toBeTrue()->and($r->can('update', $s))->toBeTrue()
        ->and($r->can('create', Payment::class))->toBeTrue()
        ->and($r->can('viewAny', Plan::class))->toBeTrue()->and($r->can('create', Plan::class))->toBeFalse()
        ->and($r->can('create', Trainer::class))->toBeFalse()->and($r->can('create', GymClass::class))->toBeFalse()
        ->and($r->can('viewAny', Section::class))->toBeFalse()->and($r->can('viewAny', User::class))->toBeFalse();
});

it('lets a member see only himself and a trainer only his trainees', function () {
    $me = memberUser();
    $other = Member::factory()->create();
    $t = trainerUser();
    $t->trainer->members()->attach($me->member);
    expect($me->can('view', $me->member))->toBeTrue()->and($me->can('view', $other))->toBeFalse()
        ->and($me->can('viewAny', Member::class))->toBeFalse()
        ->and($t->can('view', $me->member))->toBeTrue()->and($t->can('view', $other))->toBeFalse()
        ->and($t->can('train', $me->member))->toBeTrue()->and($t->can('train', $other))->toBeFalse();

    $mine = Measurement::create(['member_id' => $me->member->id, 'measured_on' => d(0), 'weight_kg' => 80]);
    $theirs = Measurement::create(['member_id' => $other->id, 'measured_on' => d(0), 'weight_kg' => 80]);
    $plan = WorkoutPlan::create(['member_id' => $other->id, 'title' => 'x', 'days' => []]);
    expect($me->can('view', $mine))->toBeTrue()->and($me->can('view', $theirs))->toBeFalse()
        ->and($t->can('view', $theirs))->toBeFalse()->and($me->can('view', $plan))->toBeFalse();
});

it('denies everything to disabled accounts', function () {
    $a = admin();
    $a->update(['is_active' => false]);
    expect($a->can('viewAny', Member::class))->toBeFalse()->and($a->can('viewAny', CheckIn::class))->toBeFalse();
});
