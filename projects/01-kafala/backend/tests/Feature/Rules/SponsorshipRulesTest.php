<?php

use App\Actions\Sponsorships\ChangeSponsorshipStatus;
use App\Actions\Sponsorships\CreateSponsorship;
use App\Enums\OrphanStatus;
use App\Enums\SponsorshipStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Orphan;
use App\Models\Sponsor;

function sponsorshipData(Orphan $orphan, Sponsor $sponsor, array $extra = []): array
{
    return $extra + ['orphan_id' => $orphan->id, 'sponsor_id' => $sponsor->id, 'amount_minor' => 5000,
        'currency' => 'USD', 'frequency' => 'monthly', 'start_date' => now()->toDateString()];
}

it('marks the orphan as sponsored when a sponsorship is created', function () {
    $orphan = Orphan::factory()->create();
    app(CreateSponsorship::class)->handle(sponsorshipData($orphan, Sponsor::factory()->create()));
    expect($orphan->fresh()->status)->toBe(OrphanStatus::Sponsored);
});

it('requires the orphan documents to be reviewed first', function () {
    $orphan = Orphan::factory()->unreviewed()->create();
    app(CreateSponsorship::class)->handle(sponsorshipData($orphan, Sponsor::factory()->create()));
})->throws(BusinessRuleException::class);

it('refuses suspended or graduated orphans', function (OrphanStatus $status) {
    $orphan = Orphan::factory()->create(['status' => $status]);
    app(CreateSponsorship::class)->handle(sponsorshipData($orphan, Sponsor::factory()->create()));
})->with([OrphanStatus::Suspended, OrphanStatus::Graduated])->throws(BusinessRuleException::class);

it('allows a shared sponsorship up to 100% and rejects anything above', function () {
    $orphan = Orphan::factory()->create();
    $create = app(CreateSponsorship::class);
    $create->handle(sponsorshipData($orphan, Sponsor::factory()->create(), ['share_percent' => 50]));
    $create->handle(sponsorshipData($orphan, Sponsor::factory()->create(), ['share_percent' => 50]));
    expect($orphan->availableSharePercent())->toBe(0);

    expect(fn () => $create->handle(sponsorshipData($orphan, Sponsor::factory()->create(), ['share_percent' => 10])))
        ->toThrow(BusinessRuleException::class);
});

it('rejects a second open sponsorship by the same sponsor for the same orphan', function () {
    $orphan = Orphan::factory()->create();
    $sponsor = Sponsor::factory()->create();
    app(CreateSponsorship::class)->handle(sponsorshipData($orphan, $sponsor, ['share_percent' => 50]));
    app(CreateSponsorship::class)->handle(sponsorshipData($orphan, $sponsor, ['share_percent' => 50]));
})->throws(BusinessRuleException::class);

it('rejects share percent outside 1..100 and non-positive amounts', function (array $extra) {
    app(CreateSponsorship::class)->handle(sponsorshipData(Orphan::factory()->create(), Sponsor::factory()->create(), $extra));
})->with([[['share_percent' => 0]], [['share_percent' => 101]], [['amount_minor' => 0]]])->throws(BusinessRuleException::class);

it('returns the orphan to waiting when its only sponsorship ends, and frees the share', function () {
    $orphan = Orphan::factory()->create();
    $s = app(CreateSponsorship::class)->handle(sponsorshipData($orphan, Sponsor::factory()->create()));
    app(ChangeSponsorshipStatus::class)->handle($s, SponsorshipStatus::Ended);

    expect($orphan->fresh()->status)->toBe(OrphanStatus::Waiting)
        ->and($s->fresh()->end_date)->not->toBeNull()
        ->and($orphan->availableSharePercent())->toBe(100);
});

it('keeps the orphan sponsored while another shared sponsorship is active', function () {
    $orphan = Orphan::factory()->create();
    $a = app(CreateSponsorship::class)->handle(sponsorshipData($orphan, Sponsor::factory()->create(), ['share_percent' => 50]));
    app(CreateSponsorship::class)->handle(sponsorshipData($orphan, Sponsor::factory()->create(), ['share_percent' => 50]));
    app(ChangeSponsorshipStatus::class)->handle($a, SponsorshipStatus::Paused);
    expect($orphan->fresh()->status)->toBe(OrphanStatus::Sponsored);
});

it('cannot reopen an ended sponsorship', function () {
    $s = app(CreateSponsorship::class)->handle(sponsorshipData(Orphan::factory()->create(), Sponsor::factory()->create()));
    app(ChangeSponsorshipStatus::class)->handle($s, SponsorshipStatus::Ended);
    app(ChangeSponsorshipStatus::class)->handle($s->fresh(), SponsorshipStatus::Active);
})->throws(BusinessRuleException::class);
