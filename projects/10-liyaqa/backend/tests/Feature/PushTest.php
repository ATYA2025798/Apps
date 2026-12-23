<?php

use App\Actions\Bookings\BookSession;
use App\Actions\Bookings\CancelBooking;
use App\Actions\Classes\RescheduleSessions;
use App\Actions\Subscriptions\CancelSubscription;
use App\Actions\Subscriptions\EndFreeze;
use App\Actions\Subscriptions\FreezeSubscription;
use App\Filament\Pages\WeeklySchedule;
use App\Models\Booking;
use App\Models\ClassSession;
use App\Models\Member;
use App\Models\Plan;
use App\Models\PushDevice;
use App\Models\Setting;
use App\Models\User;
use App\Push\FcmClient;
use App\Push\SendPush;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Livewire\Livewire;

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
    app('auth')->forgetGuards(); // the audit log of a record created in between has already looked up the previous person
    test()->withToken($bearer)->postJson('/api/v1/push-devices', ['installation_id' => $id])->assertOk();
    app('auth')->forgetGuards();

    return $bearer;
}

/** What rang, and on which phone. */
function rang(): array
{
    return pushed()->map(fn ($m) => $m['fid'].' '.$m['data']['kind'])->all();
}

function remind(): void
{
    test()->artisan('liyaqa:push-reminders')->assertSuccessful();
}

function book(Member $member, ClassSession $session): Booking
{
    return app(BookSession::class)->handle($member, $session, (string) Str::uuid())[0];
}

beforeEach(function () {
    $this->user = memberUser();
    $this->member = $this->user->member;
});

// ---- Renewal ----

it('rings about the renewal three days before the end, quietly and once', function () {
    fakeFirebase();
    fakeFcm();
    phoneOf($this->user);
    $s = subscribe($this->member, null, -25, 3);
    $touched = $this->member->refresh()->updated_at;
    travelToLocal('2026-12-19 10:01');
    remind();
    remind();
    travelToLocal('2026-12-20 10:00');
    remind();

    $m = pushed()->sole();
    expect($m['fid'])->toBe('phone-1')
        ->and($m['data'])->toBe(['kind' => 'renewal_due'])
        ->and($m['notification']['title'])->toBe('اشتراكك قارب على الانتهاء')
        ->and($m['notification']['body'])->toContain(Setting::get('gym_name'), '2026-12-22')
        ->and($m['android']['priority'])->toBe('NORMAL')
        ->and($m['android']['notification']['channel_id'])->toBe('updates')
        ->and($m['android']['ttl'])->toBe('86400s')
        ->and($s->refresh()->reminded_at)->toBeNull() // the WhatsApp reminder is a separate matter
        ->and($this->member->refresh()->updated_at->equalTo($touched))->toBeTrue(); // nothing to send to the door scanners
});

it('rings about renewals in the gym\'s daytime only, winter and summer', function (string $local, bool $rings) {
    fakeFirebase();
    fakeFcm();
    travelToLocal($local);
    phoneOf($this->user);
    subscribe($this->member, null, -25, 2);
    remind();
    expect(pushed())->toHaveCount($rings ? 1 : 0);
})->with([
    'winter, a minute early' => ['2026-12-19 09:59', false],
    'winter, ten' => ['2026-12-19 10:00', true],
    'late after a stopped server' => ['2026-12-19 19:59', true],
    'evening' => ['2026-12-19 20:00', false],
    'after midnight here, still yesterday in UTC' => ['2026-12-19 00:30', false],
    'summer, a minute early' => ['2026-07-04 09:59', false],
    'summer, ten' => ['2026-07-04 10:00', true],
]);

it('follows the reminder days of the settings', function () {
    fakeFirebase();
    fakeFcm();
    phoneOf($this->user);
    subscribe($this->member, null, -20, 5);
    remind();
    expect(pushed())->toBeEmpty();
    Setting::put('reminder_days', '5');
    remind();
    expect(pushed())->toHaveCount(1);
});

it('still rings on a later day when the server was down on the first', function () {
    fakeFirebase();
    fakeFcm();
    phoneOf($this->user);
    subscribe($this->member, null, -29, 0);
    remind();
    // Ends tonight: the message dies with the subscription.
    expect(pushed()->sole()['android']['ttl'])->toBe((14 * 3600 - 1).'s');
});

it('leaves alone who renewed, cancelled, is frozen, was stopped, or bought a day pass today', function (Closure $change) {
    fakeFirebase();
    fakeFcm();
    phoneOf($this->user);
    $s = subscribe($this->member, Plan::factory()->create(['max_freeze_days' => 10]), -25, 2);
    $change($s, $this->member, $this->user);
    remind();
    expect(pushed())->toBeEmpty();
})->with([
    'renewed' => [fn ($s, $m) => renew($m, Plan::factory()->create())],
    'cancelled' => [fn ($s) => app(CancelSubscription::class)->handle($s)],
    'frozen' => [fn ($s) => app(FreezeSubscription::class)->handle($s, d(0), d(0), 'سفر')],
    'member stopped' => [fn ($s, $m) => $m->update(['is_active' => false])],
    'member deleted' => [fn ($s, $m) => $m->delete()],
    'account stopped' => [fn ($s, $m, $u) => $u->update(['is_active' => false])],
    'day pass' => [fn ($s) => $s->update(['start_date' => d(0), 'end_date' => d(0)])],
]);

it('rings again when a freeze moved the end date, and not when nothing moved', function () {
    fakeFirebase();
    fakeFcm();
    phoneOf($this->user);
    $s = subscribe($this->member, Plan::factory()->create(['max_freeze_days' => 10]), -25, 3);
    remind();
    app(FreezeSubscription::class)->handle($s->refresh(), d(0), d(4), 'سفر');
    remind();
    expect(pushed())->toHaveCount(1);

    travelToLocal('2026-12-20 11:00');
    app(EndFreeze::class)->handle($s->refresh()); // one day used: ends on the 23rd now
    remind();
    remind();
    expect(pushed())->toHaveCount(2)->and(pushed()[1]['notification']['body'])->toContain('2026-12-23');
});

// ---- Classes ----

it('rings an hour before a booked class, urgently, once, until it starts', function () {
    fakeFirebase();
    fakeFcm();
    phoneOf($this->user);
    subscribe($this->member);
    $session = sessionIn($this->member->section, '2026-12-20 18:00');
    book($this->member, $session);
    travelToLocal('2026-12-20 16:59');
    remind();
    expect(pushed())->toBeEmpty();
    travelToLocal('2026-12-20 17:00');
    remind();
    remind();
    travelToLocal('2026-12-20 17:30');
    remind();

    $m = pushed()->sole();
    expect($m['data'])->toBe(['kind' => 'class_soon'])
        ->and($m['notification']['title'])->toBe('حصتك بعد قليل')
        ->and($m['notification']['body'])->toContain($session->gymClass->name, '18:00')
        ->and($m['android']['priority'])->toBe('HIGH')
        ->and($m['android']['notification']['channel_id'])->toBe('urgent')
        ->and($m['android']['ttl'])->toBe('3600s');
});

it('makes up for missed minutes, but not after the class started', function (string $local, int $rings) {
    fakeFirebase();
    fakeFcm();
    phoneOf($this->user);
    subscribe($this->member);
    book($this->member, sessionIn($this->member->section, '2026-12-21 00:30')); // the reminder falls on the day before
    travelToLocal($local);
    remind();
    expect(pushed())->toHaveCount($rings);
})->with([
    'too early' => ['2026-12-20 23:29', 0],
    'on time' => ['2026-12-20 23:30', 1],
    'twenty minutes late' => ['2026-12-20 23:50', 1],
    'started' => ['2026-12-21 00:30', 0],
]);

it('does not ring about a class that is off for this member', function (Closure $change) {
    fakeFirebase();
    fakeFcm();
    subscribe($this->member);
    $session = sessionIn($this->member->section, '2026-12-20 18:00');
    $booking = book($this->member, $session);
    phoneOf($this->user);
    $change($booking, $session, $this->user);
    travelToLocal('2026-12-20 17:05');
    remind();
    expect(pushed())->toBeEmpty();
})->with([
    'booking cancelled' => [fn ($b) => app(CancelBooking::class)->handle($b)],
    'session cancelled' => [fn ($b, $s) => $s->update(['is_cancelled' => true])],
    'class stopped' => [fn ($b, $s) => $s->gymClass->update(['is_active' => false])],
    'account stopped' => [fn ($b, $s, $u) => $u->update(['is_active' => false])],
]);

it('does not remind someone who booked in the last hour', function () {
    fakeFirebase();
    fakeFcm();
    phoneOf($this->user);
    subscribe($this->member);
    $session = sessionIn($this->member->section, '2026-12-19 18:00');
    travelToLocal('2026-12-19 17:20');
    book($this->member, $session);
    remind();
    expect(pushed())->toBeEmpty();
});

it('rings again for the new time when the class is moved', function () {
    fakeFirebase();
    fakeFcm();
    phoneOf($this->user);
    subscribe($this->member);
    $session = sessionIn($this->member->section, '2026-12-20 18:00');
    $session->gymClass->update(['weekday' => 0, 'start_time' => '18:00']);
    book($this->member, $session);
    travelToLocal('2026-12-20 17:00');
    remind();
    $session->gymClass->update(['start_time' => '20:00']);
    app(RescheduleSessions::class)->handle($session->gymClass->refresh());
    remind();
    expect(pushed())->toHaveCount(1);
    travelToLocal('2026-12-20 19:00');
    remind();
    expect(pushed())->toHaveCount(2)->and(pushed()[1]['notification']['body'])->toContain('20:00');
});

it('rings whoever had booked when the desk cancels the class', function () {
    fakeFirebase();
    fakeFcm();
    phoneOf($this->user);
    $other = memberUser($this->member->section);
    phoneOf($other, 'phone-2');
    $left = memberUser($this->member->section);
    phoneOf($left, 'phone-3');
    $noAccount = Member::factory()->create(['user_id' => null, 'section_id' => $this->member->section_id]);
    $session = sessionIn($this->member->section, '2026-12-20 18:00');
    foreach ([$this->member, $other->member, $left->member, $noAccount] as $m) {
        subscribe($m);
        $booking = book($m, $session);
    }
    app(CancelBooking::class)->handle(Booking::query()->where('member_id', $left->member->id)->sole());
    travelToLocal('2026-12-20 17:00');
    remind();
    $this->actingAs(admin());
    Livewire::test(WeeklySchedule::class)->call('toggleCancelled', $session->id)->call('toggleCancelled', $session->id);

    expect(rang())->toBe(['phone-1 class_soon', 'phone-2 class_soon', 'phone-1 class_cancelled', 'phone-2 class_cancelled'])
        ->and(pushed()[2]['android']['notification']['tag'])->toBe(pushed()[0]['android']['notification']['tag'])
        ->and(pushed()[2]['android']['priority'])->toBe('HIGH')
        ->and(pushed()[2]['notification']['body'])->toContain($session->gymClass->name, '2026-12-20');
});

it('says nothing about a past class cancelled afterwards', function () {
    fakeFirebase();
    fakeFcm();
    phoneOf($this->user);
    subscribe($this->member);
    $session = sessionIn($this->member->section, '2026-12-19 12:00');
    book($this->member, $session);
    travelToLocal('2026-12-19 12:05');
    $this->actingAs(admin());
    Livewire::test(WeeklySchedule::class)->call('toggleCancelled', $session->id);
    expect(pushed())->toBeEmpty();
});

// ---- Both ----

it('claims before sending, so an overlapping run cannot ring twice', function () {
    fakeFirebase();
    phoneOf($this->user);
    subscribe($this->member, null, -25, 2);
    book($this->member, sessionIn($this->member->section, '2026-12-20 18:00'));
    travelToLocal('2026-12-20 17:00');
    $nested = 0;
    Http::fake(['oauth2.googleapis.com/*' => Http::response(['access_token' => 'at']), 'fcm.googleapis.com/*' => function () use (&$nested) {
        if ($nested++ < 5) {
            remind(); // a second run starts while the first is still sending
        }

        return Http::response(['name' => 'ok']);
    }]);
    remind();
    expect($nested)->toBe(2);
});

it('sends and marks nothing without a Firebase account or a phone, and rings once they are there', function () {
    fakeFcm();
    $s = subscribe($this->member, null, -25, 2);
    $b = book($this->member, sessionIn($this->member->section, '2026-12-20 18:00'));
    travelToLocal('2026-12-20 17:00');
    remind();
    fakeFirebase();
    remind();
    expect(pushed())->toBeEmpty()->and($s->refresh()->push_reminded_for)->toBeNull()->and($b->refresh()->push_reminded_for)->toBeNull();
    phoneOf($this->user);
    remind();
    expect(rang())->toBe(['phone-1 renewal_due', 'phone-1 class_soon']);
});

it('never puts health, measurements or the phone number on the locked screen', function () {
    fakeFirebase();
    fakeFcm();
    phoneOf($this->user);
    $this->member->update(['health_notes' => 'ربو خفيف']);
    subscribe($this->member, null, -25, 2);
    $session = sessionIn($this->member->section, '2026-12-20 18:00');
    book($this->member, $session);
    travelToLocal('2026-12-20 17:00');
    remind();
    $this->actingAs(admin());
    Livewire::test(WeeklySchedule::class)->call('toggleCancelled', $session->id);
    $sent = json_encode(pushed(), JSON_UNESCAPED_UNICODE);
    expect(pushed())->toHaveCount(3)->and($sent)->not->toContain('ربو')->not->toContain($this->member->phone)->not->toContain($this->member->name);
});

it('writes in the language of the member', function () {
    fakeFirebase();
    fakeFcm();
    $this->user->update(['locale' => 'en']);
    phoneOf($this->user);
    subscribe($this->member, null, -25, 2);
    remind();
    expect(pushed()->sole()['notification']['title'])->toBe('Your membership ends soon');
});

it('runs every minute, before the queue is emptied', function () {
    $this->artisan('schedule:list')->assertSuccessful()->expectsOutputToContain('liyaqa:push-reminders');
    $commands = collect(app(Schedule::class)->events())->filter(fn ($e) => $e->expression === '* * * * *')->pluck('command')->values();
    expect($commands)->toHaveCount(2)->and($commands[0])->toContain('liyaqa:push-reminders')->and($commands[1])->toContain('queue:work');
});

// ---- Phones ----

it('moves a phone to whoever signed in last, and signing out silences it', function () {
    $other = memberUser();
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

it('registers signed-in members only', function () {
    $this->postJson('/api/v1/push-devices', ['installation_id' => 'x'])->assertUnauthorized();
    foreach ([reception(), trainerUser(), admin()] as $staff) {
        app('auth')->forgetGuards();
        $this->withToken($staff->createToken('desk')->plainTextToken)
            ->postJson('/api/v1/push-devices', ['installation_id' => 'x'])->assertForbidden();
    }
    expect(PushDevice::query()->count())->toBe(0);
});

it('forgets a phone that removed the app', function () {
    fakeFirebase();
    fakeFcm(404, ['error' => ['details' => [['errorCode' => 'UNREGISTERED']]]]);
    phoneOf($this->user);
    subscribe($this->member, null, -25, 2);
    remind();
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

it('does not break cancelling a class when Firebase is down and there is no real queue', function () {
    fakeFirebase();
    fakeFcm(503, ['error' => ['message' => 'busy']]);
    phoneOf($this->user);
    subscribe($this->member);
    $session = sessionIn($this->member->section);
    book($this->member, $session);
    $this->actingAs(admin());
    Livewire::test(WeeklySchedule::class)->call('toggleCancelled', $session->id)->assertSuccessful();
    expect($session->refresh()->is_cancelled)->toBeTrue()->and(pushed())->toHaveCount(1);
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
