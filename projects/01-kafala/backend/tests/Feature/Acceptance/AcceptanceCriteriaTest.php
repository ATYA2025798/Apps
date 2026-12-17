<?php

/*
 * Spec 01-kafala §8 — one test (or more) per acceptance criterion.
 */

use App\Actions\Deliveries\ReviewDelivery;
use App\Actions\Reports\GenerateQuarterlyReport;
use App\Enums\PrivacyLevel;
use App\Models\Orphan;
use App\Models\ShareLink;
use App\Models\Video;
use App\Services\Pdf\ReceiptPdf;
use App\Support\Period;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

// ── AC1: a 50MB upload succeeds after the network drops and comes back (tus) ─────────────
it('AC1: completes a 50MB tus upload after a mid-chunk network drop and resumes from the server offset', function () {
    $agent = agent();
    Sanctum::actingAs($agent);
    $size = 50 * 1024 * 1024;
    $chunk = 2 * 1024 * 1024;
    $file = tmpfile();
    for ($i = 0; $i < $size / (1024 * 1024); $i++) {
        fwrite($file, random_bytes(1024 * 1024));
    }
    $path = stream_get_meta_data($file)['uri'];
    $expectedHash = hash_file('sha256', $path);
    $tus = ['Tus-Resumable' => '1.0.0'];

    $create = $this->call('POST', '/api/v1/uploads/tus', [], [], [], $this->transformHeadersToServerVars($tus + [
        'Upload-Length' => (string) $size,
        'Upload-Metadata' => 'filename '.base64_encode('delivery.mp4').',filetype '.base64_encode('video/mp4'),
    ]));
    $create->assertStatus(201);
    $location = parse_url($create->headers->get('Location'), PHP_URL_PATH);

    $send = function (int $offset, string $body) use ($location, $tus) {
        return $this->call('PATCH', $location, [], [], [], $this->transformHeadersToServerVars($tus + [
            'Content-Type' => 'application/offset+octet-stream', 'Upload-Offset' => (string) $offset,
        ]), $body);
    };

    $offset = 0;
    $dropped = false;
    $in = fopen($path, 'rb');
    while ($offset < $size) {
        fseek($in, $offset);
        $body = fread($in, $chunk);
        if (! $dropped && $offset >= 20 * 1024 * 1024) {
            // network drops after ~700KB of this chunk arrived: the server keeps what it received
            $send($offset, substr($body, 0, 700_000))->assertNoContent();
            $dropped = true;
            // the client still thinks it is at $offset → stale PATCH is refused with 409
            $send($offset, $body)->assertStatus(409);
            // reconnect: ask the server where to resume
            $head = $this->call('HEAD', $location, [], [], [], $this->transformHeadersToServerVars($tus));
            $head->assertOk();
            $offset = (int) $head->headers->get('Upload-Offset');
            expect($offset % $chunk)->toBe(700_000);

            continue;
        }
        $res = $send($offset, $body)->assertNoContent();
        $offset = (int) $res->headers->get('Upload-Offset');
    }
    fclose($in);

    $video = Video::query()->sole();
    expect($dropped)->toBeTrue()
        ->and($video->upload_offset)->toBe($size)
        ->and($video->path)->not->toBeNull()
        ->and(hash('sha256', Storage::disk('local')->get($video->path)))->toBe($expectedHash);
})->group('slow');

it('AC1: speaks tus 1.0.0 (options, version check, content type, size limit, ownership)', function () {
    $agent = agent();
    Sanctum::actingAs($agent);
    $this->call('OPTIONS', '/api/v1/uploads/tus')->assertNoContent()->assertHeader('Tus-Version', '1.0.0')->assertHeader('Tus-Extension', 'creation,termination');
    $this->call('POST', '/api/v1/uploads/tus', [], [], [], $this->transformHeadersToServerVars(['Upload-Length' => '10']))->assertStatus(412);
    $this->call('POST', '/api/v1/uploads/tus', [], [], [], $this->transformHeadersToServerVars(['Tus-Resumable' => '1.0.0', 'Upload-Length' => (string) (400 * 1024 * 1024)]))->assertStatus(413);
    $this->call('POST', '/api/v1/uploads/tus', [], [], [], $this->transformHeadersToServerVars(['Tus-Resumable' => '1.0.0', 'Upload-Length' => '10', 'Upload-Metadata' => 'filetype '.base64_encode('application/x-msdownload')]))->assertStatus(415);

    $loc = parse_url($this->call('POST', '/api/v1/uploads/tus', [], [], [], $this->transformHeadersToServerVars(['Tus-Resumable' => '1.0.0', 'Upload-Length' => '10']))->headers->get('Location'), PHP_URL_PATH);
    $this->call('PATCH', $loc, [], [], [], $this->transformHeadersToServerVars(['Tus-Resumable' => '1.0.0', 'Upload-Offset' => '0', 'Content-Type' => 'text/plain']), 'x')->assertStatus(415);

    Sanctum::actingAs(agent()); // someone else
    $this->call('HEAD', $loc, [], [], [], $this->transformHeadersToServerVars(['Tus-Resumable' => '1.0.0']))->assertNotFound();
    $this->call('PATCH', $loc, [], [], [], $this->transformHeadersToServerVars(['Tus-Resumable' => '1.0.0', 'Upload-Offset' => '0', 'Content-Type' => 'application/offset+octet-stream']), 'abc')->assertNotFound();

    Sanctum::actingAs($agent);
    $this->call('DELETE', $loc, [], [], [], $this->transformHeadersToServerVars(['Tus-Resumable' => '1.0.0']))->assertNoContent();
    expect(Video::count())->toBe(0);
});

// ── AC2: the agent only sees orphans assigned to him (policy) ───────────────────────────────
it('AC2: an agent only sees the orphans assigned to him', function () {
    $s = kafalaScenario();
    $foreign = Orphan::factory()->create(['agent_id' => agent()->id]);
    Sanctum::actingAs($s['agent']);

    $this->getJson('/api/v1/agent/orphans')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $s['orphan']->id);
    $this->getJson("/api/v1/agent/orphans/{$foreign->id}")->assertForbidden();
    $this->postJson("/api/v1/agent/orphans/{$foreign->id}/updates", ['client_uuid' => (string) Str::uuid(), 'type' => 'general', 'body' => 'اختبار'])->assertForbidden();
    expect($s['agent']->can('view', $s['orphan']))->toBeTrue()->and($s['agent']->can('view', $foreign))->toBeFalse();
});

it('AC2: due deliveries never include another agent\'s orphans', function () {
    $mine = kafalaScenario();
    $theirs = kafalaScenario();
    Sanctum::actingAs($mine['agent']);
    $ids = collect($this->getJson('/api/v1/agent/due-deliveries')->json('data'))->pluck('payment_id');
    expect($ids->all())->toBe([$mine['payment']->id])->not->toContain($theirs['payment']->id);
});

// ── AC3: a sponsor cannot reach another sponsor's data ──────────────────────────────────────
it("AC3: a sponsor cannot read another sponsor's sponsorships, deliveries, payments, receipts, updates or reports", function () {
    $me = kafalaScenario();
    $other = kafalaScenario();
    $otherDelivery = app(ReviewDelivery::class)->approve(recordDelivery($other), officer());
    $report = app(GenerateQuarterlyReport::class)->handleAll($other['orphan'], Period::quarter(now()))
        ->firstWhere('sponsor_id', $other['sponsor']->id);
    Sanctum::actingAs($me['sponsorUser']);

    $this->getJson('/api/v1/sponsor/sponsorships')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $me['sponsorship']->id);
    $this->getJson("/api/v1/sponsor/sponsorships/{$other['sponsorship']->id}")->assertForbidden();
    $this->getJson("/api/v1/sponsor/sponsorships/{$other['sponsorship']->id}/deliveries")->assertForbidden();
    $this->get("/api/v1/sponsor/deliveries/{$otherDelivery->id}/video")->assertForbidden();
    $this->postJson("/api/v1/sponsor/deliveries/{$otherDelivery->id}/viewed")->assertForbidden();
    $this->get("/api/v1/sponsor/receipts/{$other['payment']->id}.pdf")->assertForbidden();
    $this->getJson("/api/v1/sponsor/orphans/{$other['orphan']->id}/updates")->assertForbidden();
    $this->get("/api/v1/sponsor/reports/{$report->id}.pdf")->assertForbidden();
    expect(collect($this->getJson('/api/v1/sponsor/payments')->json('data'))->pluck('id')->all())->toBe([$me['payment']->id]);
    expect($this->getJson('/api/v1/sponsor/reports')->json('data'))->toBe([]);
});

// ── AC4: the share link is unguessable and records views ────────────────────────────────────
it('AC4: share tokens are 32 random alphanumerics, unique, and unknown/malformed tokens get 404', function () {
    $tokens = collect(range(1, 5))->map(function () {
        $s = kafalaScenario();

        return app(ReviewDelivery::class)->approve(recordDelivery($s), officer())->shareLink->token;
    });
    expect($tokens->unique())->toHaveCount(5);
    $tokens->each(fn ($t) => expect($t)->toMatch('/^[A-Za-z0-9]{32}$/'));

    $this->get('/v/'.str_repeat('a', 32))->assertNotFound();
    $this->get('/v/short')->assertNotFound();
    $this->get('/v/'.$tokens->first().'x')->assertNotFound();
});

it('AC4: opening the link records first_viewed_at once and counts every view', function () {
    $s = kafalaScenario();
    $link = app(ReviewDelivery::class)->approve(recordDelivery($s), officer())->shareLink;

    $this->get('/v/'.$link->token)->assertOk()->assertSee($s['sponsor']->name)->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    $first = $link->fresh()->first_viewed_at;
    $this->travel(2)->hours();
    $this->get('/v/'.$link->token)->assertOk();

    $link->refresh();
    expect($link->views_count)->toBe(2)
        ->and($link->first_viewed_at->equalTo($first))->toBeTrue()
        ->and($link->last_viewed_at->greaterThan($first))->toBeTrue();
    $this->get('/v/'.$link->token.'/video')->assertOk();
});

it('AC4: expired links answer 410 and do not count views', function () {
    $s = kafalaScenario();
    $link = app(ReviewDelivery::class)->approve(recordDelivery($s), officer())->shareLink;
    $link->update(['expires_at' => now()->subDay()]);
    $this->get('/v/'.$link->token)->assertStatus(410);
    $this->get('/v/'.$link->token.'/video')->assertStatus(410);
    expect(ShareLink::find($link->id)->views_count)->toBe(0);
});

it('AC4: links of deliveries that are no longer approved stop working', function () {
    $s = kafalaScenario();
    $d = app(ReviewDelivery::class)->approve(recordDelivery($s), officer());
    $d->update(['status' => 'rejected']);
    $this->get('/v/'.$d->shareLink->token)->assertNotFound();
});

// ── AC5: receipt and report PDFs support Arabic (IBM Plex Sans Arabic via mPDF) ─────────────
it('AC5: the receipt PDF embeds IBM Plex Sans Arabic with shaped Arabic glyphs', function () {
    $s = kafalaScenario();
    $pdf = Storage::disk('local')->get(app(ReceiptPdf::class)->path($s['payment']));
    expect($pdf)->toStartWith('%PDF')
        ->and($pdf)->toContain('IBMPlexSansArabic')
        ->and($pdf)->toContain('/ToUnicode'); // text layer → copy/search Arabic works
});

it('AC5: the quarterly report PDF embeds the Arabic font', function () {
    $s = kafalaScenario();
    app(ReviewDelivery::class)->approve(recordDelivery($s), officer());
    $s['orphan']->updates()->create(['type' => 'academic', 'body' => 'نجح في الفصل الأول', 'visible_to_sponsor' => true]);
    $report = app(GenerateQuarterlyReport::class)->handle($s['orphan'], Period::quarter(now()));
    $pdf = Storage::disk('local')->get($report->pdf_path);
    expect($pdf)->toStartWith('%PDF')->and($pdf)->toContain('IBMPlexSansArabic');
});

// ── AC6: privacy_level is applied in the API and on the public page ─────────────────────────
it('AC6: privacy_level is applied in the sponsor API', function (PrivacyLevel $level, string $expectedName, bool $photo) {
    $s = kafalaScenario(['privacy_level' => $level, 'full_name' => 'سارة ياسين مصطفى حمدان', 'display_name' => 'سارة', 'photo_path' => 'orphan-photos/p.jpg']);
    Sanctum::actingAs($s['sponsorUser']);
    $res = $this->getJson('/api/v1/sponsor/sponsorships')->assertOk();

    expect($res->json('data.0.orphan.name'))->toBe($expectedName)
        ->and($res->json('data.0.orphan.photo_url') !== null)->toBe($photo);
    if ($level !== PrivacyLevel::Full) {
        expect($res->getContent())->not->toContain('حمدان');
    }
})->with([
    'full' => [PrivacyLevel::Full, 'سارة ياسين مصطفى حمدان', true],
    'initials' => [PrivacyLevel::Initials, 'س. ي.', true],
    'hidden_face' => [PrivacyLevel::HiddenFace, 'سارة', false],
]);

it('AC6: privacy_level is applied on the public share page', function (PrivacyLevel $level, string $mustSee, array $mustNotSee) {
    $s = kafalaScenario(['privacy_level' => $level, 'full_name' => 'سارة ياسين مصطفى حمدان', 'display_name' => 'سارة', 'photo_path' => 'orphan-photos/p.jpg']);
    $link = app(ReviewDelivery::class)->approve(recordDelivery($s), officer())->shareLink;

    $res = $this->get('/v/'.$link->token)->assertOk()->assertSee($mustSee);
    foreach ($mustNotSee as $text) {
        $res->assertDontSee($text);
    }
})->with([
    'full' => [PrivacyLevel::Full, 'سارة ياسين مصطفى حمدان', []],
    'initials' => [PrivacyLevel::Initials, 'س. ي.', ['حمدان', 'ياسين مصطفى']],
    'hidden_face' => [PrivacyLevel::HiddenFace, 'سارة', ['حمدان', '/media/orphans/']],
]);

it('AC6: the signed orphan photo URL works and unsigned access is refused', function () {
    Storage::disk('local')->put('orphan-photos/p.jpg', 'jpeg-bytes');
    $s = kafalaScenario(['privacy_level' => PrivacyLevel::Full, 'photo_path' => 'orphan-photos/p.jpg']);
    Sanctum::actingAs($s['sponsorUser']);
    $url = $this->getJson('/api/v1/sponsor/sponsorships')->json('data.0.orphan.photo_url');
    $this->get($url)->assertOk();
    $this->get('/media/orphans/'.$s['orphan']->id.'/photo')->assertForbidden();
});
