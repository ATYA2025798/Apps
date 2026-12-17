<?php

use App\Actions\Orders\AssignOrder;
use App\Actions\Orders\CreateOrder;
use App\Actions\Orders\TransitionOrder;
use App\Enums\FeePayer;
use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Models\Driver;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\User;
use App\Models\Zone;
use Carbon\CarbonImmutable;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(function () {
        $this->seed(RolesSeeder::class);
        // Thursday 2026-12-17, 10:00 Gaza time.
        Date::setTestNow(CarbonImmutable::parse('2026-12-17 10:00', 'Asia/Gaza'));
    })
    ->afterEach(fn () => Date::setTestNow())
    ->in('Feature');

function userWithRole(Role $role, array $attrs = []): User
{
    return User::factory()->create($attrs)->assignRole($role->value);
}

/**
 * A delivery company with one zone (fee 10 ₪), one merchant (fee paid by the customer unless overridden),
 * its portal user, an admin, a dispatcher and one available driver (commission 40 %) with his app login.
 *
 * @return array{zone: Zone, merchant: Merchant, merchantUser: User, admin: User, dispatcher: User, driver: Driver, driverUser: User}
 */
function wassel(array $merchantAttrs = [], array $driverAttrs = []): array
{
    $zone = Zone::factory()->create(['name' => 'الرمال', 'delivery_fee' => 1000]);
    $merchant = Merchant::factory()->create($merchantAttrs + ['zone_id' => $zone->id]);
    $merchantUser = userWithRole(Role::Merchant, ['merchant_id' => $merchant->id]);
    $admin = userWithRole(Role::Admin);
    $dispatcher = userWithRole(Role::Dispatcher);
    $driver = Driver::factory()->withUser()->create($driverAttrs + ['name' => 'سامر أحمد الكحلوت', 'commission_percent' => 40]);

    return ['zone' => $zone, 'merchant' => $merchant->refresh(), 'merchantUser' => $merchantUser, 'admin' => $admin,
        'dispatcher' => $dispatcher, 'driver' => $driver->refresh(), 'driverUser' => $driver->user];
}

/** Create an order (COD in agorot). */
function makeOrder(array $w, int $cod = 5000, array $over = []): Order
{
    static $n = 0;
    $n++;

    return app(CreateOrder::class)->handle($w['merchant'], $over + [
        'customer_phone' => '05970000'.str_pad((string) ($n % 100), 2, '0', STR_PAD_LEFT),
        'customer_name' => 'زبون '.$n,
        'zone_id' => $w['zone']->id,
        'address_description' => 'قرب مسجد النور، الطابق الثاني',
        'cod_amount' => $cod,
    ], $w['dispatcher'])['order'];
}

/** Drive an order to a status through the real actions (assign → picked_up → on_the_way → delivered|failed). */
function advance(array $w, Order $order, OrderStatus $to, array $data = []): Order
{
    $t = app(TransitionOrder::class);
    if (in_array($order->status, [OrderStatus::New, OrderStatus::Failed], true)) {
        $order = app(AssignOrder::class)->handle($order, $w['driver']->refresh(), $w['dispatcher']);
    }
    if ($to === OrderStatus::Assigned) {
        return $order;
    }
    if ($order->status === OrderStatus::Assigned) {
        $order = $t->handle($order, OrderStatus::PickedUp, $w['driverUser'])['order'];
    }
    if ($to === OrderStatus::PickedUp) {
        return $order;
    }
    if ($order->status === OrderStatus::PickedUp) {
        $order = $t->handle($order, OrderStatus::OnTheWay, $w['driverUser'])['order'];
    }
    if ($to === OrderStatus::OnTheWay) {
        return $order;
    }
    $data += $to === OrderStatus::Delivered ? ['recipient_name' => 'المستلم'] : ['reason' => 'no_answer'];

    return $t->handle($order, $to, $w['driverUser'], $data)['order'];
}

function feePayer(string $v): FeePayer
{
    return FeePayer::from($v);
}
