<?php

namespace Database\Seeders;

use App\Actions\Certificates\IssueCertificate;
use App\Actions\Certificates\RevokeCertificate;
use App\Actions\Groups\GenerateSessions;
use App\Domain\Payments\InstallmentSplitter;
use App\Enums\CourseStatus;
use App\Enums\Currency;
use App\Enums\EnrollmentStatus;
use App\Enums\GroupStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentPlan;
use App\Enums\RequestStatus;
use App\Enums\Role;
use App\Enums\SessionStatus;
use App\Models\Assessment;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Group;
use App\Models\Installment;
use App\Models\RegistrationRequest;
use App\Models\Room;
use App\Models\Student;
use App\Models\Trainer;
use App\Models\User;
use App\Queries\EnrollmentProgress;
use App\Support\Clock;
use Carbon\CarbonImmutable;
use Database\Support\ArabicNames;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Spec §7: 12 courses, 6 trainers, 3 rooms, 15 groups (finished/running/upcoming), 250 students,
 * realistic attendance, grades and installments, 80 certificates (2 of them revoked).
 * All people are fictional (random combinations of common names). Dates are relative to today.
 */
class AcademiaDemoSeeder extends Seeder
{
    private const COURSES = [
        // title, category, hours, price (major), currency, min attendance, min grade
        ['أساسيات البرمجة بلغة بايثون', 'برمجة', 40, 450, 'ILS', 75, 60],
        ['تطوير تطبيقات الويب باستخدام Laravel', 'برمجة', 60, 900, 'ILS', 80, 65],
        ['تطوير تطبيقات الجوال باستخدام Flutter', 'برمجة', 60, 950, 'ILS', 80, 65],
        ['التصميم الجرافيكي للمبتدئين', 'تصميم', 36, 500, 'ILS', 75, 60],
        ['اللغة الإنجليزية للمحادثة — مستوى متوسط', 'لغات', 48, 400, 'ILS', 70, 60],
        ['إدارة المشاريع الاحترافية', 'إدارة', 30, 120, 'USD', 80, 70],
        ['المحاسبة المالية وبرامجها', 'مالية', 40, 600, 'ILS', 75, 60],
        ['التسويق الرقمي وإدارة الحملات', 'تسويق', 30, 450, 'ILS', 75, 60],
        ['مهارات Excel المتقدمة وتحليل البيانات', 'مكتبية', 24, 300, 'ILS', 75, 60],
        ['الإسعافات الأولية', 'صحة', 16, 200, 'ILS', 90, 70],
        ['تصميم واجهات وتجربة المستخدم UI/UX', 'تصميم', 40, 700, 'ILS', 75, 65],
        ['الذكاء الاصطناعي التطبيقي', 'برمجة', 45, 150, 'USD', 80, 65],
    ];

    private const TRAINER_SPECIALTIES = ['تطوير البرمجيات', 'تطوير الويب والجوال', 'التصميم وتجربة المستخدم', 'اللغة الإنجليزية', 'الإدارة والمحاسبة', 'التسويق الرقمي والإسعاف'];

    private int $receiptSeq = 0;

    public function run(): void
    {
        mt_srand(2026);
        fake()->seed(2026);
        $today = Clock::now()->startOfDay();
        $password = Hash::make('password');

        // ---- Staff logins ----
        $users = [];
        foreach (DemoUsersSeeder::USERS as [$phone, $name, $email, $role]) {
            $users[$role->value] = $u = User::create(['name' => $name, 'phone' => $phone, 'email' => $email, 'password' => $password]);
            $u->assignRole($role->value);
        }
        $admin = $users[Role::Admin->value];

        // ---- Rooms ----
        $rooms = collect([
            ['قاعة ابن سينا', 24, 'الطابق الأول'],
            ['قاعة الخوارزمي (مختبر حاسوب)', 20, 'الطابق الثاني'],
            ['قاعة ابن الهيثم', 30, 'الطابق الأرضي'],
        ])->map(fn ($r) => Room::create(['name' => $r[0], 'capacity' => $r[1], 'location' => $r[2], 'has_screen' => true]));

        // ---- Trainers (first one is the demo trainer login) ----
        $trainers = collect();
        foreach (self::TRAINER_SPECIALTIES as $i => $specialty) {
            if ($i === 0) {
                $user = $users[Role::Trainer->value];
                $trainers->push(Trainer::create(['user_id' => $user->id, 'name' => $user->name, 'phone' => $user->phone, 'email' => $user->email, 'specialty' => $specialty, 'bio' => 'مدرب معتمد بخبرة عملية في '.$specialty.'.']));

                continue;
            }
            $gender = $i % 2 ? 'female' : 'male';
            $name = ($gender === 'male' ? 'م. ' : 'أ. ').ArabicNames::person($gender);
            $phone = '0569'.str_pad((string) (100000 + $i), 6, '0', STR_PAD_LEFT);
            $user = User::create(['name' => $name, 'phone' => $phone, 'password' => $password]);
            $user->assignRole(Role::Trainer->value);
            $trainers->push(Trainer::create(['user_id' => $user->id, 'name' => $name, 'phone' => $phone, 'specialty' => $specialty, 'bio' => 'خبرة تدريبية في '.$specialty.'.']));
        }

        // ---- Courses ----
        $courses = collect(self::COURSES)->map(fn ($c, $i) => Course::create([
            'title' => $c[0],
            'slug' => 'course-'.($i + 1),
            'description' => 'دورة عملية في «'.$c[0].'» تجمع الشرح والتطبيق، مع مشروع ختامي وشهادة إتمام قابلة للتحقق.',
            'category' => $c[1],
            'duration_hours' => $c[2],
            'price_minor' => $c[3] * 100,
            'currency' => Currency::from($c[4]),
            'status' => $i === 11 ? CourseStatus::Draft : CourseStatus::Published,
            'min_attendance_pct' => $c[5],
            'min_grade_pct' => $c[6],
        ]));

        // ---- Groups: 6 finished, 5 running, 4 upcoming ----
        $todayIso = $today->isoWeekday();
        $plans = [
            // course, trainer, room, phase, start offset (days), weeks, days, start time
            [0, 0, 1, 'finished', -150, 7, [7, 2, 4], '16:00'],
            [1, 1, 1, 'finished', -130, 8, [6, 1, 3], '17:00'],
            [4, 3, 0, 'finished', -120, 8, [7, 3], '10:00'],
            [6, 4, 2, 'finished', -100, 6, [6, 2], '12:00'],
            [8, 4, 1, 'finished', -75, 5, [1, 3], '15:00'],
            [3, 2, 0, 'finished', -70, 6, [7, 2, 4], '13:00'],
            [2, 0, 1, 'running', -28, 8, array_values(array_unique([$todayIso, ($todayIso + 1) % 7 + 1])), '16:00'],
            [10, 2, 0, 'running', -21, 7, [6, 1, 3], '11:00'],
            [7, 5, 2, 'running', -18, 6, [7, 3], '17:00'],
            [5, 4, 2, 'running', -14, 5, [6, 2], '18:00'],
            [9, 5, 0, 'running', -10, 3, [1, 4], '09:00'],
            [0, 1, 1, 'upcoming', 7, 7, [7, 2, 4], '16:00'],
            [1, 0, 1, 'upcoming', 12, 8, [6, 1, 3], '17:00'],
            [4, 3, 0, 'upcoming', 20, 8, [7, 3], '10:00'],
            [8, 4, 2, 'upcoming', 28, 5, [1, 3], '15:00'],
        ];
        $groups = collect();
        foreach ($plans as $i => [$ci, $ti, $ri, $phase, $offset, $weeks, $days, $time]) {
            $start = $today->addDays($offset);
            $end = $start->addWeeks($weeks)->subDay();
            $group = Group::create([
                'code' => 'G-'.$start->format('ym').'-'.str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT),
                'course_id' => $courses[$ci]->id,
                'trainer_id' => $trainers[$ti]->id,
                'room_id' => $rooms[$ri]->id,
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
                'days' => $days,
                'start_time' => $time,
                'end_time' => CarbonImmutable::parse($time)->addHours(2)->format('H:i'),
                'capacity' => min($rooms[$ri]->capacity, 22),
                'status' => match ($phase) {
                    'finished' => GroupStatus::Finished, 'running' => GroupStatus::Running, default => GroupStatus::Open,
                },
            ]);
            app(GenerateSessions::class)->handle($group);
            $this->nameTopics($group);
            $groups->push(['group' => $group, 'phase' => $phase]);
        }

        // ---- Students (250, demo student first) ----
        $demoStudentUser = $users[Role::Student->value];
        $students = collect([Student::create(['user_id' => $demoStudentUser->id, 'name' => 'طالب تجريبي', 'phone' => $demoStudentUser->phone, 'city' => 'غزة - الرمال', 'birth_date' => '2003-05-14'])]);
        $usedPhones = [$demoStudentUser->phone => true];
        while ($students->count() < 250) {
            $phone = '059'.mt_rand(1000000, 9999999);
            if (isset($usedPhones[$phone]) || str_starts_with($phone, '0590000')) {
                continue;
            }
            $usedPhones[$phone] = true;
            $students->push(Student::create([
                'name' => ArabicNames::full(mt_rand(0, 1) ? 'male' : 'female'),
                'phone' => $phone,
                'city' => ArabicNames::REGIONS[array_rand(ArabicNames::REGIONS)],
                'birth_date' => $today->subYears(mt_rand(17, 38))->subDays(mt_rand(0, 364))->toDateString(),
            ]));
        }
        // ~60% of students have activated the app.
        foreach ($students->slice(1) as $s) {
            if (mt_rand(1, 100) <= 60) {
                $u = User::create(['name' => $s->name, 'phone' => $s->phone, 'password' => $password]);
                $u->assignRole(Role::Student->value);
                $s->update(['user_id' => $u->id]);
            }
        }

        // ---- Enrollments + installments ----
        $sizes = ['finished' => 20, 'running' => 16, 'upcoming' => 9];
        $pool = $students->slice(1)->shuffle()->values();
        $cursor = 0;
        $ability = []; // student id → [attendance propensity, grade mean]
        foreach ($groups as $gi => ['group' => $group, 'phase' => $phase]) {
            $members = collect();
            if (in_array($gi, [0, 6, 11], true)) {
                $members->push($students[0]); // demo student: finished (certificate), running (today), upcoming
            }
            while ($members->count() < $sizes[$phase]) {
                $members->push($pool[$cursor % $pool->count()]);
                $cursor++;
            }
            foreach ($members->unique('id') as $student) {
                $ability[$student->id] ??= $student->id === $students[0]->id
                    ? [0.95, 88]
                    : [round(0.99 - (mt_rand(0, 1000) / 1000) ** 2 * 0.36, 3), mt_rand(60, 95)]; // most students attend well; a tail does not
                $this->enroll($student, $group, $phase, $today, $admin, $student->id === $students[0]->id);
            }
        }

        // ---- Attendance (closed sessions) + grades ----
        foreach ($groups as ['group' => $group, 'phase' => $phase]) {
            if ($phase === 'upcoming') {
                continue;
            }
            $enrollments = $group->enrollments()->get();
            $sessions = $group->sessions()->whereDate('date', '<', $today->toDateString())->get();
            $rows = [];
            foreach ($sessions as $session) {
                $openedAt = $session->startsAt()->subMinutes(5);
                $session->update(['status' => SessionStatus::Closed, 'opened_at' => $openedAt, 'closed_at' => $session->endsAt(), 'opened_by' => $group->trainer->user_id]);
                foreach ($enrollments as $e) {
                    if ($e->status === EnrollmentStatus::Dropped && $e->dropped_at && $session->date->lt($e->dropped_at)) {
                        continue;
                    }
                    [$p] = $ability[$e->student_id];
                    $r = mt_rand(1, 1000) / 1000;
                    [$status, $method, $at] = match (true) {
                        $r <= $p * 0.85 => ['present', mt_rand(1, 10) <= 9 ? 'qr' : 'manual', $session->startsAt()->addMinutes(mt_rand(-5, 12))],
                        $r <= $p => ['late', 'qr', $session->startsAt()->addMinutes(mt_rand(16, 40))],
                        $r <= $p + 0.03 => ['excused', 'manual', null],
                        default => ['absent', 'system', null],
                    };
                    $rows[] = [
                        'group_session_id' => $session->id, 'student_id' => $e->student_id, 'status' => $status, 'method' => $method,
                        'scanned_at' => $at?->toDateTimeString(), 'recorded_by' => $method === 'qr' ? null : $group->trainer->user_id,
                        'created_at' => $session->endsAt()->toDateTimeString(), 'updated_at' => $session->endsAt()->toDateTimeString(),
                    ];
                }
            }
            foreach (array_chunk($rows, 500) as $chunk) {
                DB::table('attendances')->insert($chunk);
            }

            // Assessments: finished groups have all three; running groups only the midterm (held).
            $defs = $phase === 'finished'
                ? [['اختبار منتصف الدورة', 30], ['المشروع العملي', 30], ['الاختبار النهائي', 40]]
                : [['اختبار منتصف الدورة', 30]];
            $span = $group->start_date->diffInDays($group->end_date);
            foreach ($defs as $k => [$title, $weight]) {
                $heldOn = $group->start_date->addDays((int) ($span * [0.5, 0.85, 1.0][$k]));
                $assessment = Assessment::create(['group_id' => $group->id, 'title' => $title, 'weight' => $weight, 'max_score' => 100, 'held_on' => min($heldOn->toDateString(), $today->subDay()->toDateString())]);
                $grades = [];
                foreach ($enrollments as $e) {
                    if ($e->status === EnrollmentStatus::Dropped) {
                        continue;
                    }
                    $mean = $ability[$e->student_id][1];
                    $grades[] = [
                        'assessment_id' => $assessment->id, 'student_id' => $e->student_id,
                        'score' => max(20, min(100, $mean + mt_rand(-12, 10))), 'graded_by' => $group->trainer->user_id,
                        'created_at' => now(), 'updated_at' => now(),
                    ];
                }
                DB::table('grades')->insert($grades);
            }
        }

        // ---- Certificates: eligible enrollments of finished groups (80 total, 2 revoked) ----
        $issuer = app(IssueCertificate::class);
        $issued = collect();
        foreach ($groups->where('phase', 'finished') as ['group' => $group]) {
            foreach ($group->enrollments()->get() as $e) {
                if ($issued->count() >= 80) {
                    break 2;
                }
                if (EnrollmentProgress::for($e)->eligibility()->eligible()) {
                    $issued->push($issuer->handle($e, $users[Role::Registrar->value], CarbonImmutable::parse($group->end_date->toDateString().' 10:00', Clock::TZ)->addDays(mt_rand(2, 6))->utc()));
                }
            }
        }
        // Top up to exactly 80 if needed: settle the remaining balance of near-eligible students, then issue.
        foreach ($groups->where('phase', 'finished') as ['group' => $group]) {
            foreach ($group->enrollments()->whereDoesntHave('certificates')->get() as $e) {
                if ($issued->count() >= 80) {
                    break 2;
                }
                $elig = EnrollmentProgress::for($e)->eligibility();
                if ($elig->reasons !== [] && array_diff($elig->reasons, ['payment', 'grade']) === []) {
                    if (in_array('grade', $elig->reasons, true)) {
                        // a resit lifted the final exam score
                        $final = $group->assessments()->orderByDesc('weight')->first();
                        DB::table('grades')->where('assessment_id', $final->id)->where('student_id', $e->student_id)->update(['score' => 100]);
                        if (! EnrollmentProgress::for($e)->eligibility()->eligible() && EnrollmentProgress::for($e)->eligibility()->reasons !== ['payment']) {
                            continue;
                        }
                    }
                    foreach ($e->installments()->whereNull('paid_at')->get() as $inst) {
                        // Settled early when the due date is still ahead: never a payment dated in the future.
                        $this->pay($inst, $inst->due_date->toImmutable()->addDays(mt_rand(0, 10))->min($today), $users[Role::Registrar->value]);
                    }
                    $issued->push($issuer->handle($e, $users[Role::Registrar->value], CarbonImmutable::parse($group->end_date->toDateString())->addDays(8)->min($today)));
                }
            }
        }
        $revoker = app(RevokeCertificate::class);
        $issued->filter(fn ($c) => $c->enrollment->student_id !== $students[0]->id)->slice(5, 2)->each(fn ($c) => $revoker->handle($c, 'خطأ في بيانات الطالب — أُعيد إصدارها بعد التصحيح'));

        // ---- Public pre-registration requests ----
        $published = $courses->where('status', CourseStatus::Published)->values();
        for ($i = 0; $i < 12; $i++) {
            $course = $published[$i % $published->count()];
            RegistrationRequest::create([
                'course_id' => $course->id,
                'group_id' => $course->groups()->where('status', GroupStatus::Open->value)->value('id'),
                'name' => ArabicNames::person(),
                'phone' => '0597'.mt_rand(100000, 999999),
                'city' => ArabicNames::REGIONS[array_rand(ArabicNames::REGIONS)],
                'message' => $i % 3 === 0 ? 'هل يوجد موعد مسائي؟' : null,
                'status' => [RequestStatus::New, RequestStatus::New, RequestStatus::Contacted, RequestStatus::Rejected][$i % 4],
                'created_at' => $today->subDays(mt_rand(0, 20)),
            ]);
        }
    }

    private function enroll(Student $student, Group $group, string $phase, CarbonImmutable $today, User $by, bool $demo): void
    {
        $course = $group->course;
        $discount = mt_rand(1, 100) <= 20 ? (int) round($course->price_minor * [0.1, 0.15, 0.2][mt_rand(0, 2)] / 100) * 100 : 0;
        $plan = $demo || mt_rand(1, 100) <= 55 ? PaymentPlan::Installments : PaymentPlan::Full;
        $count = $plan === PaymentPlan::Full ? 1 : ($demo ? 3 : mt_rand(2, 4));
        $enrolledAt = $group->start_date->toImmutable()->subDays(mt_rand(3, 20))->min($today); // never in the future
        $dropped = ! $demo && $phase !== 'upcoming' && mt_rand(1, 100) <= 5;
        $enrollment = Enrollment::create([
            'student_id' => $student->id, 'group_id' => $group->id,
            'list_price_minor' => $course->price_minor, 'discount_minor' => $discount,
            'price_minor' => $course->price_minor - $discount, 'currency' => $course->currency,
            'payment_plan' => $plan,
            'status' => $dropped ? EnrollmentStatus::Dropped : ($phase === 'upcoming' && mt_rand(1, 10) === 1 ? EnrollmentStatus::Pending : EnrollmentStatus::Active),
            'enrolled_at' => $enrolledAt,
            'dropped_at' => $dropped ? $group->start_date->toImmutable()->addDays(mt_rand(7, 20)) : null,
        ]);
        // Demo student: running group's 2nd installment falls due within 3 days (shows in reminders).
        $firstDue = $plan === PaymentPlan::Full ? $enrolledAt->toDateString() : $group->start_date->toDateString();
        $rows = InstallmentSplitter::split($enrollment->price_minor, $count, $firstDue);
        if ($demo && $phase === 'running') {
            $rows[1]['due_date'] = $today->addDays(2)->toDateString();
        }
        foreach ($rows as $row) {
            $inst = Installment::create($row + ['enrollment_id' => $enrollment->id, 'currency' => $course->currency]);
            $due = $inst->due_date->toImmutable();
            if ($due->gt($today)) {
                continue; // future installments are unpaid
            }
            $payProbability = match ($phase) {
                'finished' => 93, 'running' => 82, default => 70,
            };
            if ($demo || (! $dropped && mt_rand(1, 100) <= $payProbability)) {
                $this->pay($inst, $due->addDays(mt_rand(-3, 6))->min($today), $by);
            }
        }
    }

    private function pay(Installment $inst, CarbonImmutable $day, User $by): void
    {
        $this->receiptSeq++;
        $paidAt = $day->setTime(mt_rand(9, 17), mt_rand(0, 59))->min(Clock::now()); // today's payments: not later than now
        $inst->update([
            'paid_at' => $paidAt->utc(),
            'payment_method' => [PaymentMethod::Cash, PaymentMethod::Cash, PaymentMethod::Wallet, PaymentMethod::BankTransfer][mt_rand(0, 3)],
            'receipt_no' => 'RC-'.$paidAt->year.'-'.str_pad((string) $this->receiptSeq, 6, '0', STR_PAD_LEFT),
            'fx_rate_to_ils' => (float) config('academia.fx_to_ils.'.$inst->currency->value),
            'received_by' => $by->id,
        ]);
    }

    private function nameTopics(Group $group): void
    {
        $sessions = $group->sessions()->get();
        $n = $sessions->count();
        foreach ($sessions as $i => $session) {
            $topic = match (true) {
                $i === 0 => 'مقدمة وتعارف وأهداف الدورة',
                $i === $n - 1 => 'مراجعة ختامية وعرض المشاريع',
                default => 'الوحدة '.($i + 1).': '.Str::limit($group->course->title, 40, ''),
            };
            $session->update(['topic' => $topic]);
        }
    }
}
