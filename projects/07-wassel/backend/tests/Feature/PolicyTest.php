<?php

use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Models\Customer;
use App\Models\Driver;
use App\Models\DriverSettlement;
use App\Models\Merchant;
use App\Models\MerchantSettlement;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Support\Facades\Broadcast;

beforeEach(function () {
    $this->w = wassel();
    $this->order = makeOrder($this->w);
});

it('order policy per role', function () {
    [$admin, $disp, $merch, $drv] = [$this->w['admin'], $this->w['dispatcher'], $this->w['merchantUser'], $this->w['driverUser']];
    $o = $this->order;
    $otherMerchant = userWithRole(Role::Merchant, ['merchant_id' => Merchant::factory()->create()->id]);

    expect($admin->can('view', $o))->toBeTrue()
        ->and($disp->can('assign', $o))->toBeTrue()
        ->and($merch->can('view', $o))->toBeTrue()
        ->and($merch->can('assign', $o))->toBeFalse()
        ->and($merch->can('update', $o))->toBeTrue()
        ->and($merch->can('delete', $o))->toBeTrue()
        ->and($otherMerchant->can('view', $o))->toBeFalse()
        ->and($drv->can('view', $o))->toBeFalse()
        ->and($drv->can('transition', $o))->toBeFalse();

    $o = advance($this->w, $o, OrderStatus::Assigned);
    expect($drv->can('view', $o))->toBeTrue()->and($drv->can('transition', $o))->toBeTrue()
        ->and($merch->can('update', $o))->toBeFalse()->and($merch->can('delete', $o))->toBeFalse()
        ->and($disp->can('delete', $o))->toBeTrue();

    $o = advance($this->w, $o, OrderStatus::PickedUp);
    expect($disp->can('delete', $o))->toBeFalse()->and($disp->can('assign', $o))->toBeFalse();

    $o = advance($this->w, $o, OrderStatus::Failed);
    expect($disp->can('return', $o))->toBeTrue()->and($merch->can('return', $o))->toBeFalse()->and($disp->can('assign', $o))->toBeTrue();
});

it('another driver cannot move my order', function () {
    $o = advance($this->w, $this->order, OrderStatus::Assigned);
    $other = Driver::factory()->withUser()->create();
    expect($other->refresh()->user->can('transition', $o))->toBeFalse();
});

it('a disabled account loses its rights', function () {
    $this->w['dispatcher']->update(['is_active' => false]);
    expect($this->w['dispatcher']->can('assign', $this->order))->toBeFalse()
        ->and($this->w['dispatcher']->canAccessPanel(filament()->getPanel('admin')))->toBeFalse();
});

it('reference data: admins manage, dispatchers read, merchants and drivers neither', function (string $model) {
    $record = $model::factory()->create();
    expect($this->w['admin']->can('update', $record))->toBeTrue()
        ->and($this->w['dispatcher']->can('viewAny', $model))->toBeTrue()
        ->and($this->w['dispatcher']->can('update', $record))->toBeFalse()
        ->and($this->w['merchantUser']->can('viewAny', $model))->toBeFalse()
        ->and($this->w['driverUser']->can('viewAny', $model))->toBeFalse();
})->with([Zone::class, Merchant::class, Driver::class]);

it('records with orders cannot be deleted', function () {
    expect($this->w['admin']->can('delete', $this->w['zone']))->toBeFalse()
        ->and($this->w['admin']->can('delete', $this->w['merchant']))->toBeFalse()
        ->and($this->w['admin']->can('delete', $this->order->customer))->toBeFalse()
        ->and($this->w['admin']->can('delete', Zone::factory()->create()))->toBeTrue();
});

it('a merchant may view his own store only', function () {
    expect($this->w['merchantUser']->can('view', $this->w['merchant']))->toBeTrue()
        ->and($this->w['merchantUser']->can('view', Merchant::factory()->create()))->toBeFalse();
});

it('customers: merchants see only their own customers', function () {
    $mine = $this->order->customer;
    $stranger = Customer::factory()->create();
    expect($this->w['merchantUser']->can('view', $mine))->toBeTrue()
        ->and($this->w['merchantUser']->can('view', $stranger))->toBeFalse()
        ->and($this->w['merchantUser']->can('update', $mine))->toBeFalse()
        ->and($this->w['dispatcher']->can('update', $stranger))->toBeTrue();
});

it('driver settlements: staff close, drivers read their own, never edit or delete', function () {
    advance($this->w, $this->order, OrderStatus::Delivered);
    $s = $this->w['driver']->openSettlement()->first();
    $otherDriver = Driver::factory()->withUser()->create()->refresh();

    expect($this->w['dispatcher']->can('close', $s))->toBeTrue()
        ->and($this->w['driverUser']->can('view', $s))->toBeTrue()
        ->and($this->w['driverUser']->can('close', $s))->toBeFalse()
        ->and($otherDriver->user->can('view', $s))->toBeFalse()
        ->and($this->w['admin']->can('update', $s))->toBeFalse()
        ->and($this->w['admin']->can('delete', $s))->toBeFalse()
        ->and($this->w['merchantUser']->can('viewAny', DriverSettlement::class))->toBeFalse();
});

it('merchant settlements: admins create and pay, dispatchers read, merchants read their own', function () {
    $s = MerchantSettlement::query()->forceCreate(['merchant_id' => $this->w['merchant']->id, 'period_from' => '2026-12-01', 'period_to' => '2026-12-07', 'status' => 'pending']);
    $foreign = MerchantSettlement::query()->forceCreate(['merchant_id' => Merchant::factory()->create()->id, 'period_from' => '2026-12-01', 'period_to' => '2026-12-07', 'status' => 'pending']);

    expect($this->w['admin']->can('create', MerchantSettlement::class))->toBeTrue()
        ->and($this->w['admin']->can('markPaid', $s))->toBeTrue()
        ->and($this->w['dispatcher']->can('markPaid', $s))->toBeFalse()
        ->and($this->w['dispatcher']->can('view', $s))->toBeTrue()
        ->and($this->w['merchantUser']->can('view', $s))->toBeTrue()
        ->and($this->w['merchantUser']->can('view', $foreign))->toBeFalse()
        ->and($this->w['admin']->can('delete', $s))->toBeFalse();
});

it('users: admins only, never delete yourself', function () {
    expect($this->w['admin']->can('viewAny', User::class))->toBeTrue()
        ->and($this->w['admin']->can('delete', $this->w['admin']))->toBeFalse()
        ->and($this->w['admin']->can('delete', $this->w['dispatcher']))->toBeTrue()
        ->and($this->w['dispatcher']->can('viewAny', User::class))->toBeFalse();
});

it('private dispatch channel is for staff only (routes/channels.php)', function () {
    $cb = Broadcast::driver()->getChannels()->get('dispatch');
    expect($cb)->not->toBeNull()
        ->and($cb($this->w['dispatcher']))->toBeTrue()
        ->and($cb($this->w['admin']))->toBeTrue()
        ->and($cb($this->w['merchantUser']))->toBeFalse()
        ->and($cb($this->w['driverUser']))->toBeFalse();
});
