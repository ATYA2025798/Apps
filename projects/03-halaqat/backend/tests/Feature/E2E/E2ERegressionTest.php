<?php

use App\Actions\Attendance\RecordAttendance;
use App\Actions\Recitations\RecordRecitation;
use App\Enums\AttendanceStatus;
use App\Models\Circle;
use App\Queries\CircleReport;
use App\Queries\DashboardStats;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

/** Regressions found by the end-to-end cycle (docs/E2E_REPORT.ar.md). */
beforeEach(fn () => $this->s = circleSetup());

function newLesson(int $studentId, int $fromAyah, int $toAyah, string $date): void
{
    app(RecordRecitation::class)->handle([
        'client_uuid' => (string) Str::uuid(), 'student_id' => $studentId, 'type' => 'new',
        'from_surah' => 2, 'from_ayah' => $fromAyah, 'to_surah' => 2, 'to_ayah' => $toAyah, 'grade' => 4, 'recited_on' => $date,
    ]);
}

it('counts DISTINCT new pages when daily lessons share a page (bug #1)', function () {
    $today = today('Asia/Gaza');
    $id = $this->s['student']->id;
    // البقرة 142–146 → pages 22–23, 147–152 → 23, 153–158 → 23–24: 3 distinct pages (sum of pages_count = 5)
    newLesson($id, 142, 146, $today->copy()->subDays(2)->toDateString());
    newLesson($id, 147, 152, $today->copy()->subDay()->toDateString());
    newLesson($id, 153, 158, $today->toDateString());

    $stats = DashboardStats::for($this->s['manager']);
    $report = app(CircleReport::class)->build($this->s['circle'], $today->copy()->subDays(29), $today);
    $row = collect($report['rows'])->firstWhere('student_id', $id);
    $top = collect($stats->topStudents())->firstWhere('student_id', $id);
    $cmp = collect($stats->circleComparison())->firstWhere('circle', $this->s['circle']->name);

    expect($row['new_pages'])->toBe(3)
        ->and($report['totals']['new_pages'])->toBe(3)
        ->and($top['new_pages'])->toBe(3)
        ->and($cmp['new_pages'])->toBe(3);
    if ($today->day >= 3) {
        expect($stats->newPagesThisMonth())->toBe(3);
    }

    Sanctum::actingAs($this->s['parent']);
    $this->getJson("/api/v1/parent/children/{$id}/summary")->assertOk()->assertJsonPath('last_30_days.new_pages', 3);
});

it('does not repeat the word «حلقة» in absence messages (bug #2)', function () {
    $this->s['circle']->update(['name' => 'حلقة أبي بكر']);
    $r = app(RecordAttendance::class)->handle($this->s['student']->fresh(), AttendanceStatus::Absent, Carbon::parse('2026-12-17'), $this->s['teacher']);
    $n = $this->s['parent']->notifications()->sole();

    expect($n->data['body'])->toContain('عن حلقة أبي بكر')->not->toContain('حلقة حلقة')
        ->and(urldecode($r['whatsapp_url']))->toContain('عن حلقة أبي بكر')->not->toContain('حلقة حلقة')
        ->and(Circle::phraseAr(new Circle(['name' => 'النور'])))->toBe('حلقة النور');
});

it('returns Arabic validation messages to the Arabic app (bug #3)', function () {
    $this->withHeader('Accept-Language', 'ar')->postJson('/api/v1/auth/login', [])
        ->assertStatus(422)
        ->assertJsonPath('errors.phone.0', 'حقل رقم الجوال مطلوب.');

    Sanctum::actingAs($this->s['teacher']);
    $res = $this->withHeader('Accept-Language', 'ar')->postJson('/api/v1/teacher/recitations/batch', ['items' => [[
        'client_uuid' => (string) Str::uuid(), 'student_id' => $this->s['student']->id, 'type' => 'new',
        'from_surah' => 2, 'from_ayah' => 1, 'to_surah' => 2, 'to_ayah' => 300, 'grade' => 4,
    ]]])->assertStatus(422);
    expect($res->json('errors')['items.0.to_ayah'][0])->toBe('يجب ألا تكون قيمة إلى آية أكبر من 286.');
});
