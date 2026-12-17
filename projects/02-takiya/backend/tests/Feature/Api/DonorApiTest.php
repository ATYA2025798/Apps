<?php

use App\Enums\Role;
use App\Models\Donor;
use App\Models\PublicReport;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->user = userWithRole(Role::Donor);
    $this->donor = Donor::factory()->create(['user_id' => $this->user->id]);
    $this->other = Donor::factory()->create();
    $this->general = PublicReport::query()->create(['title' => 'عام', 'period_from' => now()->subWeek(), 'period_to' => now(), 'is_published' => true]);
    $this->mine = PublicReport::query()->create(['title' => 'لي', 'period_from' => now()->subWeek(), 'period_to' => now(), 'is_published' => true, 'donor_id' => $this->donor->id]);
    $this->theirs = PublicReport::query()->create(['title' => 'لغيري', 'period_from' => now()->subWeek(), 'period_to' => now(), 'is_published' => true, 'donor_id' => $this->other->id]);
    $this->draft = PublicReport::query()->create(['title' => 'مسودة', 'period_from' => now()->subWeek(), 'period_to' => now(), 'is_published' => false]);
});

it('lists general and personal published reports with my totals', function () {
    Sanctum::actingAs($this->user);
    $res = $this->getJson('/api/v1/donor/reports')->assertOk();

    expect(collect($res->json('data'))->pluck('id')->sort()->values()->all())->toBe([$this->general->id, $this->mine->id])
        ->and($res->json('me.donor.id'))->toBe($this->donor->id)
        ->and($res->json('data.0.url'))->toContain('/r/');
});

it('shows a report summary, but not someone else\'s or a draft', function () {
    Sanctum::actingAs($this->user);
    $this->getJson("/api/v1/donor/reports/{$this->mine->id}")->assertOk()->assertJsonStructure(['data' => ['summary' => ['portions_cooked', 'households_served']]]);
    $this->getJson("/api/v1/donor/reports/{$this->theirs->id}")->assertForbidden();
    $this->getJson("/api/v1/donor/reports/{$this->draft->id}")->assertForbidden();
});

it('refuses donor endpoints to distributors', function () {
    Sanctum::actingAs(distributor());
    $this->getJson('/api/v1/donor/reports')->assertForbidden();
});
