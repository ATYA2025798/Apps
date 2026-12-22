<?php

use App\Actions\Attendance\RecordAttendance;
use App\Enums\AttendanceStatus;

beforeEach(function () {
    $this->s = circleSetup();
    $this->actingAs($this->s['parent']);
});

it('lists only the parent\'s children with map totals', function () {
    recite($this->s['student']);
    $this->getJson('/api/v1/parent/children')->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $this->s['student']->id)
        ->assertJsonPath('data.0.circle.name', $this->s['circle']->name)
        ->assertJsonPath('data.0.totals.memorized', 20);
});

it('returns a child summary: totals, wird, 30-day attendance, recent recitations', function () {
    recite($this->s['student'], ['grade' => 5]);
    app(RecordAttendance::class)->handle($this->s['student'], AttendanceStatus::Absent, today('Asia/Gaza'), $this->s['teacher']);

    $this->getJson("/api/v1/parent/children/{$this->s['student']->id}/summary")->assertOk()
        ->assertJsonPath('student.name', $this->s['student']->name)
        ->assertJsonPath('totals.memorized', 20)
        ->assertJsonPath('last_30_days.attendance.absent', 1)
        ->assertJsonPath('last_30_days.new_pages', 20)
        ->assertJsonPath('last_30_days.avg_grade', 5)
        ->assertJsonCount(1, 'recent_recitations')
        ->assertJsonStructure(['review_today' => ['date', 'limit', 'pages', 'ranges']]);
});

it('forbids another child\'s data', function () {
    $this->getJson("/api/v1/parent/children/{$this->s['other']->id}/summary")->assertForbidden();
    $this->getJson("/api/v1/students/{$this->s['other']->id}/mushaf-map")->assertForbidden();
    $this->getJson("/api/v1/students/{$this->s['other']->id}/recitations")->assertForbidden();
});

it('gives the parent the center phone to call about the child', function () {
    $this->s['center']->update(['phone' => '082800000']);
    $this->getJson("/api/v1/students/{$this->s['student']->id}")->assertOk()
        ->assertJsonPath('data.circle.center_phone', '082800000');
});

it('lets the parent view the own child\'s map and history', function () {
    $this->getJson("/api/v1/students/{$this->s['student']->id}/mushaf-map")->assertOk();
    $this->getJson("/api/v1/students/{$this->s['student']->id}/attendance")->assertOk();
});

it('blocks teachers from parent endpoints', function () {
    $this->actingAs($this->s['teacher'])->getJson('/api/v1/parent/children')->assertForbidden();
});
