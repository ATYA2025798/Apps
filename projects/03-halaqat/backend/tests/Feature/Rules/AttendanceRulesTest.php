<?php

use App\Actions\Attendance\RecordAttendance;
use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Notifications\StudentAbsent;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;

beforeEach(fn () => $this->s = circleSetup());

it('keeps one mark per student per day (last mark wins)', function () {
    $a = app(RecordAttendance::class);
    $a->handle($this->s['student'], AttendanceStatus::Present, today(), $this->s['teacher']);
    $a->handle($this->s['student'], AttendanceStatus::Late, today(), $this->s['teacher']);

    expect(Attendance::count())->toBe(1)->and(Attendance::first()->status)->toBe(AttendanceStatus::Late);
});

it('notifies the parent in-app once per day on absence and returns a wa.me link (spec §3)', function () {
    Notification::fake();
    $a = app(RecordAttendance::class);
    $r1 = $a->handle($this->s['student'], AttendanceStatus::Absent, Carbon::parse('2026-12-17'), $this->s['teacher']);
    $r2 = $a->handle($this->s['student'], AttendanceStatus::Absent, Carbon::parse('2026-12-17'), $this->s['teacher']);

    Notification::assertSentToTimes($this->s['parent'], StudentAbsent::class, 1);
    expect($r1['notified'])->toBeTrue()->and($r2['notified'])->toBeFalse()
        ->and($r1['whatsapp_url'])->toStartWith('https://wa.me/970'.substr($this->s['parent']->phone, 1).'?text=')
        ->and(urldecode($r1['whatsapp_url']))->toContain($this->s['student']->name)->toContain('2026-12-17');
});

it('stores the notification so the parent app can read it', function () {
    app(RecordAttendance::class)->handle($this->s['student'], AttendanceStatus::Absent, Carbon::parse('2026-12-17'), $this->s['teacher']);
    $n = $this->s['parent']->notifications()->sole();

    expect($n->data)->toMatchArray(['kind' => 'absence', 'student_id' => $this->s['student']->id, 'date' => '2026-12-17']);
});

it('tells the parent when an absence marked by mistake is corrected, and again if the child is absent after all', function () {
    $a = app(RecordAttendance::class);
    $day = today('Asia/Gaza');
    $a->handle($this->s['student'], AttendanceStatus::Absent, $day, $this->s['teacher']);
    $a->handle($this->s['student'], AttendanceStatus::Late, $day, $this->s['teacher']);
    $a->handle($this->s['student'], AttendanceStatus::Late, $day, $this->s['teacher']);

    $n = $this->s['parent']->notifications()->get();
    expect($n)->toHaveCount(2)
        ->and($n->firstWhere('data.kind', 'absence_corrected')->data['body'])->toContain($this->s['student']->name)->toContain('متأخر');

    $a->handle($this->s['student'], AttendanceStatus::Absent, $day, $this->s['teacher']);
    expect($this->s['parent']->notifications()->count())->toBe(3);
});

it('does not say "today" when an absence of an earlier day is uploaded late', function () {
    $day = today('Asia/Gaza')->subDays(2);
    $r = app(RecordAttendance::class)->handle($this->s['student'], AttendanceStatus::Absent, $day, $this->s['teacher']);

    expect($this->s['parent']->notifications()->sole()->data['title'])->not->toContain('اليوم')->toContain($day->toDateString())
        ->and(urldecode($r['whatsapp_url']))->not->toContain('اليوم');
});

it('does not notify for present/late/excused or students without a parent', function () {
    Notification::fake();
    $a = app(RecordAttendance::class);
    foreach ([AttendanceStatus::Present, AttendanceStatus::Late, AttendanceStatus::Excused] as $st) {
        expect($a->handle($this->s['student'], $st, today())['whatsapp_url'])->toBeNull();
    }
    expect($a->handle($this->s['other'], AttendanceStatus::Absent, today())['whatsapp_url'])->toBeNull();
    Notification::assertNothingSent();
});
