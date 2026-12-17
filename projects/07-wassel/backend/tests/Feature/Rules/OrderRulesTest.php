<?php

use App\Actions\Drivers\RecordDriverLocation;
use App\Actions\Drivers\SetAvailability;
use App\Actions\Orders\AssignOrder;
use App\Actions\Orders\CreateOrder;
use App\Actions\Orders\ReturnOrder;
use App\Actions\Orders\TransitionOrder;
use App\Actions\Orders\UnassignOrder;
use App\Enums\DriverStatus;
use App\Enums\FailureReason;
use App\Enums\OrderStatus;
use App\Events\DriverMoved;
use App\Events\OrderChanged;
use App\Exceptions\BusinessRuleException;
use App\Models\Address;
use App\Models\Customer;
use App\Models\Driver;
use App\Models\DriverLocation;
use App\Models\Order;
use App\Models\Zone;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;

// ---------- creation, customers and descriptive addresses ----------

it('creates an order with a number, a tracking token and a "new" event', function () {
    $w = wassel();
    $o = makeOrder($w, 4500);

    expect($o->number)->toMatch('/^W-\d{6}$/')
        ->and(strlen($o->tracking_token))->toBe(32)
        ->and($o->status)->toBe(OrderStatus::New)
        ->and($o->delivery_fee)->toBe(1000)
        ->and($o->events()->count())->toBe(1);
});

it('saves the customer address and counts its uses; the same text is reused', function () {
    $w = wassel();
    $a = makeOrder($w, 1000, ['customer_phone' => '0597111111']);
    $b = makeOrder($w, 1000, ['customer_phone' => '0597111111']);

    expect($a->address_id)->toBe($b->address_id)
        ->and(Customer::query()->where('phone', '0597111111')->count())->toBe(1)
        ->and(Address::query()->find($a->address_id)->uses_count)->toBe(2);
});

it('picks a saved address by id, but never another customer\'s address', function () {
    $w = wassel();
    $first = makeOrder($w, 1000, ['customer_phone' => '0597222222']);
    $again = makeOrder($w, 1000, ['customer_phone' => '0597222222', 'address_id' => $first->address_id, 'zone_id' => null, 'address_description' => null]);
    expect($again->address_id)->toBe($first->address_id);

    expect(fn () => makeOrder($w, 1000, ['customer_phone' => '0597333333', 'address_id' => $first->address_id]))
        ->toThrow(BusinessRuleException::class);
});

it('stores an optional pin with the descriptive address', function () {
    $w = wassel();
    $o = makeOrder($w, 1000, ['lat' => 31.52, 'lng' => 34.44]);
    expect($o->address->hasPin())->toBeTrue()->and($o->address->mapsUrl())->toContain('31.52,34.44');
});

it('requires a description and an active zone', function () {
    $w = wassel();
    expect(fn () => makeOrder($w, 1000, ['address_description' => ' ']))->toThrow(BusinessRuleException::class);
    $closed = Zone::factory()->create(['is_active' => false]);
    expect(fn () => makeOrder($w, 1000, ['zone_id' => $closed->id]))->toThrow(BusinessRuleException::class);
});

it('is idempotent by client_uuid', function () {
    $w = wassel();
    $uuid = (string) Str::uuid();
    $a = makeOrder($w, 1000, ['client_uuid' => $uuid]);
    $r = app(CreateOrder::class)->handle($w['merchant'], ['client_uuid' => $uuid, 'customer_phone' => '0597000000', 'cod_amount' => 1, 'zone_id' => $w['zone']->id, 'address_description' => 'x x x x x']);
    expect($r['created'])->toBeFalse()->and($r['order']->id)->toBe($a->id)->and(Order::query()->count())->toBe(1);
});

it('refuses orders for a suspended merchant', function () {
    $w = wassel(['is_active' => false]);
    expect(fn () => makeOrder($w))->toThrow(BusinessRuleException::class);
});

// ---------- assignment ----------

it('assigning makes the driver busy; finishing makes him available again', function () {
    $w = wassel();
    $o = advance($w, makeOrder($w), OrderStatus::Assigned);
    expect($o->driver_id)->toBe($w['driver']->id)->and($w['driver']->refresh()->status)->toBe(DriverStatus::Busy);

    advance($w, $o, OrderStatus::Delivered);
    expect($w['driver']->refresh()->status)->toBe(DriverStatus::Available);
});

it('cannot assign to an offline or suspended driver', function () {
    $w = wassel();
    $off = Driver::factory()->offline()->create();
    $inactive = Driver::factory()->create(['is_active' => false]);
    $o = makeOrder($w);
    expect(fn () => app(AssignOrder::class)->handle($o, $off, $w['dispatcher']))->toThrow(BusinessRuleException::class);
    expect(fn () => app(AssignOrder::class)->handle($o, $inactive, $w['dispatcher']))->toThrow(BusinessRuleException::class);
});

it('cannot assign an order already picked up or delivered', function () {
    $w = wassel();
    $o = advance($w, makeOrder($w), OrderStatus::PickedUp);
    $other = Driver::factory()->create();
    expect(fn () => app(AssignOrder::class)->handle($o, $other, $w['dispatcher']))->toThrow(BusinessRuleException::class);
});

it('re-assigns to another driver and frees the first one', function () {
    $w = wassel();
    $o = advance($w, makeOrder($w), OrderStatus::Assigned);
    $other = Driver::factory()->create();
    app(AssignOrder::class)->handle($o, $other, $w['dispatcher']);

    expect($o->refresh()->driver_id)->toBe($other->id)
        ->and($w['driver']->refresh()->status)->toBe(DriverStatus::Available)
        ->and($other->refresh()->status)->toBe(DriverStatus::Busy);
});

it('unassigns an order that was not picked up yet', function () {
    $w = wassel();
    $o = advance($w, makeOrder($w), OrderStatus::Assigned);
    $o = app(UnassignOrder::class)->handle($o, $w['dispatcher']);
    expect($o->status)->toBe(OrderStatus::New)->and($o->driver_id)->toBeNull()
        ->and($w['driver']->refresh()->status)->toBe(DriverStatus::Available);

    $p = advance($w, makeOrder($w), OrderStatus::PickedUp);
    expect(fn () => app(UnassignOrder::class)->handle($p, $w['dispatcher']))->toThrow(BusinessRuleException::class);
});

// ---------- driver steps ----------

it('moves only one step at a time', function () {
    $w = wassel();
    $o = advance($w, makeOrder($w), OrderStatus::Assigned);
    expect(fn () => app(TransitionOrder::class)->handle($o, OrderStatus::Delivered, $w['driverUser'], ['recipient_name' => 'x']))
        ->toThrow(BusinessRuleException::class);
    expect(fn () => app(TransitionOrder::class)->handle($o, OrderStatus::OnTheWay, $w['driverUser']))
        ->toThrow(BusinessRuleException::class);
});

it('stamps a timestamp for each status and records every event', function () {
    $w = wassel();
    $o = advance($w, makeOrder($w), OrderStatus::Delivered);

    expect($o->assigned_at)->not->toBeNull()
        ->and($o->picked_up_at)->not->toBeNull()
        ->and($o->on_the_way_at)->not->toBeNull()
        ->and($o->delivered_at)->not->toBeNull()
        ->and($o->events()->pluck('status')->map->value->all())->toBe(['new', 'assigned', 'picked_up', 'on_the_way', 'delivered']);
});

it('delivery needs the recipient name and creates the proof', function () {
    $w = wassel();
    $o = advance($w, makeOrder($w), OrderStatus::OnTheWay);
    expect(fn () => app(TransitionOrder::class)->handle($o, OrderStatus::Delivered, $w['driverUser'], []))->toThrow(BusinessRuleException::class);

    $o = app(TransitionOrder::class)->handle($o->refresh(), OrderStatus::Delivered, $w['driverUser'], ['recipient_name' => 'أم محمد', 'photo_path' => 'proofs/1/a.jpg'])['order'];
    expect($o->proof->recipient_name)->toBe('أم محمد')->and($o->proof->photo_path)->toBe('proofs/1/a.jpg');
});

it('failure needs a reason from the list; "other" needs a note', function () {
    $w = wassel();
    $o = advance($w, makeOrder($w), OrderStatus::OnTheWay);
    $t = app(TransitionOrder::class);
    expect(fn () => $t->handle($o, OrderStatus::Failed, $w['driverUser'], []))->toThrow(BusinessRuleException::class);
    expect(fn () => $t->handle($o->refresh(), OrderStatus::Failed, $w['driverUser'], ['reason' => 'bad']))->toThrow(BusinessRuleException::class);
    expect(fn () => $t->handle($o->refresh(), OrderStatus::Failed, $w['driverUser'], ['reason' => 'other']))->toThrow(BusinessRuleException::class);

    $o = $t->handle($o->refresh(), OrderStatus::Failed, $w['driverUser'], ['reason' => 'wrong_address', 'note' => 'العمارة غير موجودة'])['order'];
    expect($o->failure_reason)->toBe(FailureReason::WrongAddress)->and($o->events()->reorder()->latest('id')->first()->reason)->toBe(FailureReason::WrongAddress);
});

it('a driver may report failure before leaving (picked_up → failed)', function () {
    $w = wassel();
    $o = advance($w, makeOrder($w), OrderStatus::PickedUp);
    $o = app(TransitionOrder::class)->handle($o, OrderStatus::Failed, $w['driverUser'], ['reason' => 'postponed'])['order'];
    expect($o->status)->toBe(OrderStatus::Failed);
});

it('two failed attempts return the order automatically (spec §3)', function () {
    $w = wassel();
    $o = advance($w, makeOrder($w), OrderStatus::Failed);
    expect($o->status)->toBe(OrderStatus::Failed)->and($o->attempts)->toBe(1);

    $o = advance($w, $o, OrderStatus::Failed); // re-assigned, second attempt
    expect($o->status)->toBe(OrderStatus::Returned)->and($o->attempts)->toBe(2)->and($o->returned_at)->not->toBeNull()
        ->and($o->events()->pluck('status')->map->value->all())->toContain('returned');
});

it('a dispatcher can return a failed order after one attempt, but not an active one', function () {
    $w = wassel();
    $o = advance($w, makeOrder($w), OrderStatus::Failed);
    $o = app(ReturnOrder::class)->handle($o, $w['dispatcher']);
    expect($o->status)->toBe(OrderStatus::Returned);

    $a = advance($w, makeOrder($w), OrderStatus::Assigned);
    expect(fn () => app(ReturnOrder::class)->handle($a, $w['dispatcher']))->toThrow(BusinessRuleException::class);
});

it('replaying the same client_uuid does not apply the update twice', function () {
    $w = wassel();
    $o = advance($w, makeOrder($w), OrderStatus::Assigned);
    $uuid = (string) Str::uuid();
    $t = app(TransitionOrder::class);
    $r1 = $t->handle($o, OrderStatus::PickedUp, $w['driverUser'], ['client_uuid' => $uuid]);
    $r2 = $t->handle($o->refresh(), OrderStatus::PickedUp, $w['driverUser'], ['client_uuid' => $uuid]);

    expect($r1['replayed'])->toBeFalse()->and($r2['replayed'])->toBeTrue()
        ->and($o->events()->where('status', 'picked_up')->count())->toBe(1);
});

it('keeps the device time of an offline update (within 3 days, never in the future)', function () {
    $w = wassel();
    $o = advance($w, makeOrder($w), OrderStatus::Assigned);
    $t = app(TransitionOrder::class);
    $t->handle($o, OrderStatus::PickedUp, $w['driverUser'], ['happened_at' => now()->subMinutes(20)->toIso8601String()]);
    expect($o->refresh()->picked_up_at->diffInMinutes(now()))->toBeGreaterThanOrEqual(19);

    $t->handle($o, OrderStatus::OnTheWay, $w['driverUser'], ['happened_at' => now()->addHour()->toIso8601String()]);
    expect($o->refresh()->on_the_way_at->equalTo(now()))->toBeTrue();
});

it('broadcasts status changes after commit', function () {
    Event::fake([OrderChanged::class]);
    $w = wassel();
    advance($w, makeOrder($w), OrderStatus::PickedUp);
    Event::assertDispatched(OrderChanged::class, 3);
});

// ---------- availability ----------

it('the "available" switch: cannot go offline while carrying orders', function () {
    $w = wassel();
    $set = app(SetAvailability::class);
    expect($set->handle($w['driver'], false)->status)->toBe(DriverStatus::Offline);
    expect($set->handle($w['driver'], true)->status)->toBe(DriverStatus::Available);

    advance($w, makeOrder($w), OrderStatus::Assigned);
    expect(fn () => $set->handle($w['driver']->refresh(), false))->toThrow(BusinessRuleException::class);
    expect($set->handle($w['driver']->refresh(), true)->status)->toBe(DriverStatus::Busy);
});

// ---------- location: acceptance "تتبع الموقع يتوقف تلقائياً خارج حالة on_the_way" ----------

it('location is ignored when no order is on the way', function () {
    $w = wassel();
    advance($w, makeOrder($w), OrderStatus::PickedUp);
    $r = app(RecordDriverLocation::class)->handle($w['driver']->refresh(), 31.5, 34.45);

    expect($r['tracking'])->toBeFalse()->and($r['stored'])->toBeFalse()
        ->and(DriverLocation::query()->count())->toBe(0)
        ->and($w['driver']->refresh()->last_lat)->toBeNull();
});

it('location is stored while on the way and broadcast', function () {
    Event::fake([DriverMoved::class]);
    $w = wassel();
    $o = advance($w, makeOrder($w), OrderStatus::OnTheWay);
    $r = app(RecordDriverLocation::class)->handle($w['driver']->refresh(), 31.51, 34.45, 12);

    expect($r)->toBe(['tracking' => true, 'interval' => 30, 'stored' => true])
        ->and(DriverLocation::query()->first()->order_id)->toBe($o->id)
        ->and($w['driver']->refresh()->last_lat)->toBe(31.51);
    Event::assertDispatched(DriverMoved::class);
});

it('tracking stops automatically when the order leaves on_the_way', function () {
    $w = wassel();
    $o = advance($w, makeOrder($w), OrderStatus::OnTheWay);
    app(RecordDriverLocation::class)->handle($w['driver']->refresh(), 31.51, 34.45);
    expect($w['driver']->refresh()->hasFreshLocation())->toBeTrue();

    advance($w, $o, OrderStatus::Delivered);
    $d = $w['driver']->refresh();
    expect($d->last_lat)->toBeNull()->and($d->last_location_at)->toBeNull();
    expect(app(RecordDriverLocation::class)->handle($d, 31.52, 34.46)['tracking'])->toBeFalse();
    expect(DriverLocation::query()->count())->toBe(1);
});

it('tracking continues while another order of the same driver is still on the way', function () {
    $w = wassel();
    $a = advance($w, makeOrder($w), OrderStatus::OnTheWay);
    advance($w, makeOrder($w), OrderStatus::OnTheWay);
    app(RecordDriverLocation::class)->handle($w['driver']->refresh(), 31.51, 34.45);
    advance($w, $a, OrderStatus::Delivered);

    expect($w['driver']->refresh()->last_lat)->toBe(31.51);
});

it('going offline clears the last location', function () {
    $w = wassel();
    $w['driver']->forceFill(['last_lat' => 31.5, 'last_lng' => 34.4, 'last_location_at' => now()])->save();
    app(SetAvailability::class)->handle($w['driver'], false);
    expect($w['driver']->refresh()->last_lat)->toBeNull();
});

it('prunes old location points', function () {
    $w = wassel();
    DriverLocation::query()->create(['driver_id' => $w['driver']->id, 'lat' => 31.5, 'lng' => 34.4, 'recorded_at' => now()->subDays(8)]);
    DriverLocation::query()->create(['driver_id' => $w['driver']->id, 'lat' => 31.5, 'lng' => 34.4, 'recorded_at' => now()->subDay()]);
    $this->artisan('wassel:prune-locations')->assertSuccessful();
    expect(DriverLocation::query()->count())->toBe(1);
});
