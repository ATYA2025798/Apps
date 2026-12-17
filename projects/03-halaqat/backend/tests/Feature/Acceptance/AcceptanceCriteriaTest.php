<?php

/*
 * Spec 03 §8 — each acceptance criterion mapped to at least one test.
 * (Criterion 4, "the map runs smoothly on mobile with 604 cells", is covered in the Flutter widget tests.)
 */

use App\Enums\Role;
use App\Models\Attendance;
use App\Models\Center;
use App\Models\Circle;
use App\Models\PageProgress;
use App\Models\QuranPage;
use App\Models\Recitation;
use App\Models\Student;
use App\Models\Surah;
use App\Models\User;
use App\Support\Quran\QuranIndex;
use Database\Seeders\HalaqatDemoSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

it('AC1: imports surah and page data with an artisan command from a file in the repo, with attribution', function () {
    DB::table('quran_pages')->delete();
    DB::table('surahs')->delete();
    $this->artisan('halaqat:import-quran')->assertSuccessful()->expectsOutputToContain('114 surahs and 604 pages');
    expect(Surah::count())->toBe(114)->and(QuranPage::count())->toBe(604)
        ->and(file_get_contents(database_path('data/ATTRIBUTION.md')))->toContain('Creative Commons Attribution 3.0');
});

it('AC1: refuses a malformed metadata file', function () {
    $bad = tempnam(sys_get_temp_dir(), 'q');
    file_put_contents($bad, json_encode(['surahs' => [], 'pages' => []]));
    $this->artisan('halaqat:import-quran', ['--path' => $bad])->assertFailed();
});

it('AC2: "Al-Baqarah 1 – Al-Baqarah 141" covers pages 2–21 (20 pages)', function () {
    expect(app(QuranIndex::class)->pagesForRange(2, 1, 2, 141))->toBe(['from' => 2, 'to' => 21, 'count' => 20]);
    $r = recite(circleSetup()['student']);
    expect([$r->from_page, $r->to_page, $r->pages_count])->toBe([2, 21, 20]);
});

it('AC3: the review engine is covered (grade intervals, weak pages, oldest-first wird)', function () {
    // detailed cases live in tests/Unit/ReviewScheduleTest.php and tests/Feature/Rules/ReviewEngineTest.php
    $s = circleSetup();
    recite($s['student'], ['grade' => 2, 'from_surah' => 1, 'to_surah' => 1, 'to_ayah' => 7]);
    $p = PageProgress::sole();
    expect($p->status->value)->toBe('weak')->and($p->due_on->toDateString())->toBe(today('Asia/Gaza')->addDay()->toDateString());
});

it('§7 demo data: 2 centers, 6 circles, 6 teachers, 90 students, 60 days of recitations and attendance, one login per role', function () {
    $this->seed(HalaqatDemoSeeder::class);

    expect(Center::count())->toBe(2)
        ->and(Circle::count())->toBe(6)
        ->and(User::role(Role::Teacher->value)->count())->toBe(6)
        ->and(Student::count())->toBe(90)
        ->and(Recitation::count())->toBeGreaterThan(3000)
        ->and(Attendance::distinct()->count('date'))->toBeGreaterThanOrEqual(45);
    $span = Recitation::query()->selectRaw('min(recited_on) a, max(recited_on) b')->first();
    expect((int) Carbon::parse($span->a)->diffInDays(Carbon::parse($span->b)))->toBeGreaterThanOrEqual(55);
    foreach (['0590000001' => 'admin', '0590000002' => 'center_manager', '0590000003' => 'supervisor', '0590000004' => 'teacher', '0590000005' => 'parent'] as $phone => $role) {
        expect(User::where('phone', $phone)->sole()->hasRole($role))->toBeTrue();
    }
    // progress differs between students
    expect(PageProgress::query()->selectRaw('student_id, count(*) c')->groupBy('student_id')->pluck('c')->unique()->count())->toBeGreaterThan(20);
})->group('slow');
