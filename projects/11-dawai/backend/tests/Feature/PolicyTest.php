<?php

use App\Models\AvailabilityAlert;
use App\Models\Batch;
use App\Models\Dispense;
use App\Models\ExchangeOffer;
use App\Models\Medicine;
use App\Models\Pharmacy;
use App\Models\StockConflict;
use App\Models\TransferRequest;
use App\Models\User;
use App\Support\Clock;
use Filament\Facades\Filament;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->n = network();
    $this->batchA = receive($this->n['pharmA'], $this->n['amox'], 10);
    $this->dispA = Dispense::query()->create(['pharmacy_id' => $this->n['a']->id, 'number' => 'D1', 'client_uuid' => (string) Str::uuid(), 'dispensed_at' => now()]);
});

it('catalog: admin manages, staff read, patients nothing', function () {
    $m = $this->n['amox'];
    expect($this->n['admin']->can('create', Medicine::class))->toBeTrue()
        ->and($this->n['ownerA']->can('create', Medicine::class))->toBeFalse()
        ->and($this->n['ownerA']->can('view', $m))->toBeTrue()
        ->and($this->n['patient']->can('viewAny', Medicine::class))->toBeFalse();
});

it('pharmacy: owner edits only their own; admin all', function () {
    expect($this->n['ownerA']->can('update', $this->n['a']))->toBeTrue()
        ->and($this->n['ownerA']->can('update', $this->n['b']))->toBeFalse()
        ->and($this->n['pharmA']->can('update', $this->n['a']))->toBeFalse()
        ->and($this->n['admin']->can('delete', $this->n['b']))->toBeTrue()
        ->and($this->n['ownerA']->can('create', Pharmacy::class))->toBeFalse();
});

it('batches and dispenses: staff see their own pharmacy only', function () {
    expect($this->n['pharmA']->can('view', $this->batchA))->toBeTrue()
        ->and($this->n['pharmB']->can('view', $this->batchA))->toBeFalse()
        ->and($this->n['ownerA']->can('update', $this->batchA))->toBeTrue()
        ->and($this->n['pharmA']->can('update', $this->batchA))->toBeFalse()
        ->and($this->n['ownerA']->can('delete', $this->batchA))->toBeFalse()
        ->and($this->n['pharmA']->can('view', $this->dispA))->toBeTrue()
        ->and($this->n['ownerB']->can('view', $this->dispA))->toBeFalse()
        ->and($this->n['patient']->can('view', $this->dispA))->toBeFalse()
        ->and($this->n['admin']->can('view', $this->dispA))->toBeTrue()
        ->and(Batch::query()->visibleTo($this->n['pharmB'])->count())->toBe(0)
        ->and(Batch::query()->visibleTo($this->n['patient'])->count())->toBe(0)
        ->and(Batch::query()->visibleTo($this->n['admin'])->count())->toBe(1);
});

it('conflicts: only the owner of that pharmacy resolves', function () {
    $c = StockConflict::query()->create(['pharmacy_id' => $this->n['a']->id, 'medicine_id' => $this->n['amox']->id, 'kind' => 'insufficient', 'requested_qty' => 2, 'fulfilled_qty' => 1]);
    expect($this->n['ownerA']->can('resolve', $c))->toBeTrue()
        ->and($this->n['pharmA']->can('resolve', $c))->toBeFalse()
        ->and($this->n['ownerB']->can('resolve', $c))->toBeFalse();
});

it('exchange: board visible to staff; request others\' offers; seller/buyer steps', function () {
    $o = ExchangeOffer::query()->create(['pharmacy_id' => $this->n['a']->id, 'batch_id' => $this->batchA->id, 'quantity' => 2, 'price_minor' => 1, 'reason' => 'surplus', 'expires_on' => Clock::today()->addDays(10), 'status' => 'open']);
    $t = TransferRequest::query()->create(['offer_id' => $o->id, 'from_pharmacy_id' => $this->n['a']->id, 'to_pharmacy_id' => $this->n['b']->id, 'quantity' => 1, 'status' => 'requested']);
    expect($this->n['pharmB']->can('viewAny', ExchangeOffer::class))->toBeTrue()
        ->and($this->n['patient']->can('viewAny', ExchangeOffer::class))->toBeFalse()
        ->and($this->n['pharmB']->can('request', $o))->toBeTrue()
        ->and($this->n['pharmA']->can('request', $o))->toBeFalse()
        ->and($this->n['ownerA']->can('update', $o))->toBeTrue()
        ->and($this->n['ownerB']->can('update', $o))->toBeFalse()
        ->and($this->n['pharmA']->can('actAsSeller', $t))->toBeTrue()
        ->and($this->n['pharmB']->can('actAsSeller', $t))->toBeFalse()
        ->and($this->n['pharmB']->can('actAsBuyer', $t))->toBeTrue()
        ->and($this->n['ownerC']->can('view', $t))->toBeFalse()
        ->and(TransferRequest::query()->visibleTo($this->n['ownerC'])->count())->toBe(0);
});

it('alerts: a patient sees only their own', function () {
    $mine = AvailabilityAlert::query()->create(['user_id' => $this->n['patient']->id, 'medicine_id' => $this->n['amox']->id]);
    $theirs = AvailabilityAlert::query()->create(['user_id' => patient()->id, 'medicine_id' => $this->n['amox']->id]);
    expect($this->n['patient']->can('view', $mine))->toBeTrue()
        ->and($this->n['patient']->can('view', $theirs))->toBeFalse()
        ->and($this->n['patient']->can('delete', $theirs))->toBeFalse()
        ->and($this->n['pharmA']->can('create', AvailabilityAlert::class))->toBeFalse();
});

it('users: owner manages only pharmacists of their own pharmacy', function () {
    expect($this->n['ownerA']->can('update', $this->n['pharmA']))->toBeTrue()
        ->and($this->n['ownerA']->can('update', $this->n['pharmB']))->toBeFalse()
        ->and($this->n['ownerA']->can('update', $this->n['admin']))->toBeFalse()
        ->and($this->n['ownerA']->can('delete', $this->n['ownerA']))->toBeFalse()
        ->and($this->n['pharmA']->can('viewAny', User::class))->toBeFalse()
        ->and($this->n['admin']->can('update', $this->n['ownerB']))->toBeTrue();
});

it('dashboard access: admin and owners only', function () {
    $panel = Filament::getPanel('admin');
    expect($this->n['admin']->canAccessPanel($panel))->toBeTrue()
        ->and($this->n['ownerA']->canAccessPanel($panel))->toBeTrue()
        ->and($this->n['pharmA']->canAccessPanel($panel))->toBeFalse()
        ->and($this->n['patient']->canAccessPanel($panel))->toBeFalse();
});
