<?php

use App\Actions\Assessments\ReviewAssessment;
use App\Models\Assessment;
use App\Models\Building;
use App\Models\CaseFile;
use App\Models\HousingUnit;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->w = imar();
    Sanctum::actingAs($this->w['engineer'], ['engineer']);
});

it('lists only my areas', function () {
    $this->getJson('/api/v1/field/areas')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.code', 'NOR');
});

it('lists buildings of my areas with their units, incrementally', function () {
    $mine = building($this->w['north']);
    building($this->w['south']);
    submitAssessment($this->w['engineer'], $mine);

    $r = $this->getJson('/api/v1/field/buildings')->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $mine->id)->assertJsonPath('data.0.units.0.assessment.status', 'submitted')
        ->assertJsonPath('data.0.units.0.owner_national_id_masked', fn ($v) => str_starts_with($v, '•'));
    expect($r->json('data.0.units.0'))->not->toHaveKey('owner_national_id');

    $this->getJson('/api/v1/field/buildings?updated_since='.urlencode(now()->addMinute()->toIso8601String()))->assertOk()->assertJsonCount(0, 'data');
    $this->getJson('/api/v1/field/buildings?area_id='.$this->w['south']->id)->assertOk()->assertJsonCount(0, 'data');
});

it('adds a building with GPS idempotently, only in my areas, with a generated code', function () {
    $body = ['client_uuid' => (string) Str::uuid(), 'area_id' => $this->w['north']->id, 'lat' => 31.521, 'lng' => 34.441, 'landmark' => 'قرب المدرسة', 'floors_count' => 4];
    $this->postJson('/api/v1/field/buildings', $body)->assertCreated()->assertJsonPath('data.code', 'NOR-0001');
    $this->postJson('/api/v1/field/buildings', $body)->assertOk()->assertJsonPath('data.code', 'NOR-0001');
    expect(Building::query()->count())->toBe(1);

    $this->postJson('/api/v1/field/buildings', ['client_uuid' => (string) Str::uuid(), 'area_id' => $this->w['south']->id, 'lat' => 31.4, 'lng' => 34.3])
        ->assertStatus(422)->assertJsonValidationErrors('area_id');
    $this->postJson('/api/v1/field/buildings', ['client_uuid' => 'x', 'area_id' => $this->w['north']->id, 'lat' => 99, 'lng' => 34.3])
        ->assertStatus(422)->assertJsonValidationErrors(['client_uuid', 'lat']);
});

it('serves the BOQ catalogue incrementally, including deactivated items', function () {
    $this->getJson('/api/v1/boq-items')->assertOk()->assertJsonCount(3, 'data');
    $this->travel(5)->minutes();
    $this->w['window']->update(['is_active' => false]);
    $this->getJson('/api/v1/boq-items?updated_since='.urlencode(now()->subMinute()->toIso8601String()))
        ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.is_active', false);
});

it('syncs a batch: per-item results, idempotent re-send, duplicate flags returned', function () {
    $b1 = building($this->w['north'], ['lat' => 31.52, 'lng' => 34.44]);
    $b2 = building($this->w['north'], ['lat' => 31.52005, 'lng' => 34.44]); // ~5.6 m
    $one = assessmentPayload($b1, [], ['floor' => 1, 'unit_number' => '3']);
    $two = assessmentPayload($b2, [], ['floor' => 1, 'unit_number' => '3']);
    $bad = assessmentPayload($b1, ['damage_level' => 'catastrophic']);

    $r = $this->postJson('/api/v1/field/assessments/batch', ['assessments' => [$one, $two, $bad]])->assertOk();
    expect($r->json('results.0.status'))->toBe('created')
        ->and($r->json('results.0.file_number'))->toStartWith('IM-')
        ->and($r->json('results.0.assessment.estimated_cost'))->toBe(50500)
        ->and($r->json('results.1.status'))->toBe('created')
        ->and($r->json('results.1.duplicate_flags.0.reason'))->toBe('distance')
        ->and($r->json('results.2.status'))->toBe('error')
        ->and($r->json('results.2.errors'))->toHaveKey('damage_level');

    // the outbox retries after a timeout: nothing is created twice
    $again = $this->postJson('/api/v1/field/assessments/batch', ['assessments' => [$one, $two]])->assertOk();
    expect($again->json('results.0.status'))->toBe('unchanged')->and($again->json('results.1.status'))->toBe('unchanged')
        ->and(Assessment::query()->count())->toBe(2)->and(HousingUnit::query()->count())->toBe(2)->and(CaseFile::query()->count())->toBe(2);
});

it('reports business-rule errors per item without failing the batch', function () {
    $south = assessmentPayload(building($this->w['south']));
    $ok = assessmentPayload(building($this->w['north']));
    $r = $this->postJson('/api/v1/field/assessments/batch', ['assessments' => [$south, $ok]])->assertOk();
    expect($r->json('results.0.status'))->toBe('error')->and($r->json('results.0.errors'))->toHaveKey('unit.building_id')
        ->and($r->json('results.1.status'))->toBe('created');
    $this->postJson('/api/v1/field/assessments/batch', ['assessments' => []])->assertStatus(422);
});

it('accepts a unit whose building was created offline in the same sync (building_client_uuid)', function () {
    $uuid = (string) Str::uuid();
    $this->postJson('/api/v1/field/buildings', ['client_uuid' => $uuid, 'area_id' => $this->w['north']->id, 'lat' => 31.521, 'lng' => 34.441])->assertCreated();
    $p = assessmentPayload(building($this->w['north']));
    unset($p['unit']['building_id']);
    $p['unit']['building_client_uuid'] = $uuid;
    $r = $this->postJson('/api/v1/field/assessments/batch', ['assessments' => [$p]])->assertOk();
    expect($r->json('results.0.status'))->toBe('created')
        ->and(HousingUnit::query()->sole()->building->client_uuid)->toBe($uuid);
});

it('lists what a reviewer returned to me, and my assessments by status', function () {
    $a = submitAssessment($this->w['engineer'], building($this->w['north']));
    submitAssessment($this->w['engineer'], building($this->w['north']));
    app(ReviewAssessment::class)->return($a, $this->w['reviewer'], 'أعد قياس المساحة');
    submitAssessment($this->w['engineerSouth'], building($this->w['south']));

    $this->getJson('/api/v1/field/assessments/returned')->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.client_uuid', $a->client_uuid)->assertJsonPath('data.0.review_note', 'أعد قياس المساحة')
        ->assertJsonPath('data.0.version', 2)->assertJsonPath('data.0.unit.id', $a->housing_unit_id);
    $this->getJson('/api/v1/field/assessments')->assertOk()->assertJsonCount(2, 'data');
    $this->getJson('/api/v1/field/assessments?status=submitted')->assertOk()->assertJsonCount(1, 'data');
});
