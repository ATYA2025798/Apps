<?php

use App\Models\AvailabilityAlert;

beforeEach(function () {
    $this->n = network();
});

it('lets a patient create, list and delete their own alerts', function () {
    $this->actingAs($this->n['patient'], 'sanctum');
    $id = $this->postJson('/api/v1/availability-alerts', ['medicine_id' => $this->n['amox']->id, 'lat' => 31.52, 'lng' => 34.44])
        ->assertCreated()->assertJsonPath('data.radius_km', 10)->json('data.id');
    $this->postJson('/api/v1/availability-alerts', ['medicine_id' => $this->n['amox']->id])->assertOk(); // same active alert → no duplicate
    $this->getJson('/api/v1/availability-alerts')->assertOk()->assertJsonCount(1, 'data');
    $this->deleteJson("/api/v1/availability-alerts/{$id}")->assertOk();
    expect(AvailabilityAlert::count())->toBe(0);
});

it('requires a medicine or an active ingredient', function () {
    $this->actingAs($this->n['patient'], 'sanctum')->postJson('/api/v1/availability-alerts', ['district' => 'حي الندى'])->assertStatus(422);
});

it('a patient never sees or deletes another patient\'s alert', function () {
    $other = patient();
    $alert = AvailabilityAlert::query()->create(['user_id' => $other->id, 'medicine_id' => $this->n['amox']->id]);
    $this->actingAs($this->n['patient'], 'sanctum');
    $this->getJson('/api/v1/availability-alerts')->assertOk()->assertJsonCount(0, 'data');
    $this->deleteJson("/api/v1/availability-alerts/{$alert->id}")->assertForbidden();
});

it('alerts are for patients only', function () {
    $this->actingAs($this->n['pharmA'], 'sanctum')->postJson('/api/v1/availability-alerts', ['medicine_id' => $this->n['amox']->id])->assertForbidden();
});

it('delivers the availability notification to the patient inbox and marks it read', function () {
    AvailabilityAlert::query()->create(['user_id' => $this->n['patient']->id, 'medicine_id' => $this->n['amox']->id]);
    receive($this->n['pharmB'], $this->n['amox'], 6);

    $this->actingAs($this->n['patient'], 'sanctum');
    $res = $this->getJson('/api/v1/me/notifications')->assertOk();
    expect($res->json('unread'))->toBe(1)->and($res->json('data.0.data.kind'))->toBe('medicine_available')
        ->and($res->json('data.0.data.pharmacy'))->toBe('صيدلية ب')
        ->and($res->json('data.0.data'))->not->toHaveKey('quantity');
    $this->postJson('/api/v1/me/notifications/read')->assertOk();
    expect($this->getJson('/api/v1/me/notifications')->json('unread'))->toBe(0);
});
