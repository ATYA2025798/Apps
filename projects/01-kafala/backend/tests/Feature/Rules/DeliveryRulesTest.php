<?php

use App\Actions\Deliveries\OpenDeliverySession;
use App\Actions\Deliveries\RecordDelivery;
use App\Actions\Deliveries\ReviewDelivery;
use App\Enums\DeliveryStatus;
use App\Enums\SessionStatus;
use App\Exceptions\BusinessRuleException;
use App\Queries\DueDeliveriesQuery;
use Illuminate\Support\Str;

it('lists a paid month as due until a delivery is recorded', function () {
    $s = kafalaScenario();
    $due = fn () => app(DueDeliveriesQuery::class)->build($s['month'], $s['agent'])->pluck('id')->all();

    expect($due())->toBe([$s['payment']->id]);
    recordDelivery($s, withVideo: false);
    expect($due())->toBe([]);
});

it('makes the payment due again after a rejection', function () {
    $s = kafalaScenario();
    $d = recordDelivery($s);
    app(ReviewDelivery::class)->reject($d, officer(), 'الفيديو غير واضح');

    expect(app(DueDeliveriesQuery::class)->build($s['month'], $s['agent'])->pluck('id')->all())->toBe([$s['payment']->id]);
    recordDelivery($s); // a new delivery is accepted
});

it('refuses a second delivery for the same payment', function () {
    $s = kafalaScenario();
    recordDelivery($s);
    recordDelivery($s);
})->throws(BusinessRuleException::class);

it('refuses deliveries for orphans not assigned to the agent', function () {
    $s = kafalaScenario();
    $other = agent();
    $session = app(OpenDeliverySession::class)->handle($other, ['client_uuid' => (string) Str::uuid(), 'date' => now()->toDateString(), 'region' => 'رفح']);
    app(RecordDelivery::class)->handle($other, ['client_uuid' => (string) Str::uuid(), 'session_uuid' => $session->client_uuid,
        'payment_id' => $s['payment']->id, 'delivered_at' => now()->toDateTimeString(), 'signature_png' => signaturePng()]);
})->throws(BusinessRuleException::class);

it('requires a valid PNG/JPEG signature', function () {
    $s = kafalaScenario();
    $session = app(OpenDeliverySession::class)->handle($s['agent'], ['client_uuid' => (string) Str::uuid(), 'date' => now()->toDateString(), 'region' => 'غزة']);
    app(RecordDelivery::class)->handle($s['agent'], ['client_uuid' => (string) Str::uuid(), 'session_uuid' => $session->client_uuid,
        'payment_id' => $s['payment']->id, 'delivered_at' => now()->toDateTimeString(), 'signature_png' => base64_encode('not an image')]);
})->throws(BusinessRuleException::class);

it('copies the ILS amount and month from the payment', function () {
    $s = kafalaScenario();
    $d = recordDelivery($s, withVideo: false);
    expect($d->amount_ils_minor)->toBe($s['payment']->amount_ils_minor)
        ->and($d->period_month)->toBe($s['month'])
        ->and($d->status)->toBe(DeliveryStatus::PendingUpload);
});

it('can only review deliveries that have an uploaded video', function () {
    $s = kafalaScenario();
    $d = recordDelivery($s, withVideo: false);
    app(ReviewDelivery::class)->approve($d, officer());
})->throws(BusinessRuleException::class);

it('requires a reason to reject', function () {
    $s = kafalaScenario();
    app(ReviewDelivery::class)->reject(recordDelivery($s), officer(), '   ');
})->throws(BusinessRuleException::class);

it('creates an unguessable 32-char share link on approval and closes the session', function () {
    $s = kafalaScenario();
    $d = app(ReviewDelivery::class)->approve(recordDelivery($s), officer());

    expect($d->status)->toBe(DeliveryStatus::Approved)
        ->and($d->shareLink->token)->toHaveLength(32)->toMatch('/^[A-Za-z0-9]{32}$/')
        ->and($d->shareLink->expires_at)->not->toBeNull()
        ->and($d->session->fresh()->status)->toBe(SessionStatus::Reviewed);
});
