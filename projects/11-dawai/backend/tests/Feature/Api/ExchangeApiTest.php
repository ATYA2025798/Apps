<?php

use App\Models\ExchangeOffer;
use App\Models\TransferRequest;
use App\Support\Clock;

beforeEach(function () {
    $this->n = network();
    $this->batch = receive($this->n['pharmA'], $this->n['amox'], 20, 120, ['batch_no' => 'EXA']);
    $this->soon = receive($this->n['pharmB'], $this->n['generic'], 20, 20);
});

it('creates an offer and shows it on other pharmacies\' boards, nearest first, without purchase prices', function () {
    $this->actingAs($this->n['ownerA'], 'sanctum')
        ->postJson('/api/v1/exchange/offers', ['batch_id' => $this->batch->id, 'quantity' => 8, 'price_minor' => 700, 'reason' => 'surplus'])
        ->assertCreated()->assertJsonPath('data.mine', true);

    $res = $this->actingAs($this->n['pharmB'], 'sanctum')->getJson('/api/v1/exchange/offers')->assertOk();
    expect($res->json('data'))->toHaveCount(1)
        ->and($res->json('data.0.batch_no'))->toBe('EXA')
        ->and($res->json('data.0.mine'))->toBeFalse()
        ->and($res->json('data.0.distance_km'))->toBeGreaterThan(0)
        ->and($res->getContent())->not->toContain('purchase_price_minor');
});

it('refuses offers for stock expiring within 30 days', function () {
    $this->actingAs($this->n['ownerB'], 'sanctum')
        ->postJson('/api/v1/exchange/offers', ['batch_id' => $this->soon->id, 'quantity' => 2, 'price_minor' => 1, 'reason' => 'near_expiry'])
        ->assertStatus(422)->assertJsonStructure(['message', 'errors' => ['batch_id']]);
});

it('runs the transfer cycle through the API', function () {
    $offer = ExchangeOffer::query()->create(['pharmacy_id' => $this->n['a']->id, 'batch_id' => $this->batch->id, 'quantity' => 10,
        'price_minor' => 700, 'reason' => 'surplus', 'expires_on' => Clock::today()->addDays(30), 'status' => 'open']);

    $t = $this->actingAs($this->n['pharmB'], 'sanctum')->postJson("/api/v1/exchange/offers/{$offer->id}/requests", ['quantity' => 4])
        ->assertCreated()->json('data');
    expect($t['direction'])->toBe('incoming')->and($t['status'])->toBe('requested');

    $this->actingAs($this->n['pharmB'], 'sanctum')->postJson("/api/v1/transfers/{$t['id']}/accept")->assertForbidden();
    $this->actingAs($this->n['pharmA'], 'sanctum')->postJson("/api/v1/transfers/{$t['id']}/accept")->assertOk()->assertJsonPath('data.status', 'accepted');
    $this->actingAs($this->n['pharmA'], 'sanctum')->postJson("/api/v1/transfers/{$t['id']}/receive")->assertForbidden();
    $this->actingAs($this->n['pharmA'], 'sanctum')->postJson("/api/v1/transfers/{$t['id']}/ship")->assertOk();
    $this->actingAs($this->n['pharmB'], 'sanctum')->postJson("/api/v1/transfers/{$t['id']}/receive")->assertOk()->assertJsonPath('data.status', 'received');

    $this->actingAs($this->n['pharmA'], 'sanctum')->getJson('/api/v1/transfers?direction=outgoing')->assertOk()->assertJsonCount(1, 'data');
    $this->actingAs($this->n['ownerC'], 'sanctum')->getJson('/api/v1/transfers')->assertOk()->assertJsonCount(0, 'data');
});

it('cannot request its own offer and cannot close another pharmacy\'s offer', function () {
    $offer = ExchangeOffer::query()->create(['pharmacy_id' => $this->n['a']->id, 'batch_id' => $this->batch->id, 'quantity' => 10,
        'price_minor' => 700, 'reason' => 'surplus', 'expires_on' => Clock::today()->addDays(30), 'status' => 'open']);
    $this->actingAs($this->n['pharmA'], 'sanctum')->postJson("/api/v1/exchange/offers/{$offer->id}/requests", ['quantity' => 1])->assertForbidden();
    $this->actingAs($this->n['ownerB'], 'sanctum')->postJson("/api/v1/exchange/offers/{$offer->id}/close")->assertForbidden();
    $this->actingAs($this->n['ownerA'], 'sanctum')->postJson("/api/v1/exchange/offers/{$offer->id}/close")->assertOk()->assertJsonPath('data.status', 'closed');
});

it('validates a transfer request and an unknown action', function () {
    $offer = ExchangeOffer::query()->create(['pharmacy_id' => $this->n['a']->id, 'batch_id' => $this->batch->id, 'quantity' => 2,
        'price_minor' => 700, 'reason' => 'surplus', 'expires_on' => Clock::today()->addDays(30), 'status' => 'open']);
    $this->actingAs($this->n['pharmB'], 'sanctum')->postJson("/api/v1/exchange/offers/{$offer->id}/requests", ['quantity' => 5])->assertStatus(422);
    $t = TransferRequest::query()->create(['offer_id' => $offer->id, 'from_pharmacy_id' => $this->n['a']->id, 'to_pharmacy_id' => $this->n['b']->id, 'quantity' => 1, 'status' => 'requested']);
    $this->actingAs($this->n['pharmA'], 'sanctum')->postJson("/api/v1/transfers/{$t->id}/explode")->assertNotFound();
});
