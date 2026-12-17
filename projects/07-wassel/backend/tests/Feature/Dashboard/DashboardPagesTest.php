<?php

use App\Actions\Drivers\RecordDriverLocation;
use App\Actions\Orders\CreateOrder;
use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Filament\Pages\DispatchBoard;
use App\Filament\Pages\LiveMap;
use App\Filament\Resources\Drivers\DriverResource;
use App\Filament\Resources\DriverSettlements\Pages\ListDriverSettlements;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\Users\UserResource;
use App\Models\Merchant;
use App\Models\MerchantSettlement;
use App\Models\Order;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->w = wassel();
    $this->delivered = advance($this->w, makeOrder($this->w, 5000), OrderStatus::Delivered);
    $this->failed = advance($this->w, makeOrder($this->w, 2000), OrderStatus::Failed);
    $this->fresh = makeOrder($this->w, 3000);
});

it('renders every dashboard page for an admin', function (string $url) {
    $this->actingAs($this->w['admin'])->get($url)->assertOk();
})->with([
    '/admin', '/admin/dispatch-board', '/admin/live-map', '/admin/orders', '/admin/customers', '/admin/merchants', '/admin/drivers',
    '/admin/zones', '/admin/driver-settlements', '/admin/merchant-settlements', '/admin/reports', '/admin/users',
]);

it('renders an order with its timeline and a driver settlement', function () {
    $this->actingAs($this->w['admin'])->get('/admin/orders/'.$this->delivered->id)->assertOk()->assertSee($this->delivered->number);
    $s = $this->w['driver']->openSettlement()->first();
    $this->actingAs($this->w['dispatcher'])->get('/admin/driver-settlements/'.$s->id)->assertOk();
});

it('a dispatcher works the board but cannot manage users or pay merchants', function () {
    $d = $this->w['dispatcher'];
    $this->actingAs($d)->get('/admin/dispatch-board')->assertOk()->assertSee($this->fresh->number);
    $this->actingAs($d)->get('/admin/users')->assertForbidden();
    expect($d->can('create', MerchantSettlement::class))->toBeFalse();
});

it('a merchant sees only his own orders and no operations pages', function () {
    $other = Merchant::factory()->create();
    $foreign = app(CreateOrder::class)->handle($other, [
        'customer_phone' => '0597999999', 'zone_id' => $this->w['zone']->id, 'address_description' => 'قرب الدوار الكبير', 'cod_amount' => 100,
    ])['order'];
    $m = $this->w['merchantUser'];

    $this->actingAs($m)->get('/admin/orders')->assertOk()->assertSee($this->fresh->number)->assertDontSee($foreign->number);
    $this->actingAs($m)->get('/admin/orders/'.$foreign->id)->assertNotFound();
    $this->actingAs($m)->get('/admin/dispatch-board')->assertForbidden();
    $this->actingAs($m)->get('/admin/live-map')->assertForbidden();
    $this->actingAs($m)->get('/admin/drivers')->assertForbidden();
    $this->actingAs($m)->get('/admin/driver-settlements')->assertForbidden();
    $this->actingAs($m)->get('/admin/merchant-settlements')->assertOk();
});

it('drivers cannot use the dashboard', function () {
    $this->actingAs($this->w['driverUser'])->get('/admin')->assertForbidden();
});

it('assigns from the dispatch board (drag-and-drop target)', function () {
    Livewire::actingAs($this->w['dispatcher'])->test(DispatchBoard::class)
        ->call('assign', $this->fresh->id, $this->w['driver']->id)
        ->assertHasNoErrors();
    expect($this->fresh->refresh()->status)->toBe(OrderStatus::Assigned);
});

it('the board shows a business-rule error instead of failing', function () {
    $this->w['driver']->update(['status' => 'offline']);
    Livewire::actingAs($this->w['dispatcher'])->test(DispatchBoard::class)
        ->call('assign', $this->fresh->id, $this->w['driver']->id)
        ->assertNotified();
    expect($this->fresh->refresh()->status)->toBe(OrderStatus::New);
});

it('returns a failed order from the board', function () {
    Livewire::actingAs($this->w['dispatcher'])->test(DispatchBoard::class)->call('returnOrder', $this->failed->id);
    expect($this->failed->refresh()->status)->toBe(OrderStatus::Returned);
});

it('a merchant cannot call board actions', function () {
    Livewire::actingAs($this->w['merchantUser'])->test(DispatchBoard::class)->assertForbidden();
});

it('creates an order from the dashboard with a new descriptive address', function () {
    Livewire::actingAs($this->w['dispatcher'])->test(ListOrders::class)
        ->callAction('create', [
            'merchant_id' => $this->w['merchant']->id, 'customer_phone' => '0597123456', 'customer_name' => 'زبون اللوحة',
            'zone_id' => $this->w['zone']->id, 'address_description' => 'خلف مدرسة الهدى، الطابق الأول', 'cod' => 45.5, 'fee_payer' => 'customer',
        ])->assertHasNoActionErrors();

    $o = Order::query()->latest('id')->first();
    expect($o->cod_amount)->toBe(4550)->and($o->customer->phone)->toBe('0597123456')->and($o->address->description)->toContain('مدرسة الهدى');
});

it('a merchant creates an order for his own store from the portal', function () {
    Livewire::actingAs($this->w['merchantUser'])->test(ListOrders::class)
        ->callAction('create', ['customer_phone' => '0597654321', 'zone_id' => $this->w['zone']->id, 'address_description' => 'مقابل صيدلية الشفاء', 'cod' => 20])
        ->assertHasNoActionErrors();
    expect(Order::query()->latest('id')->first()->merchant_id)->toBe($this->w['merchant']->id);
});

it('closes a driver settlement from the list', function () {
    $s = $this->w['driver']->openSettlement()->first();
    Livewire::actingAs($this->w['dispatcher'])->test(ListDriverSettlements::class)
        ->callTableAction('close', $s, ['received' => 50, 'notes' => 'نقص'])
        ->assertHasNoTableActionErrors();
    expect($s->refresh()->received_amount)->toBe(5000)->and($s->difference)->toBe(-600);
});

it('the live map lists only drivers on the way with a fresh position', function () {
    $o = advance($this->w, makeOrder($this->w), OrderStatus::OnTheWay);
    app(RecordDriverLocation::class)->handle($this->w['driver']->refresh(), 31.51, 34.45);
    $points = Livewire::actingAs($this->w['dispatcher'])->test(LiveMap::class)->instance()->points();
    expect($points['drivers'])->toHaveCount(1)->and($points['drivers'][0]['orders'])->toContain($o->number);

    advance($this->w, $o, OrderStatus::Delivered);
    $points = Livewire::actingAs($this->w['dispatcher'])->test(LiveMap::class)->instance()->points();
    expect($points['drivers'])->toHaveCount(0);
});

it('admin creates a merchant portal user linked to a merchant', function () {
    UserResource::save(['name' => 'تاجر', 'phone' => '0591234567', 'role' => 'merchant', 'merchant_id' => $this->w['merchant']->id, 'password' => 'password1', 'is_active' => true]);
    $u = User::query()->where('phone', '0591234567')->first();
    expect($u->isMerchant())->toBeTrue()->and($u->merchant_id)->toBe($this->w['merchant']->id);
});

it('creating a driver also creates his app login', function () {
    $this->actingAs($this->w['admin']);
    $d = DriverResource::save(['name' => 'سائق جديد', 'phone' => '0597770000', 'vehicle_type' => 'car', 'commission_percent' => 30, 'password' => 'secret123', 'is_active' => true]);
    expect($d->user->hasRole(Role::Driver->value))->toBeTrue()->and($d->status->value)->toBe('offline');
});

// UI review (2026-12-17): Filament badges (status, timeline) clipped Arabic labels — Cairo is 1.874em tall but the
// badge line height was 1.333 with overflow:hidden. Every panel page now carries an unlayered override.
it('gives badges a line height tall enough for Cairo on the order page', function () {
    $this->actingAs($this->w['admin'])->get('/admin/orders/'.$this->delivered->id)->assertOk()
        ->assertSee('.fi-badge, .fi-badge .fi-badge-label-ctn, .fi-badge .fi-badge-label { line-height: 1.9; }', false)
        ->assertSee(OrderStatus::Delivered->label());
});
