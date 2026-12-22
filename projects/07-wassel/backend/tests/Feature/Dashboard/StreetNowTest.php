<?php

use App\Enums\OrderStatus;
use App\Models\Merchant;
use App\Queries\StreetNow;

beforeEach(function () {
    $this->w = wassel();
});

it('draws every open order where it stands, one vehicle per driver and stage', function () {
    makeOrder($this->w, 1000);
    advance($this->w, makeOrder($this->w, 2000), OrderStatus::Assigned);
    advance($this->w, makeOrder($this->w, 2000), OrderStatus::Assigned);
    advance($this->w, makeOrder($this->w, 3000), OrderStatus::OnTheWay);
    advance($this->w, makeOrder($this->w, 4000), OrderStatus::Delivered);
    advance($this->w, makeOrder($this->w, 5000), OrderStatus::Failed);
    $vehicle = $this->w['driver']->vehicle_type->value;

    expect((new StreetNow($this->w['admin']))->scene())->toBe([
        'new' => 1,
        'assigned' => [[$vehicle, 2]],
        'picked_up' => [],
        'on_the_way' => [[$vehicle, 1]],
        'delivered' => 1,
        'failed' => 1,
    ]);
});

it('counts only today as delivered, but keeps old failures until somebody decides', function () {
    advance($this->w, makeOrder($this->w, 4000), OrderStatus::Delivered);
    advance($this->w, makeOrder($this->w, 5000), OrderStatus::Failed);
    $this->travel(2)->days();

    expect((new StreetNow($this->w['admin']))->scene())->toMatchArray(['delivered' => 0, 'failed' => 1]);
});

it('shows a merchant only the orders of their own shop', function () {
    makeOrder($this->w, 1000);
    $foreign = makeOrder($this->w, 2000);
    $foreign->forceFill(['merchant_id' => Merchant::factory()->create()->id])->save();

    expect((new StreetNow($this->w['merchantUser']))->scene()['new'])->toBe(1)
        ->and((new StreetNow($this->w['admin']))->scene()['new'])->toBe(2);
});
