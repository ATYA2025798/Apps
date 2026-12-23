<?php

use App\Actions\Deliveries\ReviewDelivery;
use App\Enums\DeliveryStatus;
use App\Enums\VideoStatus;
use App\Exceptions\BusinessRuleException;
use App\Jobs\ProcessVideo;
use App\Models\PushDevice;
use App\Models\User;
use App\Push\FcmClient;
use App\Push\SendPush;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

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
    $this->s = kafalaScenario(['full_name' => 'سلمى الاختبارية', 'display_name' => 'سلمى']);
    $this->user = $this->s['sponsorUser'];
    $this->delivery = recordDelivery($this->s);
    $this->approve = fn () => app(ReviewDelivery::class)->approve($this->delivery->refresh(), officer());
});

it('rings the sponsor once when the video is approved, quietly and for a week', function () {
    fakeFirebase();
    fakeFcm();
    phoneOf($this->user);
    expect(pushed())->toBeEmpty(); // uploaded and waiting for review
    ($this->approve)();

    $m = pushed()->sole();
    expect($m['fid'])->toBe('phone-1')
        ->and($m['data'])->toBe(['kind' => 'video_ready', 'sponsorship_id' => (string) $this->s['sponsorship']->id])
        ->and($m['notification']['title'])->toBe('فيديو كفالتك جاهز')
        ->and($m['android']['priority'])->toBe('NORMAL')
        ->and($m['android']['notification']['channel_id'])->toBe('updates')
        ->and($m['android']['ttl'])->toBe('604800s');
});

it('says nothing about the child', function () {
    fakeFirebase();
    fakeFcm();
    phoneOf($this->user);
    ($this->approve)();

    $m = pushed()->sole();
    expect($m['notification'])->toBe(['title' => 'فيديو كفالتك جاهز', 'body' => 'افتح التطبيق لمشاهدته.'])
        ->and(array_keys($m['data']))->toBe(['kind', 'sponsorship_id'])
        ->and(json_encode($m, JSON_UNESCAPED_UNICODE))->not->toContain('سلمى')
        ->not->toContain($this->s['orphan']->code);
});

it('writes in the language of the sponsor', function () {
    fakeFirebase();
    fakeFcm();
    phoneOf($this->user);
    $this->user->update(['locale' => 'en']);
    ($this->approve)();
    expect(pushed()->sole()['notification']['title'])->toBe('Your sponsorship video is ready');
});

it('rings when the sponsor can really open the video, and processing it later does not ring again', function () {
    fakeFirebase();
    fakeFcm();
    $bearer = phoneOf($this->user);
    $this->delivery->video->update(['processing_status' => VideoStatus::Processing]);
    ($this->approve)();
    $this->withToken($bearer)->get('/api/v1/sponsor/deliveries/'.$this->delivery->id.'/video')->assertOk();
    (new ProcessVideo($this->delivery->video_id))->handle();

    expect(rang())->toBe(['phone-1 video_ready']);
});

it('rings nobody when the video is rejected or cannot be approved', function () {
    fakeFirebase();
    fakeFcm();
    phoneOf($this->user);
    $this->delivery->video->update(['processing_status' => VideoStatus::Failed]);
    expect($this->approve)->toThrow(BusinessRuleException::class);
    app(ReviewDelivery::class)->reject($this->delivery->refresh(), officer(), 'الفيديو غير واضح');
    expect($this->approve)->toThrow(BusinessRuleException::class);

    expect(pushed())->toBeEmpty();
});

it('rings only the sponsor of this delivery', function () {
    fakeFirebase();
    fakeFcm();
    $other = kafalaScenario();
    phoneOf($this->user);
    phoneOf($other['sponsorUser'], 'phone-2');
    ($this->approve)();
    expect(rang())->toBe(['phone-1 video_ready']);
});

it('approves as usual for a sponsor without an app account', function () {
    fakeFirebase();
    fakeFcm();
    $this->s['sponsor']->update(['user_id' => null]);
    expect(($this->approve)()->status)->toBe(DeliveryStatus::Approved)->and(pushed())->toBeEmpty();
});

it('sends nothing when the approval is rolled back', function () {
    fakeFirebase();
    fakeFcm();
    phoneOf($this->user);
    try {
        DB::transaction(function () {
            ($this->approve)();
            throw new RuntimeException('later step failed');
        });
    } catch (RuntimeException) {
    }

    expect($this->delivery->refresh()->status)->toBe(DeliveryStatus::Uploaded)->and(pushed())->toBeEmpty();
});

it('stays off without a Firebase account', function () {
    Http::fake();
    phoneOf($this->user);
    expect(($this->approve)()->status)->toBe(DeliveryStatus::Approved);
    Http::assertNothingSent();
});

it('waits in its own queue, which the scheduler empties every minute', function () {
    fakeFirebase();
    phoneOf($this->user);
    Queue::fake();
    ($this->approve)();
    Queue::assertPushedOn('push', SendPush::class);

    $worker = collect(app(Schedule::class)->events())->sole(fn ($e) => str_contains((string) $e->command, 'queue:work'));
    expect($worker->command)->toContain('--queue=push')->and($worker->expression)->toBe('* * * * *');
});

it('moves a phone to whoever signed in last, and signing out silences it', function () {
    $other = kafalaScenario()['sponsorUser'];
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

it('registers signed-in sponsors only', function () {
    $this->postJson('/api/v1/push-devices', ['installation_id' => 'x'])->assertUnauthorized();
    foreach ([$this->s['agent'], officer()] as $user) {
        $this->withToken($user->createToken('phone')->plainTextToken)
            ->postJson('/api/v1/push-devices', ['installation_id' => 'x'])->assertForbidden();
        app('auth')->forgetGuards();
    }
    expect(PushDevice::query()->count())->toBe(0);
});

it('forgets a phone that removed the app', function () {
    fakeFirebase();
    fakeFcm(404, ['error' => ['details' => [['errorCode' => 'UNREGISTERED']]]]);
    phoneOf($this->user);
    ($this->approve)();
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

it('does not break the approval when Firebase is down and there is no real queue', function () {
    fakeFirebase();
    fakeFcm(503, ['error' => ['message' => 'busy']]);
    phoneOf($this->user);
    expect(($this->approve)()->status)->toBe(DeliveryStatus::Approved)->and(pushed())->toHaveCount(1);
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
