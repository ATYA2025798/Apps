<?php

use App\Actions\Stock\SendExpiryWarnings;
use App\Models\AvailabilityAlert;
use App\Models\PushDevice;
use App\Models\User;
use App\Push\FcmClient;
use App\Push\SendPush;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Collection;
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

beforeEach(function () {
    $this->n = network();
    $this->user = $this->n['patient'];
    $this->ring = function () {
        $this->alert = AvailabilityAlert::query()->create(['user_id' => $this->user->id, 'medicine_id' => $this->n['amox']->id]);
        receive($this->n['pharmA'], $this->n['amox'], 10);
    };
});

it('rings the patient phone urgently for a day, without saying which medicine or where', function () {
    fakeFirebase();
    fakeFcm();
    phoneOf($this->user);
    ($this->ring)();

    $m = pushed()->sole();
    expect($m['fid'])->toBe('phone-1')
        ->and($m['data'])->toBe(['kind' => 'medicine_available'])
        ->and($m['notification'])->toBe(['title' => 'دواؤك توفّر', 'body' => 'افتح التطبيق لترى أين.'])
        ->and($m['android']['priority'])->toBe('HIGH')
        ->and($m['android']['notification']['channel_id'])->toBe('urgent')
        ->and($m['android']['notification']['tag'])->toBe('alert-'.$this->alert->id)
        ->and((int) $m['android']['ttl'])->toBeGreaterThan(86390)->toBeLessThanOrEqual(86400);
    // The details are inside the app only.
    $inside = $this->user->notifications()->sole()->data;
    expect($inside['body'])->toContain($this->n['amox']->displayName())->toContain($this->n['a']->name)
        ->and(json_encode($m, JSON_UNESCAPED_UNICODE))->not->toContain($this->n['amox']->name_ar)->not->toContain($this->n['a']->name);
});

it('writes to each person in their own language', function () {
    fakeFirebase();
    fakeFcm();
    $this->user->update(['locale' => 'en']);
    phoneOf($this->user);
    ($this->ring)();
    expect(pushed()->sole()['notification']['title'])->toBe('Your medicine is available');
});

it('tells the pharmacy staff about expiring batches quietly, as one line a day', function () {
    fakeFirebase();
    fakeFcm();
    phoneOf($this->n['pharmA'], 'pharmacist');
    phoneOf($this->n['ownerB'], 'other-pharmacy');
    receive($this->n['pharmA'], $this->n['amox'], 4, 90);
    receive($this->n['pharmA'], $this->n['panadolish'], 4, 30);
    app(SendExpiryWarnings::class)->handle();

    $all = pushed();
    expect($all)->toHaveCount(2)
        ->and($all->pluck('fid')->unique()->all())->toBe(['pharmacist'])
        ->and($all->pluck('android.notification.tag')->unique())->toHaveCount(1)
        ->and($all[0]['android']['priority'])->toBe('NORMAL')
        ->and($all[0]['android']['notification']['channel_id'])->toBe('updates')
        ->and($all[0]['data'])->toBe(['kind' => 'expiry_warning'])
        ->and(json_encode($all, JSON_UNESCAPED_UNICODE))->not->toContain($this->n['amox']->name_ar);
});
it('stays off without a Firebase account and still writes the in-app notification', function () {
    Http::fake();
    phoneOf($this->user);
    ($this->ring)();
    expect($this->user->notifications()->count())->toBe(1);
    Http::assertNothingSent();
});

it('moves a phone to whoever signed in last, and signing out silences it', function () {
    $other = patient();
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

it('needs a signed-in user', function () {
    $this->postJson('/api/v1/push-devices', ['installation_id' => 'x'])->assertUnauthorized();
});

it('forgets a phone that removed the app', function () {
    fakeFirebase();
    fakeFcm(404, ['error' => ['details' => [['errorCode' => 'UNREGISTERED']]]]);
    phoneOf($this->user);
    ($this->ring)();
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

it('does not break the receipt when Firebase is down and there is no real queue', function () {
    fakeFirebase();
    fakeFcm(503, ['error' => ['message' => 'busy']]);
    phoneOf($this->user);
    ($this->ring)();
    expect($this->user->notifications()->count())->toBe(1)->and(pushed())->toHaveCount(1);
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
