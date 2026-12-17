<?php

use App\Actions\Batches\AdvanceBatch;
use App\Actions\Claims\ResolveConflict;
use App\Actions\Claims\SyncClaims;
use App\Enums\BatchStatus;
use App\Enums\ConflictStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\CookingBatch;
use App\Models\DistributionPoint;
use App\Models\Household;
use App\Models\MealClaim;
use App\Models\Setting;

it('creates a claim with portions computed on the server from the family size', function () {
    $f = field();
    $r = app(SyncClaims::class)->handle($f['distributor'], [claimPayload($f, $f['households'][2])]);

    expect($r[0]['status'])->toBe('created')->and($r[0]['portions'])->toBe(3);
    expect(MealClaim::query()->first())->dedupe_key->toBe($f['batch']->id.':'.$f['households'][2]->id)
        ->conflict_flag->toBeFalse()->synced_at->not->toBeNull();
});

it('uses the current portion rule from settings', function () {
    Setting::put('portion_rules', '1:1,*:5');
    $f = field();
    $r = app(SyncClaims::class)->handle($f['distributor'], [claimPayload($f, $f['households'][1])]);
    expect($r[0]['portions'])->toBe(5);
});

it('accepts a QR token instead of the household id', function () {
    $f = field();
    $h = $f['households'][0];
    $r = app(SyncClaims::class)->handle($f['distributor'], [claimPayload($f, $h, ['household_id' => null, 'qr_token' => $h->qr_token])]);
    expect($r[0]['status'])->toBe('created')->and(MealClaim::query()->value('household_id'))->toBe($h->id);
});

it('is idempotent: re-sending the same client_uuid returns "exists" and adds nothing', function () {
    $f = field();
    $p = claimPayload($f, $f['households'][0]);
    app(SyncClaims::class)->handle($f['distributor'], [$p]);
    $r = app(SyncClaims::class)->handle($f['distributor'], [$p]);

    expect($r[0]['status'])->toBe('exists')->and(MealClaim::query()->count())->toBe(1);
});

it('stores a second claim for the same household and batch as a pending conflict, never deleting it', function () {
    $f = field();
    $h = $f['households'][0];
    $other = distributor($f['point']);
    $first = app(SyncClaims::class)->handle($f['distributor'], [claimPayload($f, $h, ['device_id' => 'A'])])[0];
    $second = app(SyncClaims::class)->handle($other, [claimPayload($f, $h, ['device_id' => 'B'])])[0];

    expect($second['status'])->toBe('conflict')->and($second['existing_claimed_at'])->not->toBeNull();
    $c = MealClaim::query()->find($second['id']);
    expect($c->conflict_flag)->toBeTrue()
        ->and($c->conflict_status)->toBe(ConflictStatus::Pending)
        ->and($c->conflict_of_id)->toBe($first['id'])
        ->and($c->dedupe_key)->toBeNull()
        ->and(MealClaim::query()->count())->toBe(2);
});

it('rejects claims for suspended households, unknown cards, unassigned or unallocated points and non-open batches', function () {
    $f = field();
    $suspended = Household::factory()->suspended()->create(['default_point_id' => $f['point']->id]);
    $foreignPoint = DistributionPoint::factory()->create();
    $unallocated = DistributionPoint::factory()->create();
    $f['distributor']->points()->attach($unallocated);
    $planned = CookingBatch::factory()->create();

    $r = app(SyncClaims::class)->handle($f['distributor'], [
        claimPayload($f, $suspended),
        claimPayload($f, $f['households'][0], ['household_id' => null, 'qr_token' => 'TK-NOPE']),
        claimPayload($f, $f['households'][0], ['point_id' => $foreignPoint->id]),
        claimPayload($f, $f['households'][0], ['point_id' => $unallocated->id]),
        claimPayload($f, $f['households'][0], ['batch_id' => $planned->id]),
    ]);

    expect(collect($r)->pluck('status')->unique()->all())->toBe(['rejected'])
        ->and(collect($r)->pluck('error')->filter()->count())->toBe(5)
        ->and(MealClaim::query()->count())->toBe(0);
});

it('accepts late claims after closing, flags them and refreshes the closing numbers', function () {
    $f = field();
    app(SyncClaims::class)->handle($f['distributor'], [claimPayload($f, $f['households'][0])]);
    $batch = app(AdvanceBatch::class)->handle($f['batch']->refresh(), BatchStatus::Closed);
    expect($batch->portions_distributed)->toBe(1);

    $r = app(SyncClaims::class)->handle($f['distributor'], [claimPayload($f, $f['households'][2])]);

    expect($r[0]['status'])->toBe('created')
        ->and(MealClaim::query()->find($r[0]['id'])->is_late)->toBeTrue()
        ->and($batch->refresh()->portions_distributed)->toBe(4);
});

it('lets a reviewer void a conflict, excluding it from the distributed total', function () {
    $f = field();
    $h = $f['households'][2];
    app(SyncClaims::class)->handle($f['distributor'], [claimPayload($f, $h)]);
    $c = app(SyncClaims::class)->handle($f['distributor'], [claimPayload($f, $h)])[0];
    expect($f['batch']->distributedPortions())->toBe(6);

    $claim = app(ResolveConflict::class)->handle(kitchen(), MealClaim::query()->find($c['id']), ConflictStatus::Voided, 'خطأ جهاز');

    expect($claim->conflict_status)->toBe(ConflictStatus::Voided)->and($claim->reviewed_at)->not->toBeNull()
        ->and($f['batch']->distributedPortions())->toBe(3)
        ->and(MealClaim::query()->count())->toBe(2);
});

it('refuses to resolve a normal claim or to set it back to pending', function () {
    $f = field();
    $id = app(SyncClaims::class)->handle($f['distributor'], [claimPayload($f, $f['households'][0])])[0]['id'];
    expect(fn () => app(ResolveConflict::class)->handle(kitchen(), MealClaim::query()->find($id), ConflictStatus::Approved))
        ->toThrow(BusinessRuleException::class);

    $c = app(SyncClaims::class)->handle($f['distributor'], [claimPayload($f, $f['households'][0])])[0];
    expect(fn () => app(ResolveConflict::class)->handle(kitchen(), MealClaim::query()->find($c['id']), ConflictStatus::Pending))
        ->toThrow(BusinessRuleException::class);
});

it('E2E regression: refuses a card registered at another point, even for a distributor assigned to both points', function () {
    $f = field();
    $second = DistributionPoint::factory()->create();
    $f['distributor']->points()->attach($second);
    $f['batch']->allocations()->create(['point_id' => $second->id, 'portions' => 50]);
    $foreign = Household::factory()->create(['default_point_id' => DistributionPoint::factory()->create()->id]);

    $r = app(SyncClaims::class)->handle($f['distributor'], [
        claimPayload($f, $f['households'][0], ['point_id' => $second->id]), // my other point, not this household's
        claimPayload($f, $foreign),                                          // a point I am not assigned to at all
        claimPayload($f, $f['households'][1]),                               // the right point → accepted
    ]);

    expect(collect($r)->pluck('status')->all())->toBe(['rejected', 'rejected', 'created'])
        ->and($r[0]['error'])->toBe(__('takiya.errors.household_other_point'))
        ->and(MealClaim::query()->count())->toBe(1)
        ->and($f['batch']->distributedPortions($second->id))->toBe(0);
});
