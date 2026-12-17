<?php

use App\Enums\Role;
use App\Models\DistributionPoint;
use App\Models\Household;
use App\Models\MealClaim;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

it('lists only the points assigned to me', function () {
    $f = field();
    DistributionPoint::factory()->create();
    Sanctum::actingAs($f['distributor']);

    $this->getJson('/api/v1/distributor/points')->assertOk()
        ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $f['point']->id)->assertJsonPath('data.0.households_count', 3);
});

it('returns today\'s open batch, my allocation and the portion rule', function () {
    $f = field();
    Sanctum::actingAs($f['distributor']);

    $this->getJson('/api/v1/distributor/today?point='.$f['point']->id)->assertOk()
        ->assertJsonPath('data.batch.id', $f['batch']->id)
        ->assertJsonPath('data.allocation', 300)
        ->assertJsonPath('data.distributed', 0)
        ->assertJsonPath('data.portion_rules.0', ['max' => 3, 'portions' => 1]);
});

it('returns a null batch when nothing is distributing', function () {
    $point = DistributionPoint::factory()->create();
    Sanctum::actingAs(distributor($point));
    $this->getJson('/api/v1/distributor/today?point='.$point->id)->assertOk()->assertJsonPath('data.batch', null);
});

it('hides other points (404) and validates the point parameter', function () {
    $f = field();
    $other = DistributionPoint::factory()->create();
    Sanctum::actingAs($f['distributor']);
    $this->getJson('/api/v1/distributor/today?point='.$other->id)->assertNotFound();
    $this->getJson('/api/v1/distributor/households?point='.$other->id)->assertNotFound();
    $this->getJson('/api/v1/distributor/today')->assertStatus(422)->assertJsonValidationErrors('point');
});

it('downloads my point\'s households for offline use without phone numbers', function () {
    $f = field();
    Household::factory()->create(); // another point
    Sanctum::actingAs($f['distributor']);

    $res = $this->getJson('/api/v1/distributor/households?point='.$f['point']->id)->assertOk()->assertJsonCount(3, 'data');
    expect($res->json('data.0'))->toHaveKeys(['id', 'card_number', 'head_name', 'members_count', 'qr_token', 'status'])
        ->not->toHaveKey('phone');
    expect($res->json('meta.total'))->toBe(3);
});

it('returns only changes (including deletions) with updated_since', function () {
    $f = field();
    Sanctum::actingAs($f['distributor']);
    $since = now()->toIso8601String();
    $this->travel(1)->minutes();
    $f['households'][0]->update(['members_count' => 8]);
    $f['households'][1]->delete();

    $res = $this->getJson('/api/v1/distributor/households?point='.$f['point']->id.'&updated_since='.urlencode($since))->assertOk();
    expect(collect($res->json('data'))->pluck('deleted', 'id')->all())
        ->toBe([$f['households'][0]->id => false, $f['households'][1]->id => true]);
});

it('syncs a batch of claims with per-item results', function () {
    $f = field();
    Sanctum::actingAs($f['distributor']);
    $items = $f['households']->map(fn ($h) => claimPayload($f, $h))->all();

    $this->postJson('/api/v1/distributor/claims/batch', ['claims' => $items])->assertOk()
        ->assertJsonPath('summary.created', 3)
        ->assertJsonStructure(['data' => [['client_uuid', 'status', 'id', 'portions', 'error', 'existing_claimed_at']]]);
});

it('lists claims already recorded for my point so the phone can block duplicates offline', function () {
    $f = field();
    Sanctum::actingAs($f['distributor']);
    $this->postJson('/api/v1/distributor/claims/batch', ['claims' => [claimPayload($f, $f['households'][0])]])->assertOk();

    $this->getJson("/api/v1/distributor/claims?batch={$f['batch']->id}&point={$f['point']->id}")->assertOk()
        ->assertJsonCount(1, 'data')->assertJsonPath('data.0.household_id', $f['households'][0]->id);
});

it('validates the sync payload', function () {
    $f = field();
    Sanctum::actingAs($f['distributor']);
    $uuid = (string) Str::uuid();
    $this->postJson('/api/v1/distributor/claims/batch', ['claims' => [
        ['client_uuid' => 'not-a-uuid', 'batch_id' => 1, 'point_id' => 1, 'claimed_at' => 'x'],
        ['client_uuid' => $uuid, 'household_id' => 1, 'batch_id' => 1, 'point_id' => 1, 'claimed_at' => now()->addDay()->toIso8601String()],
        ['client_uuid' => $uuid, 'household_id' => 1, 'batch_id' => 1, 'point_id' => 1, 'claimed_at' => now()->toIso8601String()],
    ]])->assertStatus(422)->assertJsonValidationErrors([
        'claims.0.client_uuid', 'claims.0.household_id', 'claims.0.claimed_at', 'claims.1.claimed_at', 'claims.1.client_uuid',
    ]);
    $this->postJson('/api/v1/distributor/claims/batch', ['claims' => []])->assertStatus(422);
    expect(MealClaim::query()->count())->toBe(0);
});

it('refuses distributor endpoints to other roles', function () {
    $f = field();
    foreach ([kitchen(), userWithRole(Role::Donor)] as $user) {
        Sanctum::actingAs($user);
        $this->getJson('/api/v1/distributor/points')->assertForbidden();
        $this->postJson('/api/v1/distributor/claims/batch', ['claims' => [claimPayload($f, $f['households'][0])]])->assertForbidden();
    }
});
