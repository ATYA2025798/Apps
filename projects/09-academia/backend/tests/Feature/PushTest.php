<?php

use App\Actions\Enrollments\DropEnrollment;
use App\Enums\SessionStatus;
use App\Filament\Resources\Groups\Pages\EditGroup;
use App\Filament\Resources\Groups\Pages\ViewGroup;
use App\Filament\Resources\Groups\RelationManagers\SessionsRelationManager;
use App\Models\Attendance;
use App\Models\Installment;
use App\Models\PushDevice;
use App\Models\User;
use App\Notifications\ScheduleChanged;
use App\Push\FcmClient;
use App\Push\SendPush;
use Filament\Actions\Testing\TestAction;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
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
    test()->artisan('reminders:send')->assertSuccessful();
}

/** The one installment of the test student, agreed on days ago. */
function installmentDue(string $date): Installment
{
    $i = test()->a['enrollment']->installments()->firstOrFail();
    $i->forceFill(['due_date' => $date, 'created_at' => '2026-12-01 08:00:00'])->save();

    return $i;
}

/** The office changes the session's status from the dashboard, and is told this. */
function setSession(string $status, ?string $told = null): void
{
    test()->actingAs(test()->a['admin'], 'web');
    $page = Livewire::test(SessionsRelationManager::class, ['ownerRecord' => test()->a['group'], 'pageClass' => ViewGroup::class])
        ->callAction(TestAction::make('edit')->table(test()->a['today']), ['status' => $status])->assertHasNoFormErrors();
    if ($told !== null) {
        $page->assertNotified(__($told));
    }
}

// The group meets today, Saturday 2026-12-19, 16:00-18:00 in Gaza.
beforeEach(function () {
    $this->a = academy();
    $this->user = $this->a['studentUser'];
    $this->on = function () {
        fakeFirebase();
        fakeFcm();
        phoneOf($this->user);
    };
});

it('rings the student an hour before the session, urgently and until it starts', function () {
    ($this->on)();
    at('2026-12-19 15:00');
    remind();

    $m = pushed()->sole();
    expect($m['fid'])->toBe('phone-1')
        ->and($m['data'])->toBe(['kind' => 'session_soon'])
        ->and($m['notification']['title'])->toBe('جلستك الساعة 16:00')
        ->and($m['notification']['body'])->toContain($this->a['course']->title)
        ->and($m['android']['priority'])->toBe('HIGH')
        ->and($m['android']['notification']['channel_id'])->toBe('urgent')
        ->and($m['android']['ttl'])->toBe('3600s');
});

it('reminds once, however often the command runs, and survives missed minutes', function () {
    ($this->on)();
    at('2026-12-19 14:59');
    remind();
    expect(pushed())->toBeEmpty();
    at('2026-12-19 15:20'); // the server was down at 15:00
    remind();
    remind();
    at('2026-12-19 15:59');
    remind();
    expect(rang())->toBe(['phone-1 session_soon']);
});

it('does not send what an overlapping run has already claimed', function () {
    ($this->on)();
    DB::table('push_reminders')->insert(['user_id' => $this->user->id, 'item' => 'session-'.$this->a['today']->id.'-'.$this->a['today']->startsAt()->getTimestamp(), 'sent_at' => now()]);
    remind();
    expect(pushed())->toBeEmpty();
});

it('is silent once the session has started', function () {
    ($this->on)();
    at('2026-12-19 16:00');
    remind();
    expect(pushed())->toBeEmpty();
});

it('finds a session just after midnight in Gaza', function () {
    ($this->on)();
    $this->a['today']->update(['date' => '2026-12-20', 'start_time' => '00:30', 'end_time' => '02:00']);
    at('2026-12-19 23:29');
    remind();
    expect(pushed())->toBeEmpty();
    at('2026-12-19 23:45');
    remind();
    expect(rang())->toBe(['phone-1 session_soon'])->and(pushed()[0]['android']['ttl'])->toBe('2700s');
});

it('still reminds when the trainer opened the session early, but not a student already recorded', function () {
    ($this->on)();
    $this->a['today']->update(['status' => SessionStatus::Open]);
    Attendance::create(['group_session_id' => $this->a['today']->id, 'student_id' => $this->a['student']->id, 'status' => 'present', 'method' => 'manual']);
    remind();
    expect(pushed())->toBeEmpty();
    Attendance::query()->delete();
    remind();
    expect(rang())->toBe(['phone-1 session_soon']);
});

it('reminds nobody who should not come', function (Closure $change) {
    ($this->on)();
    installmentDue('2026-12-19');
    $change($this->a);
    $this->a['enrollment']->installments()->update(['paid_at' => now()]);
    remind();
    expect(pushed())->toBeEmpty()->and(DB::table('push_reminders')->count())->toBe(0);
})->with([
    'cancelled session' => [fn ($a) => $a['today']->update(['status' => SessionStatus::Cancelled])],
    'withdrawn' => [fn ($a) => app(DropEnrollment::class)->handle($a['enrollment'])],
    'stopped account' => [fn ($a) => $a['studentUser']->update(['is_active' => false])],
    'deleted student' => [fn ($a) => $a['student']->delete()],
    'deleted group' => [fn ($a) => $a['group']->delete()],
]);

it('reminds of an installment from ten in the morning, quietly, without the amount', function () {
    ($this->on)();
    $i = installmentDue('2026-12-21');
    at('2026-12-20 09:59');
    remind();
    expect(pushed())->toBeEmpty();
    at('2026-12-20 10:00');
    remind();
    remind();
    at('2026-12-21 10:00');
    remind();

    $m = pushed()->sole();
    expect($m['data'])->toBe(['kind' => 'installment_due'])
        ->and($m['notification']['title'])->toBe('تذكير بموعد القسط')
        ->and($m['notification']['body'])->toContain('2026/12/21')->not->toContain((string) intdiv($i->amount_minor, 100))
        ->and($m['android']['priority'])->toBe('NORMAL')
        ->and($m['android']['notification']['channel_id'])->toBe('updates')
        ->and($m['android']['ttl'])->toBe('36000s');
});

it('counts the due day in Gaza, not in UTC', function () {
    ($this->on)();
    installmentDue('2026-12-22');
    at('2026-12-21 00:30'); // still the 20th in UTC
    remind();
    at('2026-12-20 19:00');
    remind();
    expect(pushed())->toBeEmpty();
    at('2026-12-21 19:59');
    remind();
    expect(rang())->toBe(['phone-1 installment_due']);
});

it('does not remind of an installment', function (string $now, Closure $change) {
    ($this->on)();
    $i = installmentDue('2026-12-20');
    at($now);
    $change($this->a, $i);
    remind();
    expect(pushed())->toBeEmpty();
})->with([
    'in the evening' => ['2026-12-20 20:00', fn () => null],
    'after its date' => ['2026-12-21 10:00', fn () => null],
    'already paid' => ['2026-12-20 10:00', fn ($a, $i) => $i->update(['paid_at' => now()])],
    'of a withdrawn student' => ['2026-12-20 10:00', fn ($a) => $a['enrollment']->update(['status' => 'dropped'])],
    'of a stopped account' => ['2026-12-20 10:00', fn ($a) => $a['studentUser']->update(['is_active' => false])],
    'agreed on the same day' => ['2026-12-20 10:00', fn ($a, $i) => $i->forceFill(['created_at' => now()])->save()],
]);

it('sends and marks nothing without a Firebase account, and starts once there is one', function () {
    Http::fake();
    phoneOf($this->user);
    remind();
    setSession('cancelled', 'academia.session.tell_students');
    Http::assertNothingSent();
    expect(DB::table('push_reminders')->count())->toBe(0);

    $this->a['today']->refresh()->update(['status' => SessionStatus::Scheduled]);
    fakeFirebase();
    fakeFcm();
    remind();
    expect(DB::table('push_reminders')->count())->toBe(1);
});

it('does not use up the reminder of a student without a phone', function () {
    fakeFirebase();
    fakeFcm();
    remind();
    expect(DB::table('push_reminders')->count())->toBe(0);
    phoneOf($this->user);
    remind();
    expect(rang())->toBe(['phone-1 session_soon']);
});

it('replaces the reminder when the office cancels the session, and rings again when it is back on', function () {
    ($this->on)();
    remind();
    setSession('cancelled', 'academia.session.tell_students_push');
    setSession('scheduled');

    expect(rang())->toBe(['phone-1 session_soon', 'phone-1 session_cancelled', 'phone-1 session_restored'])
        ->and(pushed()->pluck('android.notification.tag')->unique())->toHaveCount(1)
        ->and(pushed()->pluck('android.priority')->unique()->all())->toBe(['HIGH']);
});

it('is silent about a session cancelled after its start', function () {
    ($this->on)();
    at('2026-12-19 16:30');
    setSession('cancelled');
    expect(pushed())->toBeEmpty();
});

it('rings once when the office moves the hours, and reminds again at the new time', function () {
    ($this->on)();
    remind();
    $this->actingAs($this->a['admin'], 'web');
    $edit = fn (array $data) => Livewire::test(EditGroup::class, ['record' => $this->a['group']->id])->fillForm($data)->call('save')->assertHasNoFormErrors();
    $edit(['start_time' => '17:00', 'end_time' => '19:00']);
    $edit(['capacity' => 30]);
    at('2026-12-19 16:10');
    remind();
    expect(rang())->toBe(['phone-1 session_soon', 'phone-1 schedule_changed', 'phone-1 session_soon'])
        ->and(pushed()[1]['notification']['title'])->toBe('تغيّرت مواعيد دورتك')
        ->and(pushed()[2]['notification']['title'])->toBe('جلستك الساعة 17:00');
});

it('is silent when a course only gets longer', function () {
    ($this->on)();
    $this->actingAs($this->a['admin'], 'web');
    $end = $this->a['group']->end_date->addWeeks(2)->toDateString();
    Livewire::test(EditGroup::class, ['record' => $this->a['group']->id])->fillForm(['end_date' => $end])->call('save')->assertHasNoFormErrors();
    expect(pushed())->toBeEmpty();
});

it('sends nothing when the change is rolled back', function () {
    ($this->on)();
    try {
        DB::transaction(function () {
            $this->a['group']->ringStudents(new ScheduleChanged($this->a['group']));
            throw new RuntimeException('later step failed');
        });
    } catch (RuntimeException) {
    }
    expect(pushed())->toBeEmpty();
});
it('moves a phone to whoever signed in last, and signing out silences it', function () {
    $other = studentWithLogin()[1];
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

it('registers signed-in students only', function () {
    $this->postJson('/api/v1/push-devices', ['installation_id' => 'x'])->assertUnauthorized();
    $this->withToken($this->a['trainerUser']->createToken('trainer')->plainTextToken)
        ->postJson('/api/v1/push-devices', ['installation_id' => 'x'])->assertForbidden();
    expect(PushDevice::query()->count())->toBe(0);
});

it('forgets a phone that removed the app', function () {
    fakeFirebase();
    fakeFcm(404, ['error' => ['details' => [['errorCode' => 'UNREGISTERED']]]]);
    phoneOf($this->user);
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

it('does not break the reminders when Firebase is down and there is no real queue', function () {
    fakeFirebase();
    fakeFcm(503, ['error' => ['message' => 'busy']]);
    phoneOf($this->user);
    remind();
    expect(pushed())->toHaveCount(1);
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
