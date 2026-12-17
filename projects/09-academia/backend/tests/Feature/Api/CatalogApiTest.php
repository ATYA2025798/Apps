<?php

use App\Models\Course;
use App\Models\Group;

beforeEach(fn () => $this->a = academy());

it('lists published courses publicly with their open groups', function () {
    Course::factory()->draft()->create(['title' => 'مسودة لا تظهر']);
    $open = Group::factory()->create(['course_id' => $this->a['course']->id, 'trainer_id' => $this->a['trainer']->id, 'status' => 'open', 'code' => 'G-OPEN']);

    $res = $this->getJson('/api/v1/courses')->assertOk();
    expect(collect($res->json('data'))->pluck('title')->all())->toBe(['دورة الاختبار'])
        ->and($res->json('data.0.price_label'))->toBe('600.00 ₪')
        ->and(collect($res->json('data.0.open_groups'))->pluck('code')->all())->toBe([$open->code]);
    $res->assertJsonStructure(['data', 'links', 'meta']);
});

it('filters by search, category and updated_since, and hides drafts on show', function () {
    $draft = Course::factory()->draft()->create();
    $this->getJson('/api/v1/courses?q=الاختبار')->assertJsonCount(1, 'data');
    $this->getJson('/api/v1/courses?q=غير-موجود')->assertJsonCount(0, 'data');
    $this->getJson('/api/v1/courses?updated_since='.urlencode(now()->addMinute()->toIso8601String()))->assertJsonCount(0, 'data');
    $this->getJson('/api/v1/courses/'.$this->a['course']->id)->assertOk()->assertJsonPath('data.min_attendance_pct', 75);
    $this->getJson('/api/v1/courses/'.$draft->id)->assertNotFound();
});
