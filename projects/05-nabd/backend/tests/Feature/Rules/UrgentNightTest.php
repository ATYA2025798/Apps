<?php

use App\Actions\Donations\RecordDonation;
use App\Actions\Donations\VoidDonation;
use App\Actions\Requests\CloseRequest;
use App\Actions\Requests\ExtendRequest;
use App\Actions\Requests\RespondToRequest;
use App\Actions\Requests\UpdateResponseStatus;
use App\Enums\BloodType;
use App\Enums\Component;
use App\Enums\RequestStatus;
use App\Enums\ResponseStatus;
use App\Exceptions\BusinessRuleException;
use App\Filament\Resources\BloodRequests\Pages\ViewBloodRequest;
use App\Filament\Resources\Donations\Pages\ManageDonations;
use App\Filament\Widgets\ChaseFirst;
use App\Models\Donation;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

/** An urgent night lived as the blood bank worker and the donor (2026-12-22). */
beforeEach(function () {
    $this->h = hospitalSetup();
    $this->respond = app(RespondToRequest::class);
    $this->status = app(UpdateResponseStatus::class);
});

it('lets staff take back a no-show when the donor arrives late, then confirm the donation', function () {
    $resp = $this->respond->handle(donor(), bloodRequest($this->h['hospital']), 'accept');
    $this->status->noShow($resp);
    $this->status->undoNoShow($resp);
    expect($resp->status)->toBe(ResponseStatus::Arrived)->and($resp->no_show_at)->toBeNull();
    expect($this->status->confirmDonation($resp, $this->h['staff'])->status)->toBe(ResponseStatus::Donated);
});

it('never blames a donor who was told not to come', function () {
    $r = bloodRequest($this->h['hospital'], attrs: ['units_needed' => 1]);
    $a = $this->respond->handle(donor(), $r, 'accept');
    $b = $this->respond->handle(donor(), $r, 'accept');
    $this->status->confirmDonation($a, $this->h['staff']);
    expect(fn () => $this->status->noShow($b->refresh()))->toThrow(BusinessRuleException::class, __('nabd.errors.was_released'));
});

it('stops the second hospital waiting for a donor who donated at the first', function () {
    $d = donor();
    $a = $this->respond->handle($d, bloodRequest($this->h['hospital']), 'accept');
    $b = $this->respond->handle($d, bloodRequest(hospitalSetup()['hospital']), 'accept');
    $this->status->confirmDonation($a, $this->h['staff']);
    expect($b->refresh()->status)->toBe(ResponseStatus::Declined)->and($a->refresh()->status)->toBe(ResponseStatus::Donated);
});

it('counts a donation recorded from the donations page on the request the donor came for, once', function () {
    $r = bloodRequest($this->h['hospital'], attrs: ['units_needed' => 1]);
    $d = donor();
    $resp = $this->respond->handle($d, $r, 'accept');
    $save = fn () => app(RecordDonation::class)->handle($d->fresh(), $this->h['hospital']->id, Component::Whole, null, $this->h['staff']);
    $save();
    expect($r->refresh()->status)->toBe(RequestStatus::Fulfilled)->and($resp->refresh()->status)->toBe(ResponseStatus::Donated);
    expect($save)->toThrow(BusinessRuleException::class, __('nabd.errors.already_recorded', ['date' => '2026-12-17']));
    expect(Donation::query()->count())->toBe(1);
});

it('takes back a donation confirmed for the wrong donor', function () {
    $r = bloodRequest($this->h['hospital'], attrs: ['units_needed' => 1]);
    $d = donor(attrs: ['last_donation_at' => '2026-06-01', 'last_donation_component' => 'whole']);
    $resp = $this->respond->handle($d, $r, 'accept');
    $this->status->confirmDonation($resp, $this->h['staff']);
    expect($d->fresh()->isEligible())->toBeFalse();

    $this->actingAs(admin());
    Livewire::test(ManageDonations::class)->callAction(TestAction::make('void')->table(Donation::query()->first()))->assertHasNoActionErrors();

    expect($d->fresh()->isEligible())->toBeTrue()->and($d->fresh()->last_donation_at->toDateString())->toBe('2026-06-01')
        ->and($r->refresh()->status)->toBe(RequestStatus::Open)->and($r->units_received)->toBe(0)->and($r->fulfilled_at)->toBeNull()
        ->and($resp->refresh()->status)->toBe(ResponseStatus::Arrived)
        ->and($d->user->notifications()->latest('id')->get()->pluck('data.kind'))->toContain('donation_voided');
    expect(fn () => app(VoidDonation::class)->handle(Donation::withTrashed()->first()))->toThrow(BusinessRuleException::class);

    $this->actingAs($this->h['staff']); // who may do it stays as the policy says: the admin
    $this->status->confirmDonation($resp, $this->h['staff']);
    Livewire::test(ManageDonations::class)->assertActionHidden(TestAction::make('void')->table(Donation::query()->first()));
});

it('keeps an expired request that still misses blood in sight, and reopens it with its donors', function () {
    $r = bloodRequest($this->h['hospital'], attrs: ['units_needed' => 2, 'expires_at' => now()->addHour()]);
    $d = donor();
    $resp = $this->respond->handle($d, $r, 'accept');
    travel('2026-12-17 11:30');
    app(CloseRequest::class)->handle($r, RequestStatus::Expired);
    expect($d->user->notifications()->get()->pluck('data.body')->implode(' '))->toContain('اتصل ببنك الدم');

    $this->actingAs($this->h['staff']);
    Livewire::test(ChaseFirst::class)->assertSee(__('admin.widgets.ran_out'));
    Livewire::test(ViewBloodRequest::class, ['record' => $r->id])->callAction('extend', ['hours' => 6])->assertHasNoActionErrors();
    expect($r->refresh()->isOpen())->toBeTrue()->and($r->expires_at->equalTo(now()->addHours(6)))->toBeTrue()
        ->and($resp->refresh()->released_at)->toBeNull();
});

it('does not extend a finished request', function () {
    $r = bloodRequest($this->h['hospital'], attrs: ['status' => RequestStatus::Cancelled]);
    app(ExtendRequest::class)->handle($r, 6);
})->throws(BusinessRuleException::class);

it('tells a donor how many others already promised to come', function () {
    $r = bloodRequest($this->h['hospital'], BloodType::OPos, ['units_needed' => 1]);
    $this->respond->handle(donor(), $r, 'accept');
    $this->respond->handle(donor(), $r, 'accept');
    $this->actingAs(donor()->user)->getJson("/api/v1/donor/requests/{$r->id}")->assertOk()->assertJsonPath('data.coming', 2);
});
