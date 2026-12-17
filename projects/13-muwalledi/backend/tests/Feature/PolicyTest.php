<?php

use App\Models\Bill;
use App\Models\BillingPeriod;
use App\Models\CollectionSession;
use App\Models\Expense;
use App\Models\FuelLog;
use App\Models\Line;
use App\Models\Payment;
use App\Models\PowerSource;
use App\Models\ServiceOrder;
use App\Models\Subscriber;
use App\Models\Tariff;
use App\Models\User;

it('lets staff view everything in the dashboard and keeps field roles out', function (string $model) {
    expect(admin()->can('viewAny', $model))->toBeTrue()
        ->and(accountant()->can('viewAny', $model))->toBeTrue()
        ->and(collector()->can('viewAny', $model))->toBeFalse()
        ->and(subscriberUser()->can('viewAny', $model))->toBeFalse();
})->with([PowerSource::class, Line::class, Subscriber::class, Tariff::class, BillingPeriod::class, Bill::class, Payment::class,
    ServiceOrder::class, CollectionSession::class, FuelLog::class, Expense::class]);

it('gives the owner the network, tariffs and orders; the accountant billing, payments and costs', function () {
    $admin = admin();
    $acc = accountant();
    foreach ([PowerSource::class, Line::class, Subscriber::class, Tariff::class] as $m) {
        expect($admin->can('create', $m))->toBeTrue()->and($acc->can('create', $m))->toBeFalse();
    }
    foreach ([BillingPeriod::class, FuelLog::class, Expense::class, Payment::class] as $m) {
        expect($admin->can('create', $m))->toBeTrue()->and($acc->can('create', $m))->toBeTrue();
    }
});

it('never allows editing or deleting bills and payments', function () {
    $bill = new Bill;
    $payment = new Payment;
    expect(admin()->can('update', $bill))->toBeFalse()->and(admin()->can('delete', $bill))->toBeFalse()
        ->and(admin()->can('create', Bill::class))->toBeFalse()
        ->and(admin()->can('update', $payment))->toBeFalse()->and(admin()->can('delete', $payment))->toBeFalse();
});

it('restricts user management to the owner, who cannot delete himself', function () {
    $admin = admin();
    expect($admin->can('viewAny', User::class))->toBeTrue()->and(accountant()->can('viewAny', User::class))->toBeFalse()
        ->and($admin->can('delete', $admin))->toBeFalse()->and($admin->can('delete', collector()))->toBeTrue();
});

it('lets a subscriber see only his own bill', function () {
    $c = collector();
    $s = subscriber(line($c));
    $other = subscriber();
    $u = subscriberUser($s);
    $mine = new Bill(['subscriber_id' => $s->id]);
    $theirs = new Bill(['subscriber_id' => $other->id]);

    expect($u->can('view', $mine))->toBeTrue()->and($u->can('view', $theirs))->toBeFalse()
        ->and($c->can('view', $mine))->toBeTrue()->and($c->can('view', $theirs))->toBeFalse();
});

it('blocks disabled staff', function () {
    expect(admin(['is_active' => false])->can('viewAny', Subscriber::class))->toBeFalse();
    $this->actingAs(admin(['is_active' => false]))->get('/admin')->assertForbidden();
});
