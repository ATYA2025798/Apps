<?php

use App\Models\ExchangeRate;
use Illuminate\Support\Carbon;

beforeEach(fn () => $this->s = store());

it('downloads the full catalogue with categories and today\'s USD rate', function () {
    ExchangeRate::create(['shop_id' => $this->s['shop']->id, 'date' => now('Asia/Gaza')->subDay()->toDateString(), 'currency' => 'USD', 'rate' => '3.61']);
    $res = $this->actingAs($this->s['cashier'], 'sanctum')->getJson('/api/v1/sync/catalog')->assertOk();

    expect($res->json('full'))->toBeTrue()
        ->and($res->json('products'))->toHaveCount(3)
        ->and($res->json('exchange_rate.rate'))->toBe('3.61')
        ->and($res->json('server_time'))->toBeString();
});

it('hides purchase cost from cashiers and shows it to the owner', function () {
    $cash = $this->actingAs($this->s['cashier'], 'sanctum')->getJson('/api/v1/sync/catalog')->json('products.0');
    expect($cash)->not->toHaveKey('cost_minor');
    $own = $this->actingAs($this->s['owner'], 'sanctum')->getJson('/api/v1/sync/catalog')->json('products.0');
    expect($own)->toHaveKey('cost_minor');
});

it('returns only what changed since the last sync, deleted products included', function () {
    Carbon::setTestNow(now()->addMinutes(5));
    $since = now()->subSecond()->toIso8601String();
    $this->s['milk']->update(['price_minor' => 700]);
    $this->s['soap']->delete();

    $res = $this->actingAs($this->s['cashier'], 'sanctum')->getJson('/api/v1/sync/catalog?since='.urlencode($since))->assertOk();
    $products = collect($res->json('products'))->keyBy('id');
    expect($res->json('full'))->toBeFalse()
        ->and($products)->toHaveCount(2)
        ->and($products[$this->s['milk']->id]['price_minor'])->toBe(700)
        ->and($products[$this->s['soap']->id]['deleted'])->toBeTrue();
    Carbon::setTestNow();
});

it('never leaks another shop\'s products', function () {
    $other = store();
    $ids = collect($this->actingAs($this->s['cashier'], 'sanctum')->getJson('/api/v1/sync/catalog')->json('products'))->pluck('id');
    expect($ids)->not->toContain($other['milk']->id);
});
