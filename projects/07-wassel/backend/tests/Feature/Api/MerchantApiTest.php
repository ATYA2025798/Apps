<?php

use App\Actions\Orders\CreateOrder;
use App\Actions\Settlements\CloseDriverSettlement;
use App\Actions\Settlements\CreateMerchantSettlement;
use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Models\Customer;
use App\Models\Merchant;
use App\Models\Order;
use App\Support\Clock;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->w = wassel();
    Sanctum::actingAs($this->w['merchantUser']);
});

function orderPayload(array $w, array $over = []): array
{
    return $over + [
        'client_uuid' => (string) Str::uuid(),
        'customer_phone' => '0597101010', 'customer_name' => 'أم يوسف',
        'zone_id' => $w['zone']->id, 'address_description' => 'قرب دوار الكويت، عمارة 4، الطابق الثالث',
        'cod_amount' => 7500, 'goods_value' => 7500,
    ];
}

it('a merchant signs in for API access', function () {
    auth()->forgetGuards();
    $this->postJson('/api/v1/auth/login', ['phone' => $this->w['merchantUser']->phone, 'password' => 'password'])
        ->assertOk()->assertJsonPath('user.merchant.id', $this->w['merchant']->id);
});

it('creates an order (201) and repeats idempotently (200)', function () {
    $p = orderPayload($this->w);
    $r = $this->postJson('/api/v1/merchant/orders', $p)->assertCreated()
        ->assertJsonPath('data.status', 'new')
        ->assertJsonPath('data.delivery_fee', 1000)
        ->assertJsonPath('data.amount_to_collect', 8500)
        ->assertJsonPath('data.driver_commission', null);
    expect($r->json('data.tracking_url'))->toContain('/t/');

    $this->postJson('/api/v1/merchant/orders', $p)->assertOk()->assertJsonPath('data.id', $r->json('data.id'));
    expect(Order::query()->count())->toBe(1);
});

it('validates the order', function () {
    $this->postJson('/api/v1/merchant/orders', ['customer_phone' => '123'])->assertStatus(422)
        ->assertJsonValidationErrors(['customer_phone', 'cod_amount', 'zone_id', 'address_description']);
    $this->postJson('/api/v1/merchant/orders', orderPayload($this->w, ['lat' => 31.5]))->assertStatus(422)->assertJsonValidationErrors('lng');
    $this->postJson('/api/v1/merchant/orders', orderPayload($this->w, ['fee_payer' => 'driver']))->assertStatus(422)->assertJsonValidationErrors('fee_payer');
});

it('uses a saved address via lookup', function () {
    $this->postJson('/api/v1/merchant/orders', orderPayload($this->w))->assertCreated();
    $lookup = $this->getJson('/api/v1/merchant/customers/lookup?phone=0597101010')->assertOk()
        ->assertJsonPath('data.name', 'أم يوسف')->assertJsonPath('data.addresses.0.uses_count', 1);
    $addressId = $lookup->json('data.addresses.0.id');

    $this->postJson('/api/v1/merchant/orders', ['client_uuid' => (string) Str::uuid(), 'customer_phone' => '0597101010', 'address_id' => $addressId, 'cod_amount' => 100])
        ->assertCreated()->assertJsonPath('data.address.id', $addressId);
    $this->getJson('/api/v1/merchant/customers/lookup?phone=0597101010')->assertJsonPath('data.addresses.0.uses_count', 2);
});

it('lookup does not reveal customers of other merchants', function () {
    $other = Merchant::factory()->create();
    app(CreateOrder::class)->handle($other, orderPayload($this->w, ['customer_phone' => '0597202020']));
    $this->getJson('/api/v1/merchant/customers/lookup?phone=0597202020')->assertOk()->assertJsonPath('data', null);
});

it('lists only own orders and hides other merchants\' orders', function () {
    $mine = makeOrder($this->w);
    $other = Merchant::factory()->create();
    $theirs = app(CreateOrder::class)->handle($other, orderPayload($this->w))['order'];

    $ids = collect($this->getJson('/api/v1/merchant/orders')->assertOk()->json('data'))->pluck('id');
    expect($ids->all())->toBe([$mine->id]);
    $this->getJson('/api/v1/merchant/orders/'.$theirs->id)->assertForbidden();
    $this->getJson('/api/v1/merchant/orders/'.$mine->id)->assertOk()->assertJsonStructure(['data' => ['events']]);
    $this->getJson('/api/v1/merchant/orders?status=new')->assertOk()->assertJsonCount(1, 'data');
});

it('another merchant cannot reuse my client_uuid', function () {
    $p = orderPayload($this->w);
    $this->postJson('/api/v1/merchant/orders', $p)->assertCreated();
    $other = Merchant::factory()->create();
    $u = userWithRole(Role::Merchant, ['merchant_id' => $other->id]);
    Sanctum::actingAs($u);
    $this->postJson('/api/v1/merchant/orders', $p)->assertStatus(422)->assertJsonValidationErrors('client_uuid');
});

it('lists own settlements', function () {
    advance($this->w, makeOrder($this->w), OrderStatus::Delivered);
    $s = $this->w['driver']->openSettlement()->first();
    app(CloseDriverSettlement::class)->handle($s, $s->expected_handover, $this->w['dispatcher']);
    app(CreateMerchantSettlement::class)->handle($this->w['merchant'], Clock::today(), Clock::today());

    $this->getJson('/api/v1/merchant/settlements')->assertOk()->assertJsonPath('data.0.payable', 5000)->assertJsonPath('data.0.status', 'pending');
});

it('driver endpoints are closed to merchants', function () {
    $this->getJson('/api/v1/driver/orders')->assertForbidden();
    $this->postJson('/api/v1/driver/location', ['lat' => 1, 'lng' => 1])->assertForbidden();
});

it('a merchant user without a store cannot sign in or order', function () {
    $u = userWithRole(Role::Merchant, ['merchant_id' => null]);
    Sanctum::actingAs($u);
    $this->postJson('/api/v1/merchant/orders', orderPayload($this->w))->assertForbidden();
});

// E2E 2026-12-17: a second merchant who only knew a phone number could reuse another merchant's saved
// address by id (the response then revealed it) and rename that customer for everyone.
it('a merchant cannot reuse or rename another merchant\'s customer', function () {
    $first = $this->postJson('/api/v1/merchant/orders', orderPayload($this->w))->assertCreated();
    $addressId = $first->json('data.address.id');

    $other = Merchant::factory()->create(['zone_id' => $this->w['zone']->id]);
    Sanctum::actingAs(userWithRole(Role::Merchant, ['merchant_id' => $other->id]));

    $this->getJson('/api/v1/merchant/customers/lookup?phone=0597101010')->assertOk()->assertJsonPath('data', null);
    $this->postJson('/api/v1/merchant/orders', ['customer_phone' => '0597101010', 'customer_name' => 'اسم آخر', 'address_id' => $addressId, 'cod_amount' => 1000])
        ->assertStatus(422)->assertJsonValidationErrors('address_id');

    // A new descriptive address is fine, but the existing customer's name stays as it was.
    $this->postJson('/api/v1/merchant/orders', orderPayload($this->w, ['customer_name' => 'اسم آخر', 'address_description' => 'عند صيدلية الشفاء، الطابق الأول']))
        ->assertCreated();
    expect(Customer::query()->where('phone', '0597101010')->value('name'))->toBe('أم يوسف');

    // The merchant who already delivered to the customer keeps both abilities.
    Sanctum::actingAs($this->w['merchantUser']);
    $this->postJson('/api/v1/merchant/orders', ['customer_phone' => '0597101010', 'customer_name' => 'أم يوسف الزين', 'address_id' => $addressId, 'cod_amount' => 1000])
        ->assertCreated();
    expect(Customer::query()->where('phone', '0597101010')->value('name'))->toBe('أم يوسف الزين');
});
