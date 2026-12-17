<?php

use App\Enums\OrderStatus;
use App\Models\Zone;

it('the driver can only move forward one step, or report failure', function () {
    expect(OrderStatus::Assigned->driverNext())->toBe([OrderStatus::PickedUp, OrderStatus::Failed])
        ->and(OrderStatus::PickedUp->driverNext())->toBe([OrderStatus::OnTheWay, OrderStatus::Failed])
        ->and(OrderStatus::OnTheWay->driverNext())->toBe([OrderStatus::Delivered, OrderStatus::Failed])
        ->and(OrderStatus::New->driverNext())->toBe([])
        ->and(OrderStatus::Delivered->driverNext())->toBe([])
        ->and(OrderStatus::Returned->driverNext())->toBe([]);
});

it('active and final statuses', function () {
    expect(collect(OrderStatus::cases())->filter->isActive()->values()->all())->toBe([OrderStatus::Assigned, OrderStatus::PickedUp, OrderStatus::OnTheWay])
        ->and(collect(OrderStatus::cases())->filter->isFinal()->values()->all())->toBe([OrderStatus::Delivered, OrderStatus::Returned]);
});

it('status colours never use the yellow primary', function () {
    foreach (OrderStatus::cases() as $s) {
        expect($s->color())->not->toBe('primary')->and($s->hex())->not->toBe('#FACC15');
    }
});

it('point in the optional zone polygon', function () {
    $z = new Zone(['polygon' => [[31.50, 34.40], [31.50, 34.50], [31.60, 34.50], [31.60, 34.40]]]);
    expect($z->contains(31.55, 34.45))->toBeTrue()
        ->and($z->contains(31.65, 34.45))->toBeFalse()
        ->and((new Zone(['polygon' => null]))->contains(31.55, 34.45))->toBeFalse();
});
