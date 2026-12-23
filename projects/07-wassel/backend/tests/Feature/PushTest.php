<?php

use App\Actions\Orders\AssignOrder;
use App\Actions\Orders\CancelOrder;
use App\Actions\Orders\UnassignOrder;
use App\Enums\OrderStatus;
use App\Models\Driver;
use App\Models\PushDevice;
use App\Models\User;
use App\Push\FcmClient;
use App\Push\SendPush;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

/** A throw-away service account, so signing is really exercised. */
function fakeFirebase(): void
{
    $cnf = tempnam(sys_get_temp_dir(), 'cnf');
    file_put_contents($cnf, "[req]\ndistinguished_name = dn\n[dn]\n");
    $options = ['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA, 'config' => $cnf];
    openssl_pkey_export(openssl_pkey_new($options), $pem, null, $options);
    $file = tempnam(sys_get_temp_dir(), 'fcm');
    file_put_contents($file, json_encode(['project_id' => 'demo', 'client_email' => 'push@demo.test', 'private_key' => $pem]));
    config(['services.fcm.credentials' => $file]);
}

function fakeFcm(int $status = 200, array $body = ['name' => 'ok']): void
{
    Http::fake(['oauth2.googleapis.com/*' => Http::response(['access_token' => 'at']), 'fcm.googleapis.com/*' => Http::response($body, $status)]);
}

/** Messages that reached Firebase. */
function pushed(): Collection
{
    return Http::recorded(fn ($r) => str_contains($r->url(), 'fcm.googleapis.com'))->map(fn ($pair) => $pair[0]['message'])->values();
}

/** A phone registered the way the app does it. */
function phoneOf(User $user, string $id = 'phone-1'): string
{
    $bearer = $user->createToken('android')->plainTextToken;
    test()->withToken($bearer)->postJson('/api/v1/push-devices', ['installation_id' => $id])->assertOk();
    app('auth')->forgetGuards();

    return $bearer;
}

/** What rang, and on which phone. */
function rang(): array
{
    return pushed()->map(fn ($m) => $m['fid'].' '.$m['data']['kind'])->all();
}

beforeEach(function () {
    $this->w = wassel();
    $this->user = $this->w['driverUser'];
    $this->order = makeOrder($this->w);
    $this->assign = fn (?Driver $to = null) => app(AssignOrder::class)->handle($this->order->refresh(), $to ?? $this->w['driver']->refresh(), $this->w['dispatcher']);
});

it('rings the driver when an order is assigned to him, urgently and for one hour', function () {
    fakeFirebase();
    fakeFcm();
    phoneOf($this->user);
    ($this->assign)();

    $m = pushed()->sole();
    expect($m['fid'])->toBe('phone-1')
        ->and($m['data'])->toBe(['kind' => 'order_assigned', 'order_id' => (string) $this->order->id])
        ->and($m['notification']['title'])->toBe('طلب جديد لك')
        ->and($m['notification']['body'])->toContain($this->order->number, $this->w['merchant']->name, 'الرمال')
        ->and($m['android']['priority'])->toBe('HIGH')
        ->and($m['android']['notification']['channel_id'])->toBe('urgent')
        ->and($m['android']['ttl'])->toBe('3600s');
});

it('never puts the customer on the locked screen', function () {
    fakeFirebase();
    fakeFcm();
    phoneOf($this->user);
    ($this->assign)();
    app(UnassignOrder::class)->handle($this->order->refresh(), $this->w['dispatcher']);
    ($this->assign)();
    app(CancelOrder::class)->handle($this->order->refresh());

    $sent = json_encode(pushed(), JSON_UNESCAPED_UNICODE);
    expect(pushed())->toHaveCount(4)
        ->and($sent)->not->toContain($this->order->customer->phone)
        ->and($sent)->not->toContain($this->order->customer->name)
        ->and($sent)->not->toContain($this->order->address->description);
});

it('replaces the order on the phone when it is taken back or cancelled', function (string $kind, Closure $leave) {
    fakeFirebase();
    fakeFcm();
    phoneOf($this->user);
    ($this->assign)();
    $leave($this->order->refresh(), $this->w['dispatcher']);

    expect(rang())->toBe(['phone-1 order_assigned', "phone-1 $kind"])
        ->and(pushed()[1]['android']['notification']['tag'])->toBe(pushed()[0]['android']['notification']['tag'])
        ->and(pushed()[1]['android']['priority'])->toBe('HIGH');
})->with([
    'taken back' => ['order_unassigned', fn ($order, $by) => app(UnassignOrder::class)->handle($order, $by)],
    'cancelled' => ['order_cancelled', fn ($order, $by) => app(CancelOrder::class)->handle($order)],
]);

it('tells both drivers when an order moves from one to the other', function () {
    fakeFirebase();
    fakeFcm();
    $other = Driver::factory()->withUser()->create();
    phoneOf($this->user);
    phoneOf($other->user, 'phone-2');
    ($this->assign)();
    ($this->assign)($other->refresh());

    expect(rang())->toBe(['phone-1 order_assigned', 'phone-1 order_unassigned', 'phone-2 order_assigned']);
});

it('does not tell the first driver about the next attempt of an order he failed to deliver', function () {
    fakeFirebase();
    fakeFcm();
    $other = Driver::factory()->withUser()->create();
    phoneOf($this->user);
    phoneOf($other->user, 'phone-2');
    advance($this->w, $this->order, OrderStatus::Failed);
    ($this->assign)($other->refresh());

    expect(rang())->toBe(['phone-1 order_assigned', 'phone-2 order_assigned']);
});

it('rings nobody for the same driver again, an order without a driver, or a driver without an account', function () {
    fakeFirebase();
    fakeFcm();
    phoneOf($this->user);
    ($this->assign)();
    ($this->assign)();
    app(CancelOrder::class)->handle(makeOrder($this->w));
    app(AssignOrder::class)->handle(makeOrder($this->w), Driver::factory()->create(['user_id' => null]), $this->w['dispatcher']);

    expect(rang())->toBe(['phone-1 order_assigned']);
});

it('sends nothing when the assignment is rolled back', function () {
    fakeFirebase();
    fakeFcm();
    phoneOf($this->user);
    try {
        DB::transaction(function () {
            ($this->assign)();
            throw new RuntimeException('later step failed');
        });
    } catch (RuntimeException) {
    }

    expect($this->order->refresh()->status)->toBe(OrderStatus::New)->and(pushed())->toBeEmpty();
});

it('stays off without a Firebase account', function () {
    Http::fake();
    phoneOf($this->user);
    expect(($this->assign)()->status)->toBe(OrderStatus::Assigned);
    Http::assertNothingSent();
});

it('moves a phone to whoever signed in last, and signing out silences it', function () {
    $other = Driver::factory()->withUser()->create()->user;
    phoneOf($this->user);
    $bearer = phoneOf($other);
    expect(PushDevice::query()->sole()->user_id)->toBe($other->id);

    $this->withToken($bearer)->postJson('/api/v1/auth/logout')->assertOk();
    expect(PushDevice::query()->count())->toBe(0);
});

it('replaces the old id of the same session', function () {
    $bearer = phoneOf($this->user);
    $this->withToken($bearer)->postJson('/api/v1/push-devices', ['installation_id' => 'renewed'])->assertOk();
    expect(PushDevice::query()->pluck('installation_id')->all())->toBe(['renewed']);
});

it('registers signed-in drivers only', function () {
    $this->postJson('/api/v1/push-devices', ['installation_id' => 'x'])->assertUnauthorized();
    $this->withToken($this->w['merchantUser']->createToken('shop')->plainTextToken)
        ->postJson('/api/v1/push-devices', ['installation_id' => 'x'])->assertForbidden();
    expect(PushDevice::query()->count())->toBe(0);
});

it('forgets a phone that removed the app', function () {
    fakeFirebase();
    fakeFcm(404, ['error' => ['details' => [['errorCode' => 'UNREGISTERED']]]]);
    phoneOf($this->user);
    ($this->assign)();
    expect(PushDevice::query()->count())->toBe(0);
});

it('keeps the phone and tries again when Firebase is down', function () {
    fakeFirebase();
    fakeFcm(503, ['error' => ['message' => 'busy']]);
    phoneOf($this->user);
    $job = new SendPush(PushDevice::query()->sole()->id, $this->user->id, [], now()->addHour()->getTimestamp());
    expect(fn () => $job->handle(app(FcmClient::class)))->toThrow(RequestException::class);
    expect(PushDevice::query()->count())->toBe(1);
});

it('does not break the assignment when Firebase is down and there is no real queue', function () {
    fakeFirebase();
    fakeFcm(503, ['error' => ['message' => 'busy']]);
    phoneOf($this->user);
    expect(($this->assign)()->status)->toBe(OrderStatus::Assigned)->and(pushed())->toHaveCount(1);
});

it('drops messages that are too late, or whose user changed or was stopped', function () {
    fakeFirebase();
    fakeFcm();
    phoneOf($this->user);
    $id = PushDevice::query()->sole()->id;
    $later = now()->addHour()->getTimestamp();
    $fcm = app(FcmClient::class);
    (new SendPush($id, $this->user->id, [], now()->subMinute()->getTimestamp()))->handle($fcm);
    (new SendPush($id, $this->user->id + 999, [], $later))->handle($fcm);
    $this->user->update(['is_active' => false]);
    (new SendPush($id, $this->user->id, [], $later))->handle($fcm);
    expect(pushed())->toBeEmpty();
});

it('has a command that proves the setup', function () {
    $this->artisan('push:test')->assertFailed();
    fakeFirebase();
    fakeFcm();
    $this->artisan('push:test')->assertSuccessful();
    $this->artisan('push:test', ['phone' => $this->user->phone])->assertFailed();
    phoneOf($this->user);
    $this->artisan('push:test', ['phone' => $this->user->phone])->assertSuccessful();
    expect(pushed())->toHaveCount(1);
});
