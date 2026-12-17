<?php

namespace Database\Seeders;

use App\Actions\Attendance\RecordAttendance;
use App\Actions\Progress\SeedPriorMemorization;
use App\Actions\Recitations\RecordRecitation;
use App\Enums\AttendanceStatus;
use App\Enums\Direction;
use App\Enums\Gender;
use App\Enums\RecitationType;
use App\Enums\Role;
use App\Enums\StudentLevel;
use App\Models\Center;
use App\Models\Circle;
use App\Models\Plan;
use App\Models\Student;
use App\Models\User;
use App\Queries\ReviewToday;
use App\Support\Quran\QuranIndex;
use Database\Support\ArabicNames;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Spec §7: 2 centers, 6 circles, 6 teachers, 90 students with different progress, 60 days of recitations and attendance.
 * All names are random combinations of common first/family names → fictional.
 */
class HalaqatDemoSeeder extends Seeder
{
    private const DAYS = 60;

    private string $password;

    private QuranIndex $quran;

    public function run(): void
    {
        mt_srand(3);
        $this->password = Hash::make('password');
        $this->quran = app(QuranIndex::class);

        // ---- demo logins (one per role) ----
        $centers = [
            Center::query()->create(['name' => 'مركز النور لتحفيظ القرآن', 'address' => 'غزة - الرمال', 'phone' => '0599100100']),
            Center::query()->create(['name' => 'مركز الهدى لتحفيظ القرآن', 'address' => 'دير البلح', 'phone' => '0599200200']),
        ];
        $demo = [];
        foreach (DemoUsersSeeder::USERS as [$phone, $name, $email, $role]) {
            $demo[$role->value] = $this->user($phone, $name, $email, $role, in_array($role, [Role::CenterManager, Role::Supervisor, Role::Teacher], true) ? $centers[0]->id : null);
        }
        $this->user('0590000006', 'مدير مركز الهدى (تجريبي)', 'manager2@halaqat.test', Role::CenterManager, $centers[1]->id);

        // ---- 6 circles, 6 teachers (3 per center) ----
        $circleNames = [['حلقة أبي بكر الصديق', 'male'], ['حلقة مصعب بن عمير', 'male'], ['حلقة خديجة بنت خويلد', 'female'],
            ['حلقة عمر بن الخطاب', 'male'], ['حلقة أسماء بنت أبي بكر', 'female'], ['حلقة زيد بن ثابت', 'male']];
        $circles = [];
        foreach ($circleNames as $i => [$name, $gender]) {
            $center = $centers[intdiv($i, 3)];
            $teacher = $i === 0 ? $demo[Role::Teacher->value]
                : $this->user('05910000'.str_pad((string) ($i + 10), 2, '0', STR_PAD_LEFT), ($gender === 'female' ? 'المعلمة ' : 'الشيخ ').ArabicNames::person($gender), null, Role::Teacher, $center->id);
            $circles[] = Circle::query()->create([
                'center_id' => $center->id, 'teacher_id' => $teacher->id, 'name' => $name, 'gender' => $gender,
                'starts_at' => $i % 2 ? '16:00' : '15:00', 'ends_at' => $i % 2 ? '18:00' : '17:00',
                'days' => ['sat', 'sun', 'mon', 'tue', 'wed', 'thu'], 'is_active' => true,
            ]);
        }

        // ---- 90 students (15 per circle), parents shared by siblings ----
        $today = today('Asia/Gaza');
        $start = $today->copy()->subDays(self::DAYS - 1);
        $students = [];
        $parentSeq = 0;
        $demoParentKids = 0;
        foreach ($circles as $ci => $circle) {
            $family = null;
            $parent = null;
            for ($k = 0; $k < 15; $k++) {
                $gender = $circle->gender;
                if ($ci === 0 && $demoParentKids < 2) {
                    $parent = $demo[Role::Parent->value];
                    $family = 'الشامي';
                    $demoParentKids++;
                } elseif (! $parent || mt_rand(1, 100) > 25) { // ~25% siblings share a parent
                    $family = ArabicNames::family();
                    $parentSeq++;
                    $parent = $this->user('0592'.str_pad((string) $parentSeq, 6, '0', STR_PAD_LEFT), ArabicNames::first('male').' '.$family, null, Role::Parent, null);
                }
                $levelRoll = mt_rand(1, 100);
                $level = $levelRoll <= 50 ? StudentLevel::Beginner : ($levelRoll <= 85 ? StudentLevel::Intermediate : StudentLevel::Advanced);
                $prior = match ($level) {
                    StudentLevel::Beginner => mt_rand(0, 12),
                    StudentLevel::Intermediate => mt_rand(20, 120),
                    StudentLevel::Advanced => mt_rand(150, 400),
                };
                $direction = $level === StudentLevel::Advanced && mt_rand(0, 1) ? Direction::FromBaqarah : Direction::FromNas;
                $student = Student::query()->create([
                    'name' => ArabicNames::first($gender).' '.ArabicNames::first('male').' '.$family,
                    'birth_date' => $today->copy()->subYears(mt_rand(7, 16))->subDays(mt_rand(0, 360))->toDateString(),
                    'gender' => Gender::from($gender), 'circle_id' => $circle->id, 'parent_id' => $parent->id,
                    'level' => $level, 'prior_pages' => $prior, 'joined_on' => $start->toDateString(), 'is_active' => true,
                ]);
                Plan::query()->create([
                    'student_id' => $student->id, 'direction' => $direction,
                    'daily_new_lines' => [5, 7, 10, 15][mt_rand(0, 3)], 'daily_review_pages' => [3, 5, 5, 10][mt_rand(0, 3)],
                ]);
                app(SeedPriorMemorization::class)->handle($student->load('plan'), $start->copy()->subDays(14));
                $students[] = ['model' => $student, 'skill' => mt_rand(55, 98), 'next' => $this->firstNewPage($direction, $prior), 'direction' => $direction, 'teacher' => $circle->teacher];
            }
        }

        // ---- 60 days of attendance + recitations (circle days only) ----
        $attendance = app(RecordAttendance::class);
        $record = app(RecordRecitation::class);
        $review = app(ReviewToday::class);
        for ($d = $start->copy(); $d->lte($today); $d->addDay()) {
            if (! in_array(strtolower($d->format('D')), ['sat', 'sun', 'mon', 'tue', 'wed', 'thu'], true)) {
                continue;
            }
            foreach ($students as &$s) {
                /** @var Student $st */
                $st = $s['model'];
                $roll = mt_rand(1, 100);
                $status = $roll <= 82 ? AttendanceStatus::Present : ($roll <= 89 ? AttendanceStatus::Late : ($roll <= 96 ? AttendanceStatus::Absent : AttendanceStatus::Excused));
                if ($d->isSameDay($today) && mt_rand(1, 100) <= 30) {
                    continue; // today: some students not marked yet
                }
                $attendance->handle($st, $status, $d->copy(), $s['teacher']);
                if (! in_array($status, [AttendanceStatus::Present, AttendanceStatus::Late], true)) {
                    continue;
                }
                // new memorization (one page, or two for strong students) …
                if ($s['next'] !== null) {
                    $pages = $s['skill'] > 90 && mt_rand(0, 1) ? 2 : 1;
                    $from = $s['next'];
                    $to = $s['direction'] === Direction::FromNas ? $from : min(604, $from + $pages - 1);
                    if ($s['direction'] === Direction::FromNas) {
                        $from = max(1, $from - $pages + 1);
                    }
                    $this->recite($record, $st, $s['teacher'], RecitationType::NewMemorization, $from, $to, $s['skill'], $d);
                    $s['next'] = $s['direction'] === Direction::FromNas ? ($from > 1 ? $from - 1 : null) : ($to < 604 ? $to + 1 : null);
                }
                // … then today's review wird (first contiguous range of the engine's suggestion)
                $wird = $review->for($st->load('plan'), $d->copy());
                if ($wird['ranges'] !== []) {
                    $r = $wird['ranges'][0];
                    $type = $r['from'] >= ($s['next'] ?? 0) - 20 && $r['to'] <= ($s['next'] ?? 0) + 20 ? RecitationType::NearReview : RecitationType::FarReview;
                    $this->recite($record, $st, $s['teacher'], $type, $r['from'], $r['to'], $s['skill'], $d);
                }
            }
            unset($s);
        }
    }

    private function recite(RecordRecitation $record, Student $st, User $teacher, RecitationType $type, int $fromPage, int $toPage, int $skill, Carbon $d): void
    {
        $pages = $this->quran->pages();
        $first = $pages[$fromPage];
        $last = $pages[$toPage];
        $roll = mt_rand(1, 100);
        $grade = $roll <= $skill - 40 ? 5 : ($roll <= $skill - 10 ? 4 : ($roll <= $skill + 5 ? 3 : ($roll <= 97 ? 2 : 1)));
        $record->handle([
            'client_uuid' => (string) Str::uuid(),
            'student_id' => $st->id, 'type' => $type->value,
            'from_surah' => $first['first_surah'], 'from_ayah' => $first['first_ayah'],
            'to_surah' => $last['last_surah'], 'to_ayah' => $last['last_ayah'],
            'grade' => $grade, 'mistakes' => max(0, 5 - $grade + mt_rand(0, 2)),
            'note' => $grade <= 2 ? 'يحتاج إلى إعادة هذا المقطع' : null,
            'recited_on' => $d->toDateString(),
        ], $teacher);
    }

    private function firstNewPage(Direction $direction, int $prior): ?int
    {
        $p = $direction === Direction::FromNas ? 604 - $prior : $prior + 1;

        return $p >= 1 && $p <= 604 ? $p : null;
    }

    private function user(string $phone, string $name, ?string $email, Role $role, ?int $centerId): User
    {
        $user = User::query()->create([
            'phone' => $phone, 'name' => $name, 'email' => $email, 'password' => $this->password,
            'is_active' => true, 'center_id' => $centerId,
        ]);

        return $user->assignRole($role->value);
    }
}
