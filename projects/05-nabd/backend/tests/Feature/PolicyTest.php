<?php

use App\Actions\Requests\RespondToRequest;
use App\Enums\Role;
use App\Models\BloodRequest;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\Hospital;
use App\Models\User;

beforeEach(function () {
    $this->admin = admin();
    $this->a = hospitalSetup();
    $this->b = hospitalSetup();
    $this->pending = hospitalSetup(verified: false);
    $this->request = bloodRequest($this->a['hospital']);
    $this->donor = donor();
    $this->response = app(RespondToRequest::class)->handle($this->donor, $this->request, 'accept');
});

it('lets only the admin verify, create or delete hospitals', function () {
    expect($this->admin->can('verify', $this->a['hospital']))->toBeTrue()
        ->and($this->a['staff']->can('verify', $this->a['hospital']))->toBeFalse()
        ->and($this->a['staff']->can('create', Hospital::class))->toBeFalse()
        ->and($this->a['staff']->can('update', $this->a['hospital']))->toBeTrue()
        ->and($this->a['staff']->can('update', $this->b['hospital']))->toBeFalse()
        ->and($this->admin->can('delete', $this->a['hospital']))->toBeFalse() // has requests
        ->and($this->admin->can('delete', $this->b['hospital']))->toBeTrue();
});

it('scopes requests to the staff member\'s hospital', function () {
    expect($this->a['staff']->can('view', $this->request))->toBeTrue()
        ->and($this->b['staff']->can('view', $this->request))->toBeFalse()
        ->and($this->a['staff']->can('cancel', $this->request))->toBeTrue()
        ->and($this->b['staff']->can('cancel', $this->request))->toBeFalse()
        ->and($this->admin->can('cancel', $this->request))->toBeTrue()
        ->and($this->a['staff']->can('update', $this->request))->toBeFalse()
        ->and(BloodRequest::query()->visibleTo($this->b['staff'])->count())->toBe(0)
        ->and(BloodRequest::query()->visibleTo($this->admin)->count())->toBe(1);
});

it('lets only verified hospitals create requests and record donations', function () {
    expect($this->a['staff']->can('create', BloodRequest::class))->toBeTrue()
        ->and($this->pending['staff']->can('create', BloodRequest::class))->toBeFalse()
        ->and($this->pending['staff']->can('create', Donation::class))->toBeFalse()
        ->and($this->donor->user->can('create', BloodRequest::class))->toBeFalse();
});

it('lets only the request hospital update responses', function () {
    expect($this->a['staff']->can('update', $this->response))->toBeTrue()
        ->and($this->b['staff']->can('update', $this->response))->toBeFalse()
        ->and($this->donor->user->can('update', $this->response))->toBeFalse()
        ->and($this->donor->user->can('view', $this->response))->toBeTrue();
});

it('shows staff only donors who answered their requests', function () {
    $stranger = donor();
    expect(Donor::query()->visibleTo($this->a['staff'])->pluck('id')->all())->toBe([$this->donor->id])
        ->and(Donor::query()->visibleTo($this->b['staff'])->count())->toBe(0)
        ->and($this->a['staff']->can('view', $stranger))->toBeFalse()
        ->and($this->admin->can('view', $stranger))->toBeTrue()
        ->and($this->donor->user->can('view', $this->donor))->toBeTrue()
        ->and($this->donor->user->can('view', $stranger))->toBeFalse();
});

it('hides donors who declined from the hospital', function () {
    $decliner = donor();
    app(RespondToRequest::class)->handle($decliner, $this->request, 'decline');
    expect(Donor::query()->visibleTo($this->a['staff'])->pluck('id')->all())->not->toContain($decliner->id);
});

it('keeps user management with the admin', function () {
    expect($this->admin->can('viewAny', User::class))->toBeTrue()
        ->and($this->a['staff']->can('viewAny', User::class))->toBeFalse()
        ->and($this->admin->can('delete', $this->admin))->toBeFalse();
});

it('blocks disabled staff', function () {
    $this->a['staff']->update(['is_active' => false]);
    expect($this->a['staff']->refresh()->can('view', $this->request))->toBeFalse()
        ->and($this->a['staff']->canAccessPanel(filament()->getDefaultPanel()))->toBeFalse();
});

it('keeps donors and staff without a hospital out of the dashboard', function () {
    $orphan = User::factory()->withRole(Role::HospitalStaff)->create();
    expect($this->donor->user->canAccessPanel(filament()->getDefaultPanel()))->toBeFalse()
        ->and($orphan->canAccessPanel(filament()->getDefaultPanel()))->toBeFalse()
        ->and($this->admin->canAccessPanel(filament()->getDefaultPanel()))->toBeTrue();
});
