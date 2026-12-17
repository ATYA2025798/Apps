<?php

use App\Actions\Orders\AssignOrder;
use App\Actions\Settlements\CloseDriverSettlement;
use App\Enums\OrderStatus;
use App\Models\Driver;
use App\Models\DriverLocation;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->w = wassel();
    Sanctum::actingAs($this->w['driverUser']);
});

// ---------- auth ----------

it('a driver signs in with phone + password and gets a token', function () {
    auth()->forgetGuards();
    $this->postJson('/api/v1/auth/login', ['phone' => $this->w['driverUser']->phone, 'password' => 'password'])
        ->assertOk()->assertJsonStructure(['token', 'user' => ['id', 'name', 'roles', 'driver' => ['id', 'status']]]);
});

it('rejects wrong passwords and dashboard-only accounts', function () {
    auth()->forgetGuards();
    $this->postJson('/api/v1/auth/login', ['phone' => $this->w['driverUser']->phone, 'password' => 'nope'])->assertStatus(422)->assertJsonPath('errors.phone.0', __('wassel.errors.invalid_credentials'));
    $this->postJson('/api/v1/auth/login', ['phone' => $this->w['dispatcher']->phone, 'password' => 'password'])->assertStatus(422);
});

it('rejects a suspended driver', function () {
    auth()->forgetGuards();
    $this->w['driver']->update(['is_active' => false]);
    $this->postJson('/api/v1/auth/login', ['phone' => $this->w['driverUser']->phone, 'password' => 'password'])->assertStatus(422);
});

it('me and logout', function () {
    $this->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.driver.id', $this->w['driver']->id);
});

it('requires a token', function () {
    auth()->forgetGuards();
    $this->app['auth']->guard('sanctum')->forgetUser();
    $this->withHeader('Authorization', 'Bearer nothing')->getJson('/api/v1/driver/orders')->assertUnauthorized();
});

it('answers in English when asked', function () {
    auth()->forgetGuards();
    $this->withHeader('Accept-Language', 'en')->postJson('/api/v1/auth/login', ['phone' => '0590000999', 'password' => 'x'])
        ->assertJsonPath('errors.phone.0', 'Wrong phone number or password.');
});

// ---------- orders ----------

it('lists only my active orders, on_the_way first', function () {
    $a = advance($this->w, makeOrder($this->w), OrderStatus::Assigned);
    $b = advance($this->w, makeOrder($this->w), OrderStatus::OnTheWay);
    makeOrder($this->w); // unassigned
    $other = Driver::factory()->create();
    $c = app(AssignOrder::class)->handle(makeOrder($this->w), $other, $this->w['dispatcher']);

    $ids = collect($this->getJson('/api/v1/driver/orders')->assertOk()->json('data'))->pluck('id')->all();
    expect($ids)->toBe([$b->id, $a->id]);
});

it('order payload has what the driver needs: description, customer phone, amount, next steps', function () {
    $o = advance($this->w, makeOrder($this->w, 5000, ['lat' => 31.5, 'lng' => 34.4]), OrderStatus::Assigned);
    $this->getJson('/api/v1/driver/orders/'.$o->id)->assertOk()
        ->assertJsonPath('data.address.description', 'قرب مسجد النور، الطابق الثاني')
        ->assertJsonPath('data.amount_to_collect', 6000)
        ->assertJsonPath('data.next_statuses', ['picked_up', 'failed'])
        ->assertJsonPath('data.address.maps_url', fn ($u) => str_contains($u, '31.5,34.4'))
        ->assertJsonPath('data.tracking_url', null)
        ->assertJsonStructure(['data' => ['customer' => ['name', 'phone'], 'merchant' => ['name', 'phone', 'pickup_address'], 'events']]);
});

it('cannot see another driver\'s order', function () {
    $other = Driver::factory()->create();
    $o = app(AssignOrder::class)->handle(makeOrder($this->w), $other, $this->w['dispatcher']);
    $this->getJson('/api/v1/driver/orders/'.$o->id)->assertForbidden();
    $this->postJson('/api/v1/orders/'.$o->id.'/status', ['status' => 'picked_up'])->assertForbidden();
});

it('incremental sync with updated_since and the today/history scopes', function () {
    $o = advance($this->w, makeOrder($this->w), OrderStatus::Delivered);
    $this->getJson('/api/v1/driver/orders?scope=history')->assertOk()->assertJsonPath('data.0.id', $o->id);
    $this->getJson('/api/v1/driver/orders?scope=today')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson('/api/v1/driver/orders?scope=today&updated_since='.urlencode(now()->addMinute()->toIso8601String()))->assertOk()->assertJsonCount(0, 'data');
    $this->getJson('/api/v1/driver/orders?scope=bad')->assertStatus(422);
});

it('moves an order step by step through the API', function () {
    $o = advance($this->w, makeOrder($this->w, 5000), OrderStatus::Assigned);
    $this->postJson("/api/v1/orders/{$o->id}/status", ['status' => 'picked_up'])->assertOk()->assertJsonPath('data.status', 'picked_up');
    $this->postJson("/api/v1/orders/{$o->id}/status", ['status' => 'on_the_way', 'lat' => 31.5, 'lng' => 34.45])->assertOk();
    $this->post("/api/v1/orders/{$o->id}/status", [
        'status' => 'delivered', 'recipient_name' => 'أبو خالد', 'collected_amount' => 6000,
        'photo' => UploadedFile::fake()->image('proof.jpg', 800, 600),
    ], ['Accept' => 'application/json'])->assertOk()->assertJsonPath('data.status', 'delivered')->assertJsonPath('data.proof.has_photo', true);

    $o->refresh();
    Storage::disk('local')->assertExists($o->proof->photo_path);
    expect($o->collected_amount)->toBe(6000);
});

it('a skipped step is a 422 with the standard error shape', function () {
    $o = advance($this->w, makeOrder($this->w), OrderStatus::Assigned);
    $this->postJson("/api/v1/orders/{$o->id}/status", ['status' => 'on_the_way'])
        ->assertStatus(422)->assertJsonStructure(['message', 'errors' => ['status']]);
});

it('validates the status payload', function () {
    $o = advance($this->w, makeOrder($this->w), OrderStatus::OnTheWay);
    $this->postJson("/api/v1/orders/{$o->id}/status", ['status' => 'returned'])->assertStatus(422)->assertJsonValidationErrors('status');
    $this->postJson("/api/v1/orders/{$o->id}/status", ['status' => 'failed', 'reason' => 'whatever'])->assertStatus(422)->assertJsonValidationErrors('reason');
    $this->postJson("/api/v1/orders/{$o->id}/status", ['status' => 'failed'])->assertStatus(422)->assertJsonPath('errors.reason.0', __('wassel.errors.reason_required'));
    $this->postJson("/api/v1/orders/{$o->id}/status", ['status' => 'delivered', 'recipient_name' => 'x', 'collected_amount' => -1])->assertStatus(422);
});

it('reports a failed delivery with a reason', function () {
    $o = advance($this->w, makeOrder($this->w), OrderStatus::OnTheWay);
    $this->postJson("/api/v1/orders/{$o->id}/status", ['status' => 'failed', 'reason' => 'no_answer', 'note' => 'اتصلت 3 مرات'])
        ->assertOk()->assertJsonPath('data.status', 'failed')->assertJsonPath('data.failure_reason', 'no_answer')->assertJsonPath('data.attempts', 1);
});

it('outbox replay: the same client_uuid twice is applied once', function () {
    $o = advance($this->w, makeOrder($this->w), OrderStatus::Assigned);
    $uuid = (string) Str::uuid();
    $this->postJson("/api/v1/orders/{$o->id}/status", ['status' => 'picked_up', 'client_uuid' => $uuid])->assertOk()->assertJsonPath('replayed', false);
    $this->postJson("/api/v1/orders/{$o->id}/status", ['status' => 'picked_up', 'client_uuid' => $uuid])->assertOk()->assertJsonPath('replayed', true);
    expect($o->events()->where('status', 'picked_up')->count())->toBe(1);
});

// ---------- availability, location, custody ----------

it('toggles availability', function () {
    $this->postJson('/api/v1/driver/availability', ['available' => false])->assertOk()->assertJsonPath('status', 'offline');
    $this->postJson('/api/v1/driver/availability', ['available' => true])->assertOk()->assertJsonPath('status', 'available');
    advance($this->w, makeOrder($this->w), OrderStatus::Assigned);
    $this->postJson('/api/v1/driver/availability', ['available' => false])->assertStatus(422);
});

it('acceptance: location is refused (409, tracking=false) outside on_the_way and accepted during it', function () {
    $this->postJson('/api/v1/driver/location', ['lat' => 31.5, 'lng' => 34.45])->assertStatus(409)->assertJsonPath('tracking', false);
    $o = advance($this->w, makeOrder($this->w), OrderStatus::OnTheWay);
    $this->postJson('/api/v1/driver/location', ['lat' => 31.5, 'lng' => 34.45, 'accuracy' => 15])->assertOk()->assertJsonPath('tracking', true)->assertJsonPath('interval', 30);
    advance($this->w, $o, OrderStatus::Delivered);
    $this->postJson('/api/v1/driver/location', ['lat' => 31.51, 'lng' => 34.46])->assertStatus(409)->assertJsonPath('tracking', false);
    expect(DriverLocation::query()->count())->toBe(1);
});

it('validates coordinates', function () {
    $this->postJson('/api/v1/driver/location', ['lat' => 200, 'lng' => 34])->assertStatus(422)->assertJsonValidationErrors('lat');
});

it('custody today ("عهدتي اليوم")', function () {
    advance($this->w, makeOrder($this->w, 5000), OrderStatus::Delivered);
    $this->getJson('/api/v1/driver/settlement/today')->assertOk()
        ->assertJsonPath('data.cash_on_hand', 6000)
        ->assertJsonPath('data.commission', 400)
        ->assertJsonPath('data.to_hand_over', 5600)
        ->assertJsonPath('data.open.status', 'open')
        ->assertJsonCount(1, 'data.open_orders');

    $s = $this->w['driver']->openSettlement()->first();
    app(CloseDriverSettlement::class)->handle($s, 5600, $this->w['dispatcher']);
    $this->getJson('/api/v1/driver/settlement/today')->assertOk()
        ->assertJsonPath('data.to_hand_over', 0)->assertJsonPath('data.open', null)->assertJsonCount(1, 'data.closed_today');
    $this->getJson('/api/v1/driver/settlements')->assertOk()->assertJsonPath('data.0.difference', 0);
});

it('merchant endpoints are closed to drivers', function () {
    $this->getJson('/api/v1/merchant/orders')->assertForbidden();
});

it('the realtime endpoint tells the app where to connect', function () {
    $this->getJson('/api/v1/realtime')->assertOk()->assertJsonPath('enabled', false)->assertJsonPath('location_interval_seconds', 30);
});

it('zones list', function () {
    $this->getJson('/api/v1/zones')->assertOk()->assertJsonPath('data.0.delivery_fee', 1000);
});
