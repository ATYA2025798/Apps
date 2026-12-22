<?php

use App\Models\Dispense;
use App\Support\Clock;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->n = network();
    $this->b1 = receive($this->n['pharmA'], $this->n['panadolish'], 10, 40);
    $this->b2 = receive($this->n['pharmA'], $this->n['panadolish'], 10, 300);
    $this->other = receive($this->n['pharmB'], $this->n['amox'], 10);
    $this->actingAs($this->n['pharmA'], 'sanctum');
});

it('serves the catalog and ONLY my pharmacy batches for offline use', function () {
    $res = $this->getJson('/api/v1/pharmacy/catalog')->assertOk();
    expect($res->json('medicines'))->toHaveCount(5)
        ->and(collect($res->json('batches'))->pluck('id')->sort()->values()->all())->toBe([$this->b1->id, $this->b2->id])
        ->and($res->json('has_more'))->toBeFalse()->and($res->json('next_since'))->not->toBeNull();
});

it('supports incremental catalog pulls with updated_since', function () {
    $since = now()->addSecond()->toIso8601String();
    $this->travel(5)->seconds();
    $this->b1->update(['sale_price_minor' => 1700]);
    $res = $this->getJson('/api/v1/pharmacy/catalog?updated_since='.urlencode($since))->assertOk();
    expect($res->json('batches'))->toHaveCount(1)->and($res->json('medicines'))->toHaveCount(0);
});

it('syncs a batch of dispenses idempotently and reports conflicts', function () {
    $ok = dispensePayload([[$this->n['panadolish'], 4]], ['created_offline' => true]);
    $over = dispensePayload([[$this->n['panadolish'], 30]], ['created_offline' => true]);

    $res = $this->postJson('/api/v1/pharmacy/dispenses/batch', ['dispenses' => [$ok, $over]])->assertOk();
    expect($res->json('results.0.status'))->toBe('created')->and($res->json('results.1.has_conflict'))->toBeTrue()
        ->and($res->json('results.1.conflicts.0.kind'))->toBe('insufficient');

    $again = $this->postJson('/api/v1/pharmacy/dispenses/batch', ['dispenses' => [$ok]])->assertOk();
    expect($again->json('results.0.status'))->toBe('duplicate')->and(Dispense::count())->toBe(2);
    expect($this->b1->fresh()->quantity + $this->b2->fresh()->quantity)->toBe(0);
});

it('rejects a malformed sync request', function () {
    $this->postJson('/api/v1/pharmacy/dispenses/batch', ['dispenses' => []])->assertStatus(422);
});

it('lists my dispenses and shows one; another pharmacy\'s dispense is forbidden', function () {
    $this->postJson('/api/v1/pharmacy/dispenses/batch', ['dispenses' => [dispensePayload([[$this->n['panadolish'], 1]])]])->assertOk();
    $mine = Dispense::sole();
    $this->getJson('/api/v1/pharmacy/dispenses')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson("/api/v1/pharmacy/dispenses/{$mine->id}")->assertOk()->assertJsonPath('data.items.0.batch_id', $this->b1->id);

    $this->actingAs($this->n['pharmB'], 'sanctum');
    $this->getJson("/api/v1/pharmacy/dispenses/{$mine->id}")->assertForbidden();
    $this->getJson('/api/v1/pharmacy/dispenses')->assertOk()->assertJsonCount(0, 'data');
});

it('receives goods (idempotent) and validates the payload', function () {
    $uuid = (string) Str::uuid();
    $body = ['medicine_id' => $this->n['amox']->id, 'batch_no' => 'NEW-1', 'expiry_date' => Clock::today()->addYear()->toDateString(),
        'quantity' => 30, 'purchase_price_minor' => 900, 'sale_price_minor' => 1300, 'client_uuid' => $uuid];
    $this->postJson('/api/v1/pharmacy/receipts', $body)->assertCreated()->assertJsonPath('data.quantity', 30);
    $this->postJson('/api/v1/pharmacy/receipts', $body)->assertOk()->assertJsonPath('duplicate', true);
    $this->postJson('/api/v1/pharmacy/receipts', ['medicine_id' => $this->n['amox']->id])->assertStatus(422);
    $this->postJson('/api/v1/pharmacy/receipts', array_merge($body, ['expiry_date' => Clock::today()->subDay()->toDateString(), 'client_uuid' => null]))->assertStatus(422);
});

it('lists my expiry alerts with the value at risk', function () {
    $res = $this->getJson('/api/v1/pharmacy/expiry-alerts?days=90')->assertOk();
    expect($res->json('data'))->toHaveCount(1)->and($res->json('data.0.id'))->toBe($this->b1->id)
        ->and($res->json('summary.at_risk_cost_minor'))->toBe(10 * 1000);
});

it('lists open conflicts of my pharmacy', function () {
    $this->postJson('/api/v1/pharmacy/dispenses/batch', ['dispenses' => [dispensePayload([[$this->n['panadolish'], 25]], ['created_offline' => true])]]);
    $this->getJson('/api/v1/pharmacy/conflicts')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.fulfilled_qty', 20);
});

it('keeps patients and anonymous users out of pharmacy endpoints', function () {
    $this->actingAs($this->n['patient'], 'sanctum');
    $this->getJson('/api/v1/pharmacy/catalog')->assertForbidden();
    $this->app['auth']->forgetGuards();
    $this->withHeaders(['Authorization' => ''])->getJson('/api/v1/pharmacy/catalog')->assertUnauthorized();
});

it('blocks staff of a deactivated pharmacy', function () {
    $this->n['a']->update(['is_active' => false]);
    $this->getJson('/api/v1/pharmacy/catalog')->assertForbidden();
});
