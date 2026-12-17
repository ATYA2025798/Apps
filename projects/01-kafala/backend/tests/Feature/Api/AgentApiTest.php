<?php

use App\Enums\Role;
use App\Models\Delivery;
use App\Models\Video;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

function openSession($test, ?string $uuid = null): string
{
    $uuid ??= (string) Str::uuid();
    $test->postJson('/api/v1/agent/sessions', ['client_uuid' => $uuid, 'date' => now()->toDateString(), 'region' => 'غزة - الرمال'])->assertSuccessful();

    return $uuid;
}

function deliveryPayload(array $s, string $session, array $extra = []): array
{
    return $extra + ['client_uuid' => (string) Str::uuid(), 'session_uuid' => $session, 'payment_id' => $s['payment']->id,
        'delivered_at' => now()->toIso8601String(), 'signature_png' => signaturePng(), 'lat' => 31.52, 'lng' => 34.45];
}

it('lists due deliveries of the month for the agent', function () {
    $s = kafalaScenario();
    Sanctum::actingAs($s['agent']);
    $this->getJson('/api/v1/agent/due-deliveries?month='.$s['month'])->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.payment_id', $s['payment']->id)
        ->assertJsonPath('data.0.amount_ils_minor', 18500)
        ->assertJsonPath('meta.month', $s['month']);
});

it('validates the month parameter', function () {
    Sanctum::actingAs(agent());
    $this->getJson('/api/v1/agent/due-deliveries?month=2026-1')->assertStatus(422);
});

it('opens sessions idempotently', function () {
    $s = kafalaScenario();
    Sanctum::actingAs($s['agent']);
    $uuid = (string) Str::uuid();
    $body = ['client_uuid' => $uuid, 'date' => now()->toDateString(), 'region' => 'رفح'];
    $this->postJson('/api/v1/agent/sessions', $body)->assertCreated();
    $this->postJson('/api/v1/agent/sessions', $body)->assertOk()->assertJsonPath('data.client_uuid', $uuid);
});

it('records a delivery (201) and returns the same record on retry (200)', function () {
    $s = kafalaScenario();
    Sanctum::actingAs($s['agent']);
    $payload = deliveryPayload($s, openSession($this));

    $first = $this->postJson('/api/v1/agent/deliveries', $payload)->assertCreated()->assertJsonPath('data.status', 'pending_upload');
    $this->postJson('/api/v1/agent/deliveries', $payload)->assertOk()->assertJsonPath('data.id', $first->json('data.id'));
    expect(Delivery::count())->toBe(1);
});

it('validates the delivery payload', function () {
    Sanctum::actingAs(agent());
    $this->postJson('/api/v1/agent/deliveries', ['client_uuid' => 'x'])->assertStatus(422)
        ->assertJsonValidationErrors(['client_uuid', 'session_uuid', 'payment_id', 'delivered_at', 'signature_png']);
});

it('returns 422 when recording the same payment twice with different uuids', function () {
    $s = kafalaScenario();
    Sanctum::actingAs($s['agent']);
    $session = openSession($this);
    $this->postJson('/api/v1/agent/deliveries', deliveryPayload($s, $session))->assertCreated();
    $this->postJson('/api/v1/agent/deliveries', deliveryPayload($s, $session))->assertStatus(422)->assertJsonPath('errors.payment_id.0', __('kafala.errors.already_delivered'));
});

it('attaches a finished upload to the delivery', function () {
    $s = kafalaScenario();
    Sanctum::actingAs($s['agent']);
    $payload = deliveryPayload($s, openSession($this));
    $this->postJson('/api/v1/agent/deliveries', $payload)->assertCreated();
    $video = Video::create(['upload_id' => (string) Str::uuid(), 'uploaded_by' => $s['agent']->id, 'upload_length' => 5, 'upload_offset' => 5, 'path' => 'videos/a.mp4', 'processing_status' => 'ready']);

    $this->patchJson("/api/v1/agent/deliveries/{$payload['client_uuid']}/video", ['upload_id' => $video->upload_id])
        ->assertOk()->assertJsonPath('data.status', 'uploaded')->assertJsonPath('data.video.upload_id', $video->upload_id);
});

it('refuses to attach an incomplete or foreign upload', function () {
    $s = kafalaScenario();
    Sanctum::actingAs($s['agent']);
    $payload = deliveryPayload($s, openSession($this));
    $this->postJson('/api/v1/agent/deliveries', $payload)->assertCreated();
    $partial = Video::create(['upload_id' => (string) Str::uuid(), 'uploaded_by' => $s['agent']->id, 'upload_length' => 50, 'upload_offset' => 10]);
    $foreign = Video::create(['upload_id' => (string) Str::uuid(), 'uploaded_by' => agent()->id, 'upload_length' => 5, 'upload_offset' => 5]);

    $this->patchJson("/api/v1/agent/deliveries/{$payload['client_uuid']}/video", ['upload_id' => $partial->upload_id])->assertStatus(422);
    $this->patchJson("/api/v1/agent/deliveries/{$payload['client_uuid']}/video", ['upload_id' => $foreign->upload_id])->assertStatus(422);
});

it("forbids attaching video to another agent's delivery", function () {
    $s = kafalaScenario();
    $d = recordDelivery($s, withVideo: false);
    Sanctum::actingAs(agent());
    $this->patchJson("/api/v1/agent/deliveries/{$d->client_uuid}/video", ['upload_id' => (string) Str::uuid()])->assertForbidden();
});

it('posts an orphan update idempotently', function () {
    $s = kafalaScenario();
    Sanctum::actingAs($s['agent']);
    $body = ['client_uuid' => (string) Str::uuid(), 'type' => 'academic', 'body' => 'نجح بتفوق في امتحانات الفصل.'];
    $this->postJson("/api/v1/agent/orphans/{$s['orphan']->id}/updates", $body)->assertCreated();
    $this->postJson("/api/v1/agent/orphans/{$s['orphan']->id}/updates", $body)->assertOk();
    $this->postJson("/api/v1/agent/orphans/{$s['orphan']->id}/updates", ['type' => 'x'])->assertStatus(422);
    expect($s['orphan']->updates()->count())->toBe(1);
});

it('lists own deliveries with updated_since for sync', function () {
    $s = kafalaScenario();
    recordDelivery($s);
    Sanctum::actingAs($s['agent']);
    $this->getJson('/api/v1/agent/deliveries')->assertOk()->assertJsonCount(1, 'data')->assertJsonStructure(['data', 'links', 'meta']);
    $this->getJson('/api/v1/agent/deliveries?updated_since='.urlencode(now()->addMinute()->toIso8601String()))->assertOk()->assertJsonCount(0, 'data');
});

it('returns sync changes with server_time and due payments', function () {
    $s = kafalaScenario();
    Sanctum::actingAs($s['agent']);
    $res = $this->getJson('/api/v1/sync/changes')->assertOk()
        ->assertJsonStructure(['server_time', 'orphans', 'sessions', 'deliveries', 'due_payments']);
    expect($res->json('orphans'))->toHaveCount(1)->and($res->json('due_payments.0.payment_id'))->toBe($s['payment']->id);

    $later = $this->getJson('/api/v1/sync/changes?since='.urlencode($res->json('server_time')))->assertOk();
    expect($later->json('orphans'))->toHaveCount(0);
});

it('blocks sponsors and staff from agent endpoints', function (Role $role) {
    Sanctum::actingAs(userWithRole($role));
    $this->getJson('/api/v1/agent/due-deliveries')->assertForbidden();
    $this->getJson('/api/v1/sync/changes')->assertForbidden();
})->with([Role::Sponsor, Role::Officer]);
