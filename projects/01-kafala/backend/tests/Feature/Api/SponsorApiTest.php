<?php

use App\Actions\Deliveries\ReviewDelivery;
use App\Actions\Reports\GenerateQuarterlyReport;
use App\Enums\PrivacyLevel;
use App\Support\Period;
use Laravel\Sanctum\Sanctum;

it('lists the sponsor sponsorships with privacy-filtered orphan data', function () {
    $s = kafalaScenario(['privacy_level' => PrivacyLevel::Full]);
    Sanctum::actingAs($s['sponsorUser']);
    $this->getJson('/api/v1/sponsor/sponsorships')->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.orphan.name', $s['orphan']->full_name)
        ->assertJsonPath('data.0.amount', '50.00 USD')
        ->assertJsonMissingPath('data.0.orphan.guardian');
});

it('shows only approved deliveries in the timeline', function () {
    $s = kafalaScenario();
    $d = recordDelivery($s);
    Sanctum::actingAs($s['sponsorUser']);
    $this->getJson("/api/v1/sponsor/sponsorships/{$s['sponsorship']->id}/deliveries")->assertOk()->assertJsonCount(0, 'data');

    app(ReviewDelivery::class)->approve($d, officer());
    $this->getJson("/api/v1/sponsor/sponsorships/{$s['sponsorship']->id}/deliveries")->assertOk()
        ->assertJsonCount(1, 'data')->assertJsonPath('data.0.viewed', false)
        ->assertJsonPath('data.0.period_label', Period::arabicMonth($s['month']));
});

it('streams the video and records the in-app view', function () {
    $s = kafalaScenario();
    $d = app(ReviewDelivery::class)->approve(recordDelivery($s), officer());
    Sanctum::actingAs($s['sponsorUser']);

    $this->get("/api/v1/sponsor/deliveries/{$d->id}/video")->assertOk();
    $this->postJson("/api/v1/sponsor/deliveries/{$d->id}/viewed")->assertOk()->assertJsonPath('data.views_count', 1);
    expect($d->shareLink->fresh()->first_viewed_at)->not->toBeNull();
});

it('cannot stream a video that is not approved yet', function () {
    $s = kafalaScenario();
    $d = recordDelivery($s);
    Sanctum::actingAs($s['sponsorUser']);
    $this->get("/api/v1/sponsor/deliveries/{$d->id}/video")->assertForbidden();
});

it('lists payments and serves an Arabic receipt PDF', function () {
    $s = kafalaScenario();
    Sanctum::actingAs($s['sponsorUser']);
    $this->getJson('/api/v1/sponsor/payments')->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.receipt_number', $s['payment']->receipt_number);

    $res = $this->get("/api/v1/sponsor/receipts/{$s['payment']->id}.pdf")->assertOk()->assertHeader('Content-Type', 'application/pdf');
    expect(file_get_contents($res->baseResponse->getFile()->getPathname()))->toStartWith('%PDF');
});

it('lists only sponsor-visible orphan updates', function () {
    $s = kafalaScenario();
    $s['orphan']->updates()->create(['type' => 'general', 'body' => 'خبر عام للكافل', 'visible_to_sponsor' => true]);
    $s['orphan']->updates()->create(['type' => 'health', 'body' => 'ملاحظة داخلية', 'visible_to_sponsor' => false]);
    Sanctum::actingAs($s['sponsorUser']);
    $this->getJson("/api/v1/sponsor/orphans/{$s['orphan']->id}/updates")->assertOk()
        ->assertJsonCount(1, 'data')->assertJsonPath('data.0.body', 'خبر عام للكافل');
});

it('lists and downloads quarterly reports', function () {
    $s = kafalaScenario();
    $report = app(GenerateQuarterlyReport::class)->handleAll($s['orphan'], Period::quarter(now()))
        ->firstWhere('sponsor_id', $s['sponsor']->id);
    Sanctum::actingAs($s['sponsorUser']);
    $this->getJson('/api/v1/sponsor/reports')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $report->id);
    $this->get("/api/v1/sponsor/reports/{$report->id}.pdf")->assertOk()->assertHeader('Content-Type', 'application/pdf');
});

it('blocks agents from sponsor endpoints', function () {
    Sanctum::actingAs(agent());
    $this->getJson('/api/v1/sponsor/sponsorships')->assertForbidden();
});
