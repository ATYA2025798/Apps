<?php

use App\Models\Patient;
use App\Models\PushDevice;
use App\Models\QueueTicket;
use App\Models\User;
use App\Notifications\TurnApproaching;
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
    $s = clinicSetup();
    $this->user = $s['patient'];
    $a = book($s['doctor'], '09:00', over: ['phone' => $this->user->phone]);
    Patient::query()->where('phone', $this->user->phone)->update(['user_id' => $this->user->id]);
    $this->ring = fn () => checkIn($a, '08:50'); // nobody before them
});

it('rings the patient phone, urgently and only while the turn is near', function () {
    fakeFirebase();
    fakeFcm();
    phoneOf($this->user);
    $ticket = ($this->ring)();

    $m = pushed()->sole();
    expect($m['fid'])->toBe('phone-1')
        ->and($m['data'])->toBe(['type' => 'turn_approaching', 'ticket_id' => (string) $ticket->id])
        ->and($m['notification']['title'])->toBe($this->user->notifications()->sole()->data['title'])
        ->and($m['android']['priority'])->toBe('HIGH')
        ->and($m['android']['notification']['channel_id'])->toBe('urgent')
        ->and($m['android']['notification']['tag'])->toBe('ticket-'.$ticket->id)
        ->and($m['android']['ttl'])->toBe('900s');
});

it('expires with the estimated wait, within 15 to 60 minutes', function (int $eta, int $minutes) {
    $n = new TurnApproaching(new QueueTicket, 3, $eta);
    expect((int) now()->diffInMinutes($n->pushExpiresAt()))->toBe($minutes);
})->with([[0, 15], [36, 36], [240, 60]]);
it('stays off without a Firebase account and still writes the in-app notification', function () {
    Http::fake();
    phoneOf($this->user);
    ($this->ring)();
    expect($this->user->notifications()->count())->toBe(1);
    Http::assertNothingSent();
});

it('moves a phone to whoever signed in last, and signing out silences it', function () {
    $other = User::factory()->create();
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

it('does not break the queue when Firebase is down and there is no real queue', function () {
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
