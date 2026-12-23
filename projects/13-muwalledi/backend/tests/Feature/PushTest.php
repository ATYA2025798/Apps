<?php

use App\Actions\Ledger\RecordPayment;
use App\Actions\Ledger\ReversePayment;
use App\Actions\Service\CompleteServiceOrder;
use App\Actions\Service\CreateServiceOrder;
use App\Enums\BillingType;
use App\Enums\PaymentMethod;
use App\Enums\PeriodStatus;
use App\Enums\ServiceOrderStatus;
use App\Enums\ServiceOrderType;
use App\Models\Payment;
use App\Models\PushDevice;
use App\Models\ServiceOrder;
use App\Models\User;
use App\Push\FcmClient;
use App\Push\SendPush;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;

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

function pays(int $amount = 5000, ...$args): Payment
{
    return app(RecordPayment::class)->handle(test()->sub, $amount, PaymentMethod::Cash, test()->collector, ...$args);
}

function order(ServiceOrderType $type = ServiceOrderType::Disconnect): ServiceOrder
{
    return app(CreateServiceOrder::class)->handle(test()->sub->fresh(), $type, test()->admin);
}

function carryOut(ServiceOrder $order, $at = null): ServiceOrder
{
    return app(CompleteServiceOrder::class)->handle($order, test()->collector, $at);
}

beforeEach(function () {
    tariff(BillingType::Flat, 3000);
    $this->admin = admin();
    $this->collector = collector();
    $this->sub = subscriber(line($this->collector), ['billing_type' => BillingType::Flat, 'name' => 'سامي الخطيب', 'address' => 'شارع الوحدة 12', 'phone' => '0591112223']);
    $this->user = subscriberUser($this->sub, ['name' => 'سامي الخطيب']);
});

it('tells the subscriber about a new bill, quietly, and only once when the period is issued again', function () {
    fakeFirebase();
    fakeFcm();
    phoneOf($this->user);
    $period = period();
    issue($period);
    issue($period->fresh());

    $m = pushed()->sole();
    expect($m['fid'])->toBe('phone-1')
        ->and($m['data'])->toBe(['kind' => 'bill_issued'])
        ->and($m['notification']['title'])->toBe('صدرت فاتورتك الجديدة')
        ->and($m['notification']['body'])->toContain($this->sub->bills()->sole()->number)
        ->and($m['android']['priority'])->toBe('NORMAL')
        ->and($m['android']['notification']['channel_id'])->toBe('updates')
        ->and($m['android']['notification']['tag'])->toBe('bill');
});

it('stays silent for old periods entered later', function () {
    fakeFirebase();
    fakeFcm();
    phoneOf($this->user);
    expect(issue(period(60))['issued'])->toBe(1)->and(pushed())->toBeEmpty();
});

it('confirms a payment with its day and receipt', function () {
    fakeFirebase();
    fakeFcm();
    phoneOf($this->user);
    $p = pays(5000, paidAt: gaza(now('Asia/Gaza')->subDays(2)->toDateString().' 11:00'));

    $m = pushed()->sole();
    expect($m['data']['kind'])->toBe('payment_recorded')
        ->and($m['notification']['body'])->toContain($p->receipt_no, now('Asia/Gaza')->subDays(2)->toDateString())
        ->and($m['android']['priority'])->toBe('NORMAL');
});

it('rings once when the collector phone sends the same payment twice', function () {
    fakeFirebase();
    fakeFcm();
    phoneOf($this->user);
    $bearer = $this->collector->createToken('android')->plainTextToken;
    $items = ['items' => [['client_uuid' => (string) Str::uuid(), 'subscriber_id' => $this->sub->id, 'amount_minor' => 5000, 'method' => 'cash', 'paid_at' => now()->subHour()->toIso8601String()]]];
    $this->withToken($bearer)->postJson('/api/v1/collector/payments/batch', $items)->assertOk()->assertJsonPath('results.0.status', 'created');
    $this->withToken($bearer)->postJson('/api/v1/collector/payments/batch', $items)->assertOk()->assertJsonPath('results.0.status', 'duplicate');
    expect(rang())->toBe(['phone-1 payment_recorded']);
});

it('stays silent for a payment that arrives more than a week late', function () {
    fakeFirebase();
    fakeFcm();
    phoneOf($this->user);
    pays(5000, paidAt: daysAgo(8));
    expect(Payment::query()->count())->toBe(1)->and(pushed())->toBeEmpty();
});

it('replaces the payment on the phone when the owner cancels it', function () {
    fakeFirebase();
    fakeFcm();
    phoneOf($this->user);
    app(ReversePayment::class)->handle(pays(), 'مبلغ خطأ', $this->admin);

    expect(rang())->toBe(['phone-1 payment_recorded', 'phone-1 payment_cancelled'])
        ->and(pushed()[1]['android']['notification']['tag'])->toBe(pushed()[0]['android']['notification']['tag'])
        ->and(json_encode(pushed(), JSON_UNESCAPED_UNICODE))->not->toContain('مبلغ خطأ');
});

it('tells the collector about an order and the subscriber when it is carried out', function () {
    fakeFirebase();
    fakeFcm();
    phoneOf($this->user);
    phoneOf($this->collector, 'phone-2');
    $cut = order();
    expect(order()->id)->toBe($cut->id); // already waiting: no second ring
    carryOut($cut);
    carryOut($cut->fresh()); // the phone repeats it
    carryOut(order(ServiceOrderType::Reconnect));

    expect(rang())->toBe(['phone-2 order_assigned', 'phone-1 power_off', 'phone-2 order_assigned', 'phone-1 power_on'])
        ->and(pushed()->pluck('android.priority')->unique()->all())->toBe(['HIGH'])
        ->and(pushed()[0]['android']['notification']['channel_id'])->toBe('urgent')
        ->and(pushed()[0]['android']['notification']['tag'])->toBe('order-'.$cut->id)
        ->and(pushed()[0]['notification']['title'])->toBe('أمر قطع جديد لك')
        ->and(pushed()[2]['notification']['title'])->toBe('أمر وصل جديد لك')
        ->and(pushed()[3]['android']['notification']['tag'])->toBe(pushed()[1]['android']['notification']['tag']);
});

it('says nothing about a cut that reached the server hours later', function () {
    fakeFirebase();
    fakeFcm();
    phoneOf($this->user);
    expect(carryOut(order(), now()->subHours(7))->status)->toBe(ServiceOrderStatus::Done)->and(pushed())->toBeEmpty();
});

it('never shows money, an address or a name on the locked screen', function () {
    fakeFirebase();
    fakeFcm();
    phoneOf($this->user);
    phoneOf($this->collector, 'phone-2');
    issue(period());
    app(ReversePayment::class)->handle(pays(7700), 'خطأ', $this->admin);
    $cut = app(CreateServiceOrder::class)->handle($this->sub->fresh(), ServiceOrderType::Disconnect, $this->admin, 'رصيد مدين 30.00');
    carryOut($cut);

    $sent = json_encode(pushed(), JSON_UNESCAPED_UNICODE);
    expect(pushed())->toHaveCount(5);
    foreach (['سامي', 'الوحدة', '0591112223', '77', '30.00', 'مدين', '₪', $this->collector->name] as $private) {
        expect($sent)->not->toContain($private);
    }
});

it('writes in the language of the person', function () {
    fakeFirebase();
    fakeFcm();
    $this->user->update(['locale' => 'en']);
    phoneOf($this->user);
    pays();
    expect(pushed()->sole()['notification']['title'])->toBe('Your payment was recorded');
});

it('keeps what can wait until the morning, and rings at once for the line', function (string $now, ?string $until) {
    $this->travelTo(gaza($now));
    fakeFirebase();
    phoneOf($this->user);
    Queue::fake();
    pays();
    carryOut(order());

    $jobs = Queue::pushed(SendPush::class)->keyBy(fn ($j) => $j->message['data']['kind']);
    expect($jobs['power_off']->delay)->toBeNull();
    $until === null ? expect($jobs['payment_recorded']->delay)->toBeNull() : expect($jobs['payment_recorded']->delay->equalTo(gaza($until)))->toBeTrue();
})->with([
    'late evening' => ['2026-12-20 22:30', '2026-12-21 07:00'],
    'before dawn' => ['2026-12-20 03:00', '2026-12-20 07:00'],
    'daytime' => ['2026-12-20 12:00', null],
]);

it('rings nobody for a subscriber without an account or a line without a collector', function () {
    fakeFirebase();
    fakeFcm();
    $this->sub = subscriber(null, ['billing_type' => BillingType::Flat]);
    issue(period());
    pays();
    carryOut(order());
    expect(pushed())->toBeEmpty();
});

it('sends nothing when the payment is rolled back', function () {
    fakeFirebase();
    fakeFcm();
    phoneOf($this->user);
    try {
        DB::transaction(function () {
            pays();
            throw new RuntimeException('later step failed');
        });
    } catch (RuntimeException) {
    }
    expect(Payment::query()->count())->toBe(0)->and(pushed())->toBeEmpty();
});

it('stays off without a Firebase account', function () {
    Http::fake();
    phoneOf($this->user);
    $period = period();
    issue($period);
    pays();
    expect($period->fresh()->status)->toBe(PeriodStatus::Issued);
    Http::assertNothingSent();
});

it('moves a phone to whoever signed in last, and signing out silences it', function () {
    phoneOf($this->user);
    $bearer = phoneOf($this->collector);
    expect(PushDevice::query()->sole()->user_id)->toBe($this->collector->id);

    $this->withToken($bearer)->postJson('/api/v1/auth/logout')->assertOk();
    expect(PushDevice::query()->count())->toBe(0);
});

it('replaces the old id of the same session', function () {
    $bearer = phoneOf($this->user);
    $this->withToken($bearer)->postJson('/api/v1/push-devices', ['installation_id' => 'renewed'])->assertOk();
    expect(PushDevice::query()->pluck('installation_id')->all())->toBe(['renewed']);
});

it('registers collectors and subscribers only', function () {
    $this->postJson('/api/v1/push-devices', ['installation_id' => 'x'])->assertUnauthorized();
    $this->withToken($this->admin->createToken('web')->plainTextToken)
        ->postJson('/api/v1/push-devices', ['installation_id' => 'x'])->assertForbidden();
    expect(PushDevice::query()->count())->toBe(0);
});

it('forgets a phone that removed the app', function () {
    fakeFirebase();
    fakeFcm(404, ['error' => ['details' => [['errorCode' => 'UNREGISTERED']]]]);
    phoneOf($this->user);
    pays();
    expect(PushDevice::query()->count())->toBe(0);
});

it('does not lose the payment when Firebase is down and there is no real queue', function () {
    fakeFirebase();
    fakeFcm(503, ['error' => ['message' => 'busy']]);
    phoneOf($this->user);
    expect(pays()->exists)->toBeTrue()->and(pushed())->toHaveCount(1);
});

it('keeps the phone and tries again when Firebase is down', function () {
    fakeFirebase();
    fakeFcm(503, ['error' => ['message' => 'busy']]);
    phoneOf($this->user);
    $job = new SendPush(PushDevice::query()->sole()->id, $this->user->id, [], now()->addHour()->getTimestamp());
    expect(fn () => $job->handle(app(FcmClient::class)))->toThrow(RequestException::class);
    expect(PushDevice::query()->count())->toBe(1);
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
