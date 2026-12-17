<?php

/*
 * Spec §8 acceptance criteria — one test (or more) per criterion, named after it.
 */

use App\Actions\Assessments\ReviewAssessment;
use App\Actions\Cases\AdvanceCase;
use App\Actions\Cases\AllocateFunds;
use App\Actions\Duplicates\ResolveDuplicate;
use App\Enums\AssessmentStatus;
use App\Enums\CaseStage;
use App\Exceptions\BusinessRuleException;
use App\Models\Assessment;
use App\Models\AssessmentPhoto;
use App\Models\CaseFile;
use App\Models\DuplicateFlag;
use App\Queries\Reports;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

beforeEach(fn () => $this->w = imar());

it('AC1: a full assessment with 5 photos created offline syncs later idempotently, and photos resume after a cut', function () {
    Storage::fake('local');
    Sanctum::actingAs($this->w['engineer'], ['engineer']);
    // Built offline on the phone: a new building (client uuid) + the assessment referencing it.
    $buildingUuid = (string) Str::uuid();
    $building = ['client_uuid' => $buildingUuid, 'area_id' => $this->w['north']->id, 'lat' => 31.521, 'lng' => 34.441, 'floors_count' => 3];
    $item = assessmentPayload(building($this->w['north'], ['lat' => 31.6, 'lng' => 34.6]));
    unset($item['unit']['building_id']);
    $item['unit']['building_client_uuid'] = $buildingUuid;
    $item['captured_at'] = now()->subDays(2)->toIso8601String(); // captured two days ago without a connection

    // Sync: building, then texts, then photos (each retried as the outbox would).
    $this->postJson('/api/v1/field/buildings', $building)->assertCreated();
    $this->postJson('/api/v1/field/buildings', $building)->assertOk();
    $first = $this->postJson('/api/v1/field/assessments/batch', ['assessments' => [$item]])->assertOk();
    $retry = $this->postJson('/api/v1/field/assessments/batch', ['assessments' => [$item]])->assertOk();
    expect($first->json('results.0.status'))->toBe('created')->and($retry->json('results.0.status'))->toBe('unchanged')
        ->and($retry->json('results.0.id'))->toBe($first->json('results.0.id'))
        ->and(Assessment::query()->count())->toBe(1)->and(CaseFile::query()->count())->toBe(1);

    $photos = [];
    foreach (range(1, 5) as $i) {
        $photos[] = ['uuid' => (string) Str::uuid(), 'bytes' => substr(str_repeat(hash('sha512', "photo $i"), 2000), 0, 90_000 + $i * 1000)];
    }
    $send = fn (array $p, int $offset, int $len) => $this->post('/api/v1/field/assessments/'.$item['client_uuid'].'/photos', [
        'photo_uuid' => $p['uuid'], 'size' => strlen($p['bytes']), 'sha256' => hash('sha256', $p['bytes']), 'offset' => $offset,
        'chunk' => UploadedFile::fake()->createWithContent('c', substr($p['bytes'], $offset, $len)), 'lat' => 31.521, 'lng' => 34.441,
    ], ['Accept' => 'application/json']);

    foreach ($photos as $k => $p) {
        $size = strlen($p['bytes']);
        if ($k === 2) {
            // connection drops after the first chunk; the app asks where to resume and continues
            $send($p, 0, 40_000)->assertOk();
            $at = $this->getJson('/api/v1/field/assessments/'.$item['client_uuid'].'/photos/'.$p['uuid'])->json('received_bytes');
            expect($at)->toBe(40_000);
            $send($p, $at, $size - $at)->assertOk()->assertJson(['complete' => true]);
        } else {
            $send($p, 0, $size)->assertOk()->assertJson(['complete' => true]);
        }
    }
    $send($photos[0], 0, strlen($photos[0]['bytes']))->assertOk()->assertJson(['complete' => true]); // retry of a finished photo

    $a = Assessment::query()->sole();
    expect($a->photos()->whereNotNull('completed_at')->count())->toBe(5)
        ->and(AssessmentPhoto::query()->count())->toBe(5)
        ->and($a->status)->toBe(AssessmentStatus::Submitted)
        ->and($a->captured_at->toDateString())->toBe(now()->subDays(2)->toDateString());
    foreach ($photos as $p) {
        expect(Storage::disk('local')->get(AssessmentPhoto::query()->where('client_uuid', $p['uuid'])->value('path')))->toBe($p['bytes']);
    }
});

it('AC2: two units within 15 m, or with the same owner ID, raise a duplicate flag that blocks approval until resolved', function () {
    $b1 = building($this->w['north'], ['lat' => 31.52, 'lng' => 34.44]);
    $b2 = building($this->w['north'], ['lat' => 31.52009, 'lng' => 34.44]); // ~10 m
    $near1 = submitAssessment($this->w['engineer'], $b1, [], ['floor' => 2, 'unit_number' => '4']);
    submitAssessment($this->w['engineer'], $b2, [], ['floor' => 2, 'unit_number' => '4']);
    $id1 = submitAssessment($this->w['engineer'], building($this->w['north'], ['lat' => 31.53, 'lng' => 34.45]), [], ['owner_national_id' => '005550001']);
    submitAssessment($this->w['engineerSouth'], building($this->w['south'], ['lat' => 31.44, 'lng' => 34.38]), [], ['owner_national_id' => '005550001']);

    expect(DuplicateFlag::query()->open()->pluck('reason')->map->value->sort()->values()->all())->toBe(['distance', 'owner_id']);
    foreach ([$near1, $id1] as $a) {
        expect(fn () => app(ReviewAssessment::class)->approve($a, $this->w['admin']))->toThrow(BusinessRuleException::class);
    }
    foreach (DuplicateFlag::query()->get() as $f) {
        app(ResolveDuplicate::class)->dismiss($f, $this->w['admin'], 'تحقق ميداني');
    }
    expect(app(ReviewAssessment::class)->approve($near1->fresh(), $this->w['admin'])->status)->toBe(AssessmentStatus::Approved)
        ->and(app(ReviewAssessment::class)->approve($id1->fresh(), $this->w['admin'])->status)->toBe(AssessmentStatus::Approved);
});

it('AC3: the estimated cost equals the sum of the items', function () {
    $a = submitAssessment($this->w['engineer'], building($this->w['north']), [
        'items' => [['code' => 'MS-01', 'quantity' => 12.75], ['code' => 'DW-03', 'quantity' => 3], ['code' => 'MS-01', 'quantity' => 0.25]],
    ]);
    $sum = $a->items->sum(fn ($i) => $i->total);
    expect($a->estimated_cost)->toBe($sum)->toBe(13 * 2800 + 3 * 9000)
        ->and($a->unit->case->estimated_cost)->toBe($sum);
});

it('AC4: stages are never skipped and every move is logged with the right role', function () {
    $a = submitAssessment($this->w['engineer'], building($this->w['north']));
    $case = $a->unit->case;
    $advance = app(AdvanceCase::class);
    expect(fn () => $advance->handle($case, CaseStage::Approved, $this->w['admin']))->toThrow(BusinessRuleException::class);

    app(ReviewAssessment::class)->approve($a, $this->w['reviewer']);
    $case = $advance->handle($case->fresh(), CaseStage::Approved, $this->w['reviewer']);
    expect(fn () => $advance->handle($case, CaseStage::InProgress, $this->w['partnerUser']))->toThrow(BusinessRuleException::class);
    app(AllocateFunds::class)->handle($case, $this->w['partner'], 50500, $this->w['admin']);
    $case = $advance->handle($case->fresh(), CaseStage::InProgress, $this->w['partnerUser']);
    expect(fn () => $advance->handle($case, CaseStage::HandedOver, $this->w['otherPartnerUser']))->toThrow(BusinessRuleException::class);
    $case = $advance->handle($case, CaseStage::HandedOver, $this->w['partnerUser']);

    $log = $case->events()->with('user')->get();
    expect($log->map(fn ($e) => [$e->from_stage?->value, $e->to_stage->value])->all())->toBe([
        [null, 'surveyed'], ['surveyed', 'verified'], ['verified', 'approved'], ['approved', 'funded'], ['funded', 'in_progress'], ['in_progress', 'handed_over'],
    ])->and($log->map(fn ($e) => $e->user_id)->all())->toBe([
        $this->w['engineer']->id, $this->w['reviewer']->id, $this->w['reviewer']->id, $this->w['admin']->id, $this->w['partnerUser']->id, $this->w['partnerUser']->id,
    ]);
});

it('AC5: an engineer sees only his areas, a partner only its cases, an owner only his file', function () {
    $mine = submitAssessment($this->w['engineer'], building($this->w['north']));
    $theirs = submitAssessment($this->w['engineerSouth'], building($this->w['south']));
    app(ReviewAssessment::class)->approve($theirs, $this->w['reviewerSouth']);
    $funded = app(AdvanceCase::class)->handle($theirs->unit->case->fresh(), CaseStage::Approved, $this->w['reviewerSouth']);
    app(AllocateFunds::class)->handle($funded, $this->w['partner'], 1000, $this->w['admin']);

    $this->actingAs($this->w['partnerUser'])->get('/admin/cases/'.$funded->id)->assertOk();
    $this->actingAs($this->w['partnerUser'])->get('/admin/cases/'.$mine->unit->case->id)->assertNotFound();
    $this->actingAs($this->w['otherPartnerUser'])->get('/admin/cases/'.$funded->id)->assertNotFound();

    Sanctum::actingAs($this->w['engineer'], ['engineer']);
    $this->getJson('/api/v1/field/buildings')->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $mine->unit->building_id);
    $this->getJson('/api/v1/field/areas')->assertJsonCount(1, 'data');
    $this->getJson('/api/v1/field/assessments')->assertJsonCount(1, 'data');
    $this->getJson('/api/v1/field/assessments/'.$theirs->client_uuid.'/photos/'.Str::uuid())->assertNotFound();

    Sanctum::actingAs($mine->unit->case, ['owner']);
    $this->getJson('/api/v1/owner/case')->assertOk()->assertJsonPath('data.file_number', $mine->unit->case->file_number)
        ->assertJsonMissing(['file_number' => $funded->file_number]);
});

it('AC6: the export hides ID numbers and phone numbers', function () {
    submitAssessment($this->w['engineer'], building($this->w['north']), [], ['owner_national_id' => '004440004', 'owner_phone' => '0597654321']);
    $csv = $this->actingAs($this->w['admin'])->get('/exports/cases.csv')->streamedContent();
    $partnerCsv = $this->actingAs($this->w['admin'])->get('/exports/cases.csv?partner_id='.$this->w['partner']->id)->streamedContent();

    foreach ([$csv, $partnerCsv] as $out) {
        expect($out)->not->toContain('4440004')->not->toContain('0597654321');
    }
    expect(Reports::exportHeader())->not->toContain('owner_phone')->not->toContain('owner_national_id');
});
