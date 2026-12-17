<?php

use App\Actions\Ledger\RecordAdjustment;
use App\Models\Customer;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

beforeEach(fn () => $this->s = store());

it('lists customers with balances derived from the ledger', function () {
    app(RecordAdjustment::class)->handle($this->s['customer'], $this->s['owner'], 4500, 'دفتر');
    $res = $this->actingAs($this->s['cashier'], 'sanctum')->getJson('/api/v1/customers')->assertOk();

    expect($res->json('data.0.balance_minor'))->toBe(4500)
        ->and($res->json('data.0.available_credit_minor'))->toBe(5500)
        ->and($res->json('data.0.statement_url'))->toContain('/s/')
        ->and($res->json('data.0.whatsapp_url'))->toStartWith('https://wa.me/970')
        ->and($res->json('server_time'))->toBeString();
});

it('filters customers in debt and by search', function () {
    customer($this->s['shop'], ['name' => 'سامي الخطيب']);
    app(RecordAdjustment::class)->handle($this->s['customer'], $this->s['owner'], 100, 'x');
    $this->actingAs($this->s['cashier'], 'sanctum');
    expect($this->getJson('/api/v1/customers?in_debt=1')->json('data'))->toHaveCount(1)
        ->and($this->getJson('/api/v1/customers?search='.urlencode('سامي'))->json('data.0.name'))->toBe('سامي الخطيب');
});

it('returns customers whose ledger changed since the last sync', function () {
    $quiet = customer($this->s['shop']);
    Carbon::setTestNow(now()->addMinutes(10));
    $since = now()->subSecond()->toIso8601String();
    app(RecordAdjustment::class)->handle($this->s['customer'], $this->s['owner'], 300, 'x');

    $ids = collect($this->actingAs($this->s['cashier'], 'sanctum')->getJson('/api/v1/customers?since='.urlencode($since))->json('data'))->pluck('id');
    expect($ids->all())->toBe([$this->s['customer']->id]);
    Carbon::setTestNow();
});

it('creates a customer idempotently; a cashier cannot choose the credit limit', function () {
    $uuid = (string) Str::uuid();
    $this->actingAs($this->s['cashier'], 'sanctum');
    $a = $this->postJson('/api/v1/customers', ['name' => 'جديد', 'phone' => '0591234567', 'client_uuid' => $uuid, 'credit_limit_minor' => 9_999_999])->assertCreated();
    $this->postJson('/api/v1/customers', ['name' => 'جديد', 'client_uuid' => $uuid])->assertOk()->assertJsonPath('data.id', $a->json('data.id'));

    expect($a->json('data.credit_limit_minor'))->toBe(config('dukkani.default_credit_limit_minor'))
        ->and(Customer::where('client_uuid', $uuid)->count())->toBe(1);
    $this->postJson('/api/v1/customers', ['name' => 'x', 'phone' => '123'])->assertStatus(422)->assertJsonStructure(['errors' => ['phone']]);
});

it('records a payment and returns the new balance; repeats are idempotent', function () {
    app(RecordAdjustment::class)->handle($this->s['customer'], $this->s['owner'], 5000, 'x');
    $uuid = (string) Str::uuid();
    $this->actingAs($this->s['cashier'], 'sanctum');
    $this->postJson("/api/v1/customers/{$this->s['customer']->id}/payments", ['amount_minor' => 2000, 'client_uuid' => $uuid])
        ->assertCreated()->assertJsonPath('balance_minor', 3000)->assertJsonPath('entry.type', 'payment');
    $this->postJson("/api/v1/customers/{$this->s['customer']->id}/payments", ['amount_minor' => 2000, 'client_uuid' => $uuid])
        ->assertOk()->assertJsonPath('duplicate', true)->assertJsonPath('balance_minor', 3000);
    $this->postJson("/api/v1/customers/{$this->s['customer']->id}/payments", ['amount_minor' => 0])->assertStatus(422);
});

it('returns the statement with running balances, newest first', function () {
    app(RecordAdjustment::class)->handle($this->s['customer'], $this->s['owner'], 5000, 'x');
    $this->actingAs($this->s['cashier'], 'sanctum')->postJson("/api/v1/customers/{$this->s['customer']->id}/payments", ['amount_minor' => 1500]);

    $res = $this->getJson("/api/v1/customers/{$this->s['customer']->id}/statement")->assertOk();
    expect($res->json('balance_minor'))->toBe(3500)
        ->and($res->json('entries.0.type'))->toBe('payment')
        ->and($res->json('entries.0.balance_after_minor'))->toBe(3500)
        ->and($res->json('entries.1.balance_after_minor'))->toBe(5000);
});

it('forbids another shop\'s customer', function () {
    $other = store();
    $this->actingAs($this->s['cashier'], 'sanctum');
    $this->getJson("/api/v1/customers/{$other['customer']->id}")->assertForbidden();
    $this->getJson("/api/v1/customers/{$other['customer']->id}/statement")->assertForbidden();
    $this->postJson("/api/v1/customers/{$other['customer']->id}/payments", ['amount_minor' => 100])->assertForbidden();
});
