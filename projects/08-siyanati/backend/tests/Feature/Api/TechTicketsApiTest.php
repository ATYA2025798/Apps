<?php

use App\Actions\Tickets\ChangeStatus;
use App\Enums\TicketStatus as S;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->s = shop();
    $this->mine = intake(['technician_id' => $this->s['tech']->id, 'priority' => 'normal']);
    $this->urgent = intake(['technician_id' => $this->s['tech']->id, 'priority' => 'urgent']);
    $this->other = intake(['technician_id' => $this->s['tech2']->id]);
    Sanctum::actingAs($this->s['tech']);
});

it('lists only my open tickets, most urgent first', function () {
    $r = $this->getJson('/api/v1/tech/tickets')->assertOk();
    expect(collect($r->json('data'))->pluck('number')->all())->toBe([$this->urgent->number, $this->mine->number])
        ->and($r->json('data.0'))->toHaveKeys(['status', 'priority', 'device', 'has_lock_code', 'is_overdue', 'under_warranty'])
        ->and($r->json('meta.total'))->toBe(2);
});

it('supports updated_since for incremental refresh', function () {
    $this->travel(2)->hours();
    $this->mine->touch();
    $r = $this->getJson('/api/v1/tech/tickets?updated_since='.urlencode(now()->subHour()->toIso8601String()))->assertOk();
    expect($r->json('data'))->toHaveCount(1)->and($r->json('data.0.id'))->toBe($this->mine->id);
});

it('shows my ticket in detail but not another technician\'s', function () {
    $this->getJson("/api/v1/tickets/{$this->mine->id}")->assertOk()
        ->assertJsonPath('data.number', $this->mine->number)
        ->assertJsonStructure(['data' => ['intake_check', 'accessories', 'photos', 'parts', 'events', 'allowed_next', 'quote', 'tracking_url']]);
    $this->getJson("/api/v1/tickets/{$this->other->id}")->assertForbidden();
    $this->getJson('/api/v1/tickets/999999')->assertNotFound();
});

it('opens a ticket from the receipt QR token', function () {
    $this->getJson('/api/v1/tickets/by-token/'.$this->mine->tracking_token)->assertOk()->assertJsonPath('data.id', $this->mine->id);
    $this->getJson('/api/v1/tickets/by-token/'.$this->other->tracking_token)->assertForbidden();
    $this->getJson('/api/v1/tickets/by-token/'.Str::random(32))->assertNotFound();
});

it('changes status through the state machine and lists only technician moves', function () {
    $this->getJson("/api/v1/tickets/{$this->mine->id}")
        ->assertJsonPath('data.allowed_next.*.value', ['diagnosing', 'cannot_repair']);

    $this->postJson("/api/v1/tickets/{$this->mine->id}/status", ['status' => 'diagnosing', 'note' => 'بدأت', 'is_public' => false])
        ->assertOk()->assertJsonPath('data.status.value', 'diagnosing')->assertJsonPath('whatsapp_url', null);

    $this->postJson("/api/v1/tickets/{$this->mine->id}/status", ['status' => 'ready'])
        ->assertStatus(422)->assertJsonStructure(['message', 'errors' => ['status']]);
    $this->postJson("/api/v1/tickets/{$this->mine->id}/status", ['status' => 'flying'])->assertStatus(422);
    $this->postJson("/api/v1/tickets/{$this->other->id}/status", ['status' => 'diagnosing'])->assertForbidden();
});

it('sends a quote and returns the WhatsApp link', function () {
    app(ChangeStatus::class)->handle($this->mine, S::Diagnosing, $this->s['tech']);
    $r = $this->postJson("/api/v1/tickets/{$this->mine->id}/quote", ['items' => [['description' => 'شاشة', 'qty' => 1, 'unit_price' => 20000]]])
        ->assertCreated()->assertJsonPath('data.status.value', 'waiting_approval')->assertJsonPath('data.quote.total', 20000);
    expect($r->json('whatsapp_url'))->toStartWith('https://wa.me/');

    $this->postJson("/api/v1/tickets/{$this->mine->id}/quote", ['items' => []])->assertStatus(422);
});

it('uploads before/after photos idempotently', function () {
    Storage::fake('local');
    $uuid = (string) Str::uuid();
    $payload = ['photo' => UploadedFile::fake()->image('a.jpg', 800, 600), 'stage' => 'after', 'client_uuid' => $uuid];

    $first = $this->postJson("/api/v1/tickets/{$this->mine->id}/photos", $payload)->assertCreated();
    $this->postJson("/api/v1/tickets/{$this->mine->id}/photos", ['photo' => UploadedFile::fake()->image('a.jpg'), 'stage' => 'after', 'client_uuid' => $uuid])
        ->assertOk()->assertJsonPath('data.id', $first->json('data.id'));
    expect($this->mine->photos()->count())->toBe(1);

    $this->get($first->json('data.url'))->assertOk();
    $this->get(route('photos.show', $first->json('data.id')))->assertForbidden(); // unsigned

    $this->postJson("/api/v1/tickets/{$this->mine->id}/photos", ['photo' => UploadedFile::fake()->create('x.pdf', 10), 'stage' => 'after'])->assertStatus(422);
    $this->postJson("/api/v1/tickets/{$this->mine->id}/photos", ['photo' => UploadedFile::fake()->image('a.jpg'), 'stage' => 'intake'])->assertStatus(422);
    $this->postJson("/api/v1/tickets/{$this->other->id}/photos", ['photo' => UploadedFile::fake()->image('a.jpg'), 'stage' => 'before'])->assertForbidden();
});

it('adds and removes parts, idempotent by client_uuid', function () {
    $p = part();
    $uuid = (string) Str::uuid();
    $a = $this->postJson("/api/v1/tickets/{$this->mine->id}/parts", ['part_id' => $p->id, 'quantity' => 2, 'client_uuid' => $uuid])->assertCreated();
    $this->postJson("/api/v1/tickets/{$this->mine->id}/parts", ['part_id' => $p->id, 'quantity' => 2, 'client_uuid' => $uuid])->assertOk();
    expect($p->fresh()->quantity)->toBe(3);

    $this->postJson("/api/v1/tickets/{$this->mine->id}/parts", ['part_id' => $p->id, 'quantity' => 9])->assertStatus(422);
    $this->postJson("/api/v1/tickets/{$this->mine->id}/parts", ['part_id' => 99999])->assertStatus(422);

    $this->deleteJson("/api/v1/tickets/{$this->other->id}/parts/{$a->json('data.id')}")->assertForbidden();
    $this->deleteJson("/api/v1/tickets/{$this->mine->id}/parts/{$a->json('data.id')}")->assertOk();
    expect($p->fresh()->quantity)->toBe(5);
});

it('searches spare parts with compatible models first and hides the cost price', function () {
    part(['name' => 'بطارية iPhone 11', 'compatible_models' => ['iPhone 11']]);
    part(['name' => 'شاشة Galaxy A14', 'compatible_models' => ['Galaxy A14']]);
    $r = $this->getJson('/api/v1/parts?model=iPhone 11')->assertOk();
    expect($r->json('data.0.name'))->toBe('بطارية iPhone 11')->and($r->json('data.0'))->not->toHaveKey('cost_price');
    expect($this->getJson('/api/v1/parts?search=Galaxy')->json('data'))->toHaveCount(1);
});
