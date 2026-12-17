<?php

use App\Models\LedgerEntry;
use App\Models\Sale;
use Illuminate\Support\Str;

beforeEach(fn () => $this->s = store());

it('records a batch and reports per-item results (created / rejected)', function () {
    $good = salePayload([[$this->s['milk'], 2]]);
    $bad = salePayload([[$this->s['milk'], 1]], ['payment_method' => 'debt']); // no customer
    $invalid = ['client_uuid' => 'not-a-uuid'];

    $res = $this->actingAs($this->s['cashier'], 'sanctum')->postJson('/api/v1/sales/batch', ['sales' => [$good, $bad, $invalid]])->assertOk();
    $r = $res->json('results');

    expect($r[0]['status'])->toBe('created')->and($r[0]['number'])->toStartWith('S')
        ->and($r[1]['status'])->toBe('rejected')->and($r[1]['field'])->toBe('customer_id')
        ->and($r[2]['status'])->toBe('rejected')
        ->and(Sale::count())->toBe(1);
});

it('returns "duplicate" for a re-sent sale and stores it once', function () {
    $p = salePayload([[$this->s['milk'], 1]]);
    $this->actingAs($this->s['cashier'], 'sanctum');
    $first = $this->postJson('/api/v1/sales/batch', ['sales' => [$p]])->json('results.0');
    $again = $this->postJson('/api/v1/sales/batch', ['sales' => [$p]])->json('results.0');

    expect($again['status'])->toBe('duplicate')->and($again['id'])->toBe($first['id'])->and(Sale::count())->toBe(1);
});

it('flags offline over-limit credit sales for review', function () {
    $this->s['customer']->update(['credit_limit_minor' => 500]);
    $p = salePayload([[$this->s['milk'], 1]], ['payment_method' => 'debt', 'customer_id' => $this->s['customer']->id, 'created_offline' => true]);
    $r = $this->actingAs($this->s['cashier'], 'sanctum')->postJson('/api/v1/sales/batch', ['sales' => [$p]])->json('results.0');

    expect($r['status'])->toBe('created')->and($r['needs_review'])->toBeTrue();
});

it('validates the batch envelope', function () {
    $this->actingAs($this->s['cashier'], 'sanctum')->postJson('/api/v1/sales/batch', ['sales' => []])
        ->assertStatus(422)->assertJsonStructure(['message', 'errors' => ['sales']]);
});

it('lists only the cashier\'s own receipts, but all of them for the owner', function () {
    $other = cashier($this->s['shop']);
    $this->actingAs($this->s['cashier'], 'sanctum')->postJson('/api/v1/sales/batch', ['sales' => [salePayload([[$this->s['milk'], 1]])]]);
    $this->actingAs($other, 'sanctum')->postJson('/api/v1/sales/batch', ['sales' => [salePayload([[$this->s['milk'], 1]])]]);

    expect($this->actingAs($this->s['cashier'], 'sanctum')->getJson('/api/v1/sales')->json('data'))->toHaveCount(1)
        ->and($this->actingAs($this->s['owner'], 'sanctum')->getJson('/api/v1/sales?date='.now('Asia/Gaza')->toDateString())->json('data'))->toHaveCount(2);

    $foreign = Sale::where('cashier_id', $other->id)->first();
    $this->actingAs($this->s['cashier'], 'sanctum')->getJson("/api/v1/sales/{$foreign->id}")->assertForbidden();
    $this->actingAs($this->s['owner'], 'sanctum')->getJson("/api/v1/sales/{$foreign->id}")->assertOk()
        ->assertJsonMissingPath('data.cost_minor')->assertJsonPath('data.items.0.name', 'حليب');
});

it('forbids reading another shop\'s receipt', function () {
    $other = store();
    $this->actingAs($other['cashier'], 'sanctum')->postJson('/api/v1/sales/batch', ['sales' => [salePayload([[$other['milk'], 1]])]]);
    $this->actingAs($this->s['owner'], 'sanctum')->getJson('/api/v1/sales/'.Sale::first()->id)->assertForbidden();
});

it('links a credit sale to a customer created offline in the same sync', function () {
    $this->actingAs($this->s['cashier'], 'sanctum');
    $cu = (string) Str::uuid();
    $this->postJson('/api/v1/customers', ['name' => 'زبون جديد', 'client_uuid' => $cu])->assertCreated();
    $r = $this->postJson('/api/v1/sales/batch', ['sales' => [
        salePayload([[$this->s['milk'], 1]], ['payment_method' => 'debt', 'customer_client_uuid' => $cu]),
    ]])->json('results.0');

    expect($r['status'])->toBe('created')
        ->and(LedgerEntry::where('sale_id', $r['id'])->first()->customer->client_uuid)->toBe($cu);
});
