<?php

use App\Actions\Requests\CloseRequest;
use App\Actions\Requests\CreateBloodRequest;
use App\Actions\Requests\NotifyNextBatch;
use App\Actions\Requests\RespondToRequest;
use App\Actions\Requests\UpdateResponseStatus;
use App\Enums\BloodType;
use App\Enums\RequestStatus;
use App\Enums\ResponseStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\BloodRequest;
use App\Models\Donation;
use App\Models\RequestNotification;
use App\Notifications\DonationConfirmed;
use App\Notifications\RequestNoLongerNeeded;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Notification::fake();
    $this->h = hospitalSetup();
    $this->respond = app(RespondToRequest::class);
    $this->status = app(UpdateResponseStatus::class);
});

it('fulfils the request automatically when the units are complete and thanks those still on the way', function () {
    $r = bloodRequest($this->h['hospital'], BloodType::OPos, ['units_needed' => 2]);
    [$a, $b, $c] = [donor(), donor(), donor()];
    $ra = $this->respond->handle($a, $r, 'accept');
    $rb = $this->respond->handle($b, $r, 'accept');
    $rc = $this->respond->handle($c, $r, 'accept');

    $this->status->arrived($ra);
    $this->status->confirmDonation($ra, $this->h['staff']);
    expect($r->refresh()->status)->toBe(RequestStatus::Open)->and($r->units_received)->toBe(1);

    $this->status->confirmDonation($rb, $this->h['staff']);
    $r->refresh();
    expect($r->status)->toBe(RequestStatus::Fulfilled)
        ->and($r->units_received)->toBe(2)
        ->and($r->fulfilled_at)->not->toBeNull()
        ->and($rc->refresh()->released_at)->not->toBeNull()
        ->and($ra->refresh()->status)->toBe(ResponseStatus::Donated);

    Notification::assertSentTo($c->user, RequestNoLongerNeeded::class);
    Notification::assertNotSentTo($a->user, RequestNoLongerNeeded::class);
    Notification::assertSentTo($a->user, DonationConfirmed::class);
    expect(Donation::query()->where('blood_request_id', $r->id)->whereNotNull('confirmed_at')->count())->toBe(2)
        ->and($a->refresh()->last_donation_at->toDateString())->toBe('2026-12-17');
});

it('expires overdue requests via the scheduler and tells pending donors', function () {
    $r = bloodRequest($this->h['hospital'], BloodType::OPos, ['expires_at' => now()->addHours(2)]);
    $d = donor();
    $this->respond->handle($d, $r, 'accept');

    travel('2026-12-17 12:01');
    $this->artisan('nabd:tick')->assertSuccessful();

    expect($r->refresh()->status)->toBe(RequestStatus::Expired)->and($r->closed_at)->not->toBeNull();
    Notification::assertSentTo($d->user, RequestNoLongerNeeded::class);
});

it('lets the hospital cancel an open request, once', function () {
    $r = bloodRequest($this->h['hospital']);
    app(CloseRequest::class)->handle($r, RequestStatus::Cancelled);
    expect($r->refresh()->status)->toBe(RequestStatus::Cancelled);

    app(CloseRequest::class)->handle($r, RequestStatus::Cancelled);
})->throws(BusinessRuleException::class);

it('only creates requests from a verified hospital (acceptance §8.3)', function () {
    $pending = hospitalSetup(verified: false);
    $data = ['blood_type' => 'O+', 'component' => 'whole', 'units_needed' => 1, 'urgency' => 'urgent', 'patient_initials' => 'س.ف'];

    expect(fn () => app(CreateBloodRequest::class)->handle($data, $pending['staff']))
        ->toThrow(BusinessRuleException::class, __('nabd.errors.hospital_not_verified'));
    expect(BloodRequest::query()->count())->toBe(0);

    $pending['hospital']->verify(admin());
    $created = app(CreateBloodRequest::class)->handle($data, $pending['staff']->refresh());
    expect($created['created'])->toBeTrue()->and($created['request']->status)->toBe(RequestStatus::Open);
});

it('is idempotent on client_uuid', function () {
    $data = ['client_uuid' => '7c9e6679-7425-40de-944b-e07fc1f90ae7', 'blood_type' => 'A+', 'component' => 'whole',
        'units_needed' => 1, 'urgency' => 'urgent', 'patient_initials' => 'ر.ح'];
    $first = app(CreateBloodRequest::class)->handle($data, $this->h['staff']);
    $second = app(CreateBloodRequest::class)->handle($data, $this->h['staff']);

    expect($second['created'])->toBeFalse()->and($second['request']->id)->toBe($first['request']->id)
        ->and(BloodRequest::query()->count())->toBe(1);
});

it('refuses acceptance from an incompatible, ineligible or out-of-reach donor', function () {
    $r = bloodRequest($this->h['hospital'], BloodType::ONeg);
    expect(fn () => $this->respond->handle(donor(BloodType::OPos), $r, 'accept'))
        ->toThrow(BusinessRuleException::class, __('nabd.errors.incompatible'));

    $waiting = donor(BloodType::ONeg, ['last_donation_at' => '2026-12-01']);
    expect(fn () => $this->respond->handle($waiting, $r, 'accept'))->toThrow(BusinessRuleException::class);

    $far = donor(BloodType::ONeg, ['city' => 'رفح', 'lat' => 31.29, 'lng' => 34.25]);
    expect(fn () => $this->respond->handle($far, $r, 'accept'))
        ->toThrow(BusinessRuleException::class, __('nabd.errors.out_of_reach'));
});

it('lets a donor change accept ↔ decline but not after arriving', function () {
    $r = bloodRequest($this->h['hospital']);
    $d = donor();
    $resp = $this->respond->handle($d, $r, 'decline');
    expect($resp->status)->toBe(ResponseStatus::Declined);
    $resp = $this->respond->handle($d, $r, 'accept');
    expect($resp->status)->toBe(ResponseStatus::Accepted)->and($resp->declined_at)->toBeNull();

    $this->status->arrived($resp);
    expect(fn () => $this->respond->handle($d, $r, 'decline'))->toThrow(BusinessRuleException::class);
});

it('refuses to accept a closed request', function () {
    $r = bloodRequest($this->h['hospital'], BloodType::OPos, ['status' => RequestStatus::Fulfilled]);
    $this->respond->handle(donor(), $r, 'accept');
})->throws(BusinessRuleException::class);

it('marks no-shows and refuses to confirm them later', function () {
    $r = bloodRequest($this->h['hospital']);
    $resp = $this->respond->handle(donor(), $r, 'accept');
    $this->status->noShow($resp);
    expect($resp->refresh()->status)->toBe(ResponseStatus::NoShow);

    $this->status->confirmDonation($resp, $this->h['staff']);
})->throws(BusinessRuleException::class);

it('does not tell donors who already arrived that the need is over', function () {
    $r = bloodRequest($this->h['hospital'], BloodType::OPos, ['units_needed' => 1]);
    [$a, $b] = [donor(), donor()];
    $ra = $this->respond->handle($a, $r, 'accept');
    $rb = $this->respond->handle($b, $r, 'accept');
    $this->status->arrived($rb);
    $this->status->confirmDonation($ra, $this->h['staff']);

    expect($rb->refresh()->released_at)->toBeNull()->and($rb->status)->toBe(ResponseStatus::Arrived);
    Notification::assertNotSentTo($b->user, RequestNoLongerNeeded::class);
});

it('never overwrites a final status when closing races', function () {
    $r = bloodRequest($this->h['hospital']);
    $stale = BloodRequest::query()->find($r->id); // loaded before another process fulfils it
    app(CloseRequest::class)->handle($r, RequestStatus::Fulfilled);

    expect(fn () => app(CloseRequest::class)->handle($stale, RequestStatus::Expired))->toThrow(BusinessRuleException::class);
    expect($r->refresh()->status)->toBe(RequestStatus::Fulfilled)->and($r->fulfilled_at)->not->toBeNull();
});

it('does not send a due batch twice when two runs overlap', function () {
    collect(range(1, 30))->each(fn () => donor());
    $r = bloodRequest($this->h['hospital']);
    $first = app(NotifyNextBatch::class)->handle($r);
    $stale = BloodRequest::query()->find($r->id);
    $stale->last_batch_at = null; // a run that loaded the request before the first batch was stamped
    expect($first)->toBe(20)
        ->and(app(NotifyNextBatch::class)->handle($stale, onlyIfDue: true))->toBe(0)
        ->and(RequestNotification::query()->count())->toBe(20);
});

it('stops notifying when the hospital loses its verification', function () {
    collect(range(1, 5))->each(fn () => donor());
    $r = bloodRequest($this->h['hospital']);
    $this->h['hospital']->unverify();
    expect(app(NotifyNextBatch::class)->handle($r))->toBe(0);
});

it('rejects a request donation dated before the request', function () {
    $r = bloodRequest($this->h['hospital']);
    $resp = $this->respond->handle(donor(), $r, 'accept');
    expect(fn () => $this->status->confirmDonation($resp, $this->h['staff'], '2026-12-01'))
        ->toThrow(BusinessRuleException::class, __('nabd.errors.before_request'));
    expect($resp->refresh()->status)->toBe(ResponseStatus::Accepted);
});
