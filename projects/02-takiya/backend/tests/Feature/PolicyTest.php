<?php

use App\Actions\Claims\SyncClaims;
use App\Enums\Role;
use App\Models\CookingBatch;
use App\Models\DistributionPoint;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\Household;
use App\Models\InventoryItem;
use App\Models\MealClaim;
use App\Models\PublicReport;
use App\Models\User;

it('lets admins and kitchen managers manage records; only admins delete', function (string $model) {
    $record = $model::factory()->create();
    $admin = admin();
    $kitchen = kitchen();

    foreach ([$admin, $kitchen] as $u) {
        expect($u->can('viewAny', $model))->toBeTrue()
            ->and($u->can('create', $model))->toBeTrue()
            ->and($u->can('update', $record))->toBeTrue();
    }
    expect($admin->can('delete', $record))->toBeTrue()->and($kitchen->can('delete', $record))->toBeFalse();
})->with([DistributionPoint::class, Household::class, CookingBatch::class, InventoryItem::class, Donor::class]);

it('gives distributors and donors no dashboard rights', function (Role $role) {
    $u = userWithRole($role);
    foreach ([DistributionPoint::class, Household::class, CookingBatch::class, InventoryItem::class, Donor::class, Donation::class, User::class] as $m) {
        expect($u->can('viewAny', $m))->toBeFalse()->and($u->can('create', $m))->toBeFalse();
    }
    expect($u->canAccessPanel(filament()->getDefaultPanel()))->toBeFalse();
})->with([Role::Distributor, Role::Donor]);

it('restricts user management to admins', function () {
    expect(admin()->can('viewAny', User::class))->toBeTrue()->and(kitchen()->can('viewAny', User::class))->toBeFalse();
    $a = admin();
    expect($a->can('delete', $a))->toBeFalse();
});

it('never allows editing or deleting claims; only staff resolve conflicts', function () {
    $f = field();
    $sync = app(SyncClaims::class);
    $sync->handle($f['distributor'], [claimPayload($f, $f['households'][0])]);
    $conflictId = $sync->handle($f['distributor'], [claimPayload($f, $f['households'][0])])[0]['id'];
    $normal = MealClaim::query()->where('conflict_flag', false)->first();
    $conflict = MealClaim::query()->find($conflictId);

    $admin = admin();
    expect($admin->can('update', $normal))->toBeFalse()
        ->and($admin->can('delete', $normal))->toBeFalse()
        ->and($admin->can('resolve', $conflict))->toBeTrue()
        ->and($admin->can('resolve', $normal))->toBeFalse()
        ->and($f['distributor']->can('resolve', $conflict))->toBeFalse()
        ->and($f['distributor']->can('view', $normal))->toBeTrue()
        ->and(distributor()->can('view', $normal))->toBeFalse();
});

it('lets donors see only their own donor record and their reports', function () {
    $u = userWithRole(Role::Donor);
    $mine = Donor::factory()->create(['user_id' => $u->id]);
    $other = Donor::factory()->create();
    $report = PublicReport::query()->create(['title' => 't', 'period_from' => now(), 'period_to' => now(), 'is_published' => true, 'donor_id' => $other->id]);

    expect($u->can('view', $mine))->toBeTrue()->and($u->can('view', $other))->toBeFalse()->and($u->can('view', $report))->toBeFalse();
});
