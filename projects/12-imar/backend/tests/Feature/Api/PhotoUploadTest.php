<?php

use App\Models\AssessmentPhoto;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    Storage::fake('local');
    $this->w = imar();
    $this->a = submitAssessment($this->w['engineer'], building($this->w['north']));
    Sanctum::actingAs($this->w['engineer'], ['engineer']);
});

/** Fake JPEG bytes of a given size. */
function photoBytes(int $size, string $seed = 'x'): string
{
    return substr(str_repeat("\xFF\xD8\xFF".hash('sha256', $seed, true), (int) ceil($size / 35) + 1), 0, $size);
}

function sendChunk($test, string $assessmentUuid, string $photoUuid, string $all, int $offset, int $len)
{
    return $test->post('/api/v1/field/assessments/'.$assessmentUuid.'/photos', [
        'photo_uuid' => $photoUuid, 'size' => strlen($all), 'sha256' => hash('sha256', $all), 'offset' => $offset,
        'chunk' => UploadedFile::fake()->createWithContent('chunk.bin', substr($all, $offset, $len)),
        'lat' => 31.52, 'lng' => 34.44, 'captured_at' => now()->subHour()->toIso8601String(),
    ], ['Accept' => 'application/json']);
}

it('uploads a photo in chunks and completes it when the hash matches', function () {
    $bytes = photoBytes(300_000);
    $p = (string) Str::uuid();
    sendChunk($this, $this->a->client_uuid, $p, $bytes, 0, 131_072)->assertOk()->assertJson(['received_bytes' => 131_072, 'complete' => false]);
    sendChunk($this, $this->a->client_uuid, $p, $bytes, 131_072, 131_072)->assertOk()->assertJson(['received_bytes' => 262_144]);
    sendChunk($this, $this->a->client_uuid, $p, $bytes, 262_144, 131_072)->assertOk()->assertJson(['received_bytes' => 300_000, 'complete' => true]);

    $photo = AssessmentPhoto::query()->sole();
    expect($photo->isComplete())->toBeTrue()->and($photo->lat)->toBe(31.52);
    Storage::disk('local')->assertExists($photo->path);
    expect(Storage::disk('local')->get($photo->path))->toBe($bytes);
});

it('resumes after a dropped connection from the offset the server holds', function () {
    $bytes = photoBytes(200_000);
    $p = (string) Str::uuid();
    sendChunk($this, $this->a->client_uuid, $p, $bytes, 0, 100_000)->assertOk();

    // the app restarts and does not know how far it got
    $this->getJson('/api/v1/field/assessments/'.$this->a->client_uuid.'/photos/'.$p)->assertOk()->assertJson(['received_bytes' => 100_000, 'complete' => false]);
    // a stale chunk (offset 0 again) is refused with the server's offset
    sendChunk($this, $this->a->client_uuid, $p, $bytes, 0, 100_000)->assertStatus(409)->assertJson(['received_bytes' => 100_000]);
    sendChunk($this, $this->a->client_uuid, $p, $bytes, 100_000, 100_000)->assertOk()->assertJson(['complete' => true]);
    expect(Storage::disk('local')->get(AssessmentPhoto::query()->sole()->path))->toBe($bytes);
});

it('re-sending a completed photo stores nothing again', function () {
    $bytes = photoBytes(50_000);
    $p = (string) Str::uuid();
    sendChunk($this, $this->a->client_uuid, $p, $bytes, 0, 50_000)->assertOk()->assertJson(['complete' => true]);
    sendChunk($this, $this->a->client_uuid, $p, $bytes, 0, 50_000)->assertOk()->assertJson(['complete' => true, 'received_bytes' => 50_000]);
    expect(AssessmentPhoto::query()->count())->toBe(1);
});

it('restarts a photo that arrived corrupted', function () {
    $bytes = photoBytes(40_000);
    $p = (string) Str::uuid();
    $this->post('/api/v1/field/assessments/'.$this->a->client_uuid.'/photos', [
        'photo_uuid' => $p, 'size' => 40_000, 'sha256' => hash('sha256', 'something else'), 'offset' => 0,
        'chunk' => UploadedFile::fake()->createWithContent('c.bin', $bytes),
    ], ['Accept' => 'application/json'])->assertStatus(422)->assertJsonValidationErrors('sha256');
    expect(AssessmentPhoto::query()->sole()->received_bytes)->toBe(0);
});

it('refuses chunks larger than the announced size, too many photos, and other engineers', function () {
    $bytes = photoBytes(10_000);
    $this->post('/api/v1/field/assessments/'.$this->a->client_uuid.'/photos', [
        'photo_uuid' => (string) Str::uuid(), 'size' => 5_000, 'sha256' => hash('sha256', $bytes), 'offset' => 0,
        'chunk' => UploadedFile::fake()->createWithContent('c.bin', $bytes),
    ], ['Accept' => 'application/json'])->assertStatus(422)->assertJsonValidationErrors('chunk');

    config(['imar.photos.max_per_assessment' => 1]);
    sendChunk($this, $this->a->client_uuid, (string) Str::uuid(), $bytes, 0, 10_000)->assertStatus(422);

    Sanctum::actingAs($this->w['engineerSouth'], ['engineer']);
    sendChunk($this, $this->a->client_uuid, (string) Str::uuid(), $bytes, 0, 10_000)->assertNotFound();
    $this->getJson('/api/v1/field/assessments/'.$this->a->client_uuid.'/photos/'.Str::uuid())->assertNotFound();
});

it('serves completed photos to dashboard users who may see the assessment only', function () {
    $bytes = photoBytes(20_000);
    sendChunk($this, $this->a->client_uuid, (string) Str::uuid(), $bytes, 0, 20_000)->assertOk();
    $photo = AssessmentPhoto::query()->sole();

    $this->actingAs($this->w['reviewer'])->get('/media/photos/'.$photo->id)->assertOk();
    $this->actingAs($this->w['reviewerSouth'])->get('/media/photos/'.$photo->id)->assertNotFound();
    $this->actingAs($this->w['partnerUser'])->get('/media/photos/'.$photo->id)->assertNotFound();
});
