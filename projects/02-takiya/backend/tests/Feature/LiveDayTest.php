<?php

/*
 * Flaws found by living a distribution day as the kitchen manager, the distributor and the family.
 */

use App\Actions\Batches\SaveAllocations;
use App\Actions\Claims\SyncClaims;
use App\Actions\Claims\VoidClaim;
use App\Enums\HouseholdStatus;
use App\Exceptions\BusinessRuleException;
use App\Filament\Resources\Batches\Pages\ViewCookingBatch;
use App\Filament\Resources\Batches\RelationManagers\ClaimsRelationManager;
use App\Models\DistributionPoint;
use App\Models\Household;
use App\Models\MealClaim;
use App\Queries\PointNeeds;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;

function sync(array $f, array ...$claims): array
{
    return app(SyncClaims::class)->handle($f['distributor'], $claims);
}

it('keeps the whole upload when one phone clock is ahead', function () {
    $f = field();
    Sanctum::actingAs($f['distributor']);
    $r = $this->postJson('/api/v1/distributor/claims/batch', ['claims' => [
        claimPayload($f, $f['households'][0], ['claimed_at' => now()->addHours(3)->toIso8601String()]),
        claimPayload($f, $f['households'][1]),
    ]])->assertOk();

    expect(collect($r->json('data'))->pluck('status')->all())->toBe(['created', 'created'])
        ->and(MealClaim::query()->oldest('id')->first()->claimed_at->isFuture())->toBeFalse();
});

it('counts a meal handed out offline before the family was suspended, moved or deleted', function () {
    $f = field();
    [$suspended, $moved, $deleted] = $f['households']->all();
    $handed = ['claimed_at' => now()->toIso8601String()];
    $this->travel(1)->hours();
    $suspended->update(['status' => HouseholdStatus::Suspended]);
    $moved->update(['default_point_id' => DistributionPoint::factory()->create()->id]);
    $deleted->delete();

    $r = sync($f, claimPayload($f, $suspended, $handed), claimPayload($f, $moved, $handed), claimPayload($f, $deleted, $handed));
    expect(collect($r)->pluck('status')->all())->toBe(['created', 'created', 'created']);

    // after the change the answer is still no
    MealClaim::query()->delete();
    $late = ['claimed_at' => now()->addMinute()->toIso8601String()];
    $this->travel(5)->minutes();
    $r = sync($f, claimPayload($f, $suspended, $late), claimPayload($f, $moved, $late), claimPayload($f, $deleted, $late));
    expect(collect($r)->pluck('status')->all())->toBe(['rejected', 'rejected', 'rejected']);
});

it('tells the old point that a family moved away', function () {
    $f = field();
    $h = $f['households'][0];
    $since = now()->toIso8601String();
    $this->travel(1)->minutes();
    $h->update(['default_point_id' => DistributionPoint::factory()->create()->id]);

    Sanctum::actingAs($f['distributor']);
    $rows = $this->getJson('/api/v1/distributor/households?'.http_build_query(['point' => $f['point']->id, 'updated_since' => $since]))
        ->assertOk()->json('data');
    expect($rows)->toHaveCount(1)->and($rows[0]['id'])->toBe($h->id)->and($rows[0]['deleted'])->toBeTrue();
});

it('lets the manager void a meal recorded for the wrong family, who can then receive hers', function () {
    $f = field();
    $h = $f['households'][2];
    $id = sync($f, claimPayload($f, $h))[0]['id'];
    $claim = MealClaim::query()->find($id);
    $this->actingAs(kitchen());

    Livewire::test(ClaimsRelationManager::class, ['ownerRecord' => $f['batch'], 'pageClass' => ViewCookingBatch::class])
        ->callTableAction('void', $claim, data: ['note' => 'اختار الموزع اسماً آخر'])->assertHasNoTableActionErrors();

    expect($f['batch']->distributedPortions())->toBe(0)
        ->and(MealClaim::query()->find($id)->review_note)->toBe('اختار الموزع اسماً آخر')
        ->and(sync($f, claimPayload($f, $h))[0]['status'])->toBe('created')
        ->and($f['batch']->distributedPortions())->toBe(3)
        ->and(distributor()->can('void', $claim))->toBeFalse();
});

it('keeps the second receipt as the real one when the first is voided', function () {
    $f = field();
    $h = $f['households'][0];
    $first = sync($f, claimPayload($f, $h))[0]['id'];
    $second = sync($f, claimPayload($f, $h))[0]['id'];
    app(VoidClaim::class)->handle(kitchen(), MealClaim::query()->find($first), 'خطأ');

    expect($f['batch']->distributedPortions())->toBe(1)
        ->and(MealClaim::query()->find($second)->dedupe_key)->not->toBeNull()
        ->and(sync($f, claimPayload($f, $h))[0]['status'])->toBe('conflict');
    expect(fn () => app(VoidClaim::class)->handle(kitchen(), MealClaim::query()->find($first), 'خطأ'))->toThrow(BusinessRuleException::class);
});

it('does not drop a point that is already serving from the batch', function () {
    $f = field();
    sync($f, claimPayload($f, $f['households'][0]));
    $other = DistributionPoint::factory()->create();

    expect(fn () => app(SaveAllocations::class)->handle($f['batch'], [$other->id => 50]))->toThrow(BusinessRuleException::class);
    app(SaveAllocations::class)->handle($f['batch'], [$other->id => 50, $f['point']->id => 100]);
    expect($f['batch']->allocations()->count())->toBe(2);
});

it('knows how many portions the active families of each point need', function () {
    $f = field(); // 2, 5 and 9 members: 1 + 2 + 3 portions
    Household::factory()->suspended()->create(['default_point_id' => $f['point']->id]);
    expect(app(PointNeeds::class)->portions())->toBe([$f['point']->id => 6]);
});

it('warns that opening a second batch hides the first one from the same points', function () {
    $f = field();
    $next = openBatch([$f['point']->id => 10], attrs: ['dish' => 'عدس']);
    $next->update(['status' => 'cooking']);
    $this->actingAs(kitchen());
    Livewire::test(ViewCookingBatch::class, ['record' => $next->getKey()])->mountAction('advance')->assertMountedActionModalSee($f['batch']->dish);
});
