<?php

use App\Models\SearchLog;

beforeEach(function () {
    $this->n = network();
    receive($this->n['pharmA'], $this->n['panadolish'], 12);      // A: available
    receive($this->n['pharmB'], $this->n['panadolish'], 3);       // B: limited
    receive($this->n['ownerC'], $this->n['panadolish'], 50);      // hidden pharmacy
});

it('searches by brand name, active ingredient and barcode without login', function () {
    $this->getJson('/api/v1/medicines/search?q=سيفاليكس')->assertOk()->assertJsonPath('data.0.name_ar', fn ($v) => str_contains($v, 'سيفاليكس'));
    $this->getJson('/api/v1/medicines/search?q=Paracetamol')->assertOk()->assertJsonCount(4, 'data');
    $this->getJson('/api/v1/medicines/search?q=2000000000017')->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.pharmacies_count', 2); // A + B, never the hidden one
});

it('logs searches that find nothing for the unmet-demand report', function () {
    $this->getJson('/api/v1/medicines/search?q=غير موجود&district=حي الندى')->assertOk()->assertJsonCount(0, 'data');
    expect(SearchLog::sole())->query->toBe('غير موجود')->found->toBeFalse();
});

it('shows availability as an indicator only, nearest first, never hidden pharmacies', function () {
    $res = $this->getJson("/api/v1/medicines/{$this->n['panadolish']->id}/availability?lat=31.5205&lng=34.4448&radius=10")->assertOk();

    expect(collect($res->json('data'))->pluck('id')->all())->toBe([$this->n['a']->id, $this->n['b']->id])
        ->and($res->json('data.0.availability'))->toBe('available')
        ->and($res->json('data.1.availability'))->toBe('limited')
        ->and($res->json('data.0'))->not->toHaveKeys(['quantity', 'qty', 'purchase_price_minor', 'sale_price_minor', 'stock'])
        ->and($res->json('data.0.distance_km'))->toBeLessThan($res->json('data.1.distance_km'));
    $raw = $res->getContent();
    expect($raw)->not->toContain('"quantity"')->not->toContain('صيدلية ج المخفية');
    expect(SearchLog::sole()->found)->toBeTrue();
});

it('filters by radius and logs a miss when nothing is near', function () {
    $this->getJson("/api/v1/medicines/{$this->n['panadolish']->id}/availability?lat=31.30&lng=34.25&radius=2")->assertOk()->assertJsonCount(0, 'data')->assertJsonPath('found', false);
    expect(SearchLog::sole()->found)->toBeFalse();
});

it('validates coordinates', function () {
    $this->getJson("/api/v1/medicines/{$this->n['panadolish']->id}/availability?lat=200&lng=34")->assertStatus(422);
    $this->getJson("/api/v1/medicines/{$this->n['panadolish']->id}/availability?lat=31")->assertStatus(422);
});

it('returns alternatives with the same ingredient and strength', function () {
    $res = $this->getJson("/api/v1/medicines/{$this->n['panadolish']->id}/alternatives")->assertOk();
    expect(collect($res->json('data'))->pluck('id')->all())->toBe([$this->n['generic']->id, $this->n['syrup']->id])
        ->and($res->json('data.0.same_form'))->toBeTrue();
});

it('excludes expired stock from public availability', function () {
    expiredBatch($this->n['a'], $this->n['amox'], 40);
    $this->getJson("/api/v1/medicines/{$this->n['amox']->id}/availability")->assertOk()->assertJsonCount(0, 'data');
});
