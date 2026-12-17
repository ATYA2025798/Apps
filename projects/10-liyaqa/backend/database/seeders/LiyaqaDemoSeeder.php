<?php

namespace Database\Seeders;

use App\Actions\Classes\GenerateSessions;
use App\Actions\Payments\RecordPayment;
use App\Enums\BookingStatus;
use App\Enums\CheckInResult;
use App\Enums\Currency;
use App\Enums\DenyReason;
use App\Enums\Gender;
use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Enums\SectionKind;
use App\Enums\SubscriptionStatus;
use App\Models\Booking;
use App\Models\ClassSession;
use App\Models\GymClass;
use App\Models\Measurement;
use App\Models\Member;
use App\Models\Plan;
use App\Models\Section;
use App\Models\Subscription;
use App\Models\Trainer;
use App\Models\User;
use App\Models\WorkoutPlan;
use App\Support\Clock;
use Carbon\CarbonImmutable;
use Database\Support\ArabicNames;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Spec §7 volumes: 2 sections (men/women), 4 plans, 250 members, subscriptions in every status,
 * ~3 months of check-ins, 6 trainers, 12 weekly classes, measurements for 40 members. All people are fictional.
 */
class LiyaqaDemoSeeder extends Seeder
{
    public const MEMBERS = 250;

    public function run(): void
    {
        mt_srand(2026);
        $today = Clock::today();

        $men = Section::create([
            'name' => 'قسم الرجال', 'kind' => SectionKind::Men,
            'opening_hours' => array_fill_keys(['sat', 'sun', 'mon', 'tue', 'wed', 'thu'], [['06:00', '23:00']]) + ['fri' => [['14:00', '22:00']]],
        ]);
        $women = Section::create([
            'name' => 'قسم النساء', 'kind' => SectionKind::Women,
            'opening_hours' => array_fill_keys(['sat', 'sun', 'mon', 'tue', 'wed', 'thu'], [['08:00', '14:00'], ['16:00', '20:00']]) + ['fri' => []],
        ]);

        $plans = collect([
            Plan::create(['name' => 'شهري مفتوح', 'duration_days' => 30, 'price_minor' => 15000, 'currency' => Currency::ILS, 'class_limit' => null, 'max_freeze_days' => 7]),
            Plan::create(['name' => 'شهري + 8 حصص', 'duration_days' => 30, 'price_minor' => 12000, 'currency' => Currency::ILS, 'class_limit' => 8, 'max_freeze_days' => 5]),
            Plan::create(['name' => 'ربع سنوي', 'duration_days' => 90, 'price_minor' => 40000, 'currency' => Currency::ILS, 'class_limit' => null, 'max_freeze_days' => 15]),
            Plan::create(['name' => 'سنوي', 'duration_days' => 365, 'price_minor' => 40000, 'currency' => Currency::USD, 'class_limit' => null, 'max_freeze_days' => 30]),
        ]);

        // ---- trainers (the demo trainer account + 5 more) ----
        $trainerUsers = collect([User::query()->where('phone', '0590000003')->firstOrFail()]);
        for ($i = 0; $i < 5; $i++) {
            $gender = $i < 3 ? 'male' : 'female';
            $trainerUsers->push(User::create([
                'name' => 'كابتن '.ArabicNames::person($gender), 'phone' => '05970000'.str_pad((string) ($i + 10), 2, '0', STR_PAD_LEFT),
                'password' => 'password', 'is_active' => true,
            ])->assignRole(Role::Trainer->value));
        }
        $specialties = ['كمال أجسام', 'لياقة عامة', 'كروس فت', 'تأهيل إصابات', 'يوغا وإطالات', 'لياقة نسائية'];
        $trainers = $trainerUsers->values()->map(fn (User $u, int $i) => Trainer::create([
            'user_id' => $u->id, 'specialty' => $specialties[$i], 'bio' => 'مدرب معتمد (بيانات تجريبية).',
        ]));
        $menTrainers = $trainers->slice(0, 4)->values();
        $womenTrainers = $trainers->slice(4)->values();

        // ---- members ----
        $admin = User::query()->where('phone', '0590000001')->first();
        $reception = User::query()->where('phone', '0590000002')->first();
        $members = collect();
        $demoMember = User::query()->where('phone', '0590000004')->first();
        $demoMember2 = User::query()->where('phone', '0590000005')->first();
        $members->push(Member::create(['name' => 'يوسف النجار', 'phone' => '0590000004', 'gender' => Gender::Male, 'section_id' => $men->id,
            'birth_date' => '1996-04-12', 'user_id' => $demoMember?->id, 'health_notes' => 'لا شيء']));
        $members->push(Member::create(['name' => 'سلمى العطار', 'phone' => '0590000005', 'gender' => Gender::Female, 'section_id' => $women->id,
            'birth_date' => '1999-09-03', 'user_id' => $demoMember2?->id]));
        for ($i = 2; $i < self::MEMBERS; $i++) {
            $female = mt_rand(1, 100) <= 40;
            $members->push(Member::create([
                'name' => ArabicNames::person($female ? 'female' : 'male'),
                'phone' => '05'.mt_rand(6, 9).str_pad((string) mt_rand(0, 9999999), 7, '0', STR_PAD_LEFT),
                'gender' => $female ? Gender::Female : Gender::Male,
                'birth_date' => CarbonImmutable::parse($today)->subYears(mt_rand(16, 55))->subDays(mt_rand(0, 364))->toDateString(),
                'section_id' => $female ? $women->id : $men->id,
                'health_notes' => mt_rand(1, 100) <= 12 ? collect(['ضغط مرتفع — تمارين معتدلة', 'إصابة سابقة في الركبة', 'ربو خفيف', 'آلام أسفل الظهر'])->random() : null,
                'is_active' => mt_rand(1, 100) > 2,
            ]));
        }

        // ---- subscriptions: every status (spec §7) ----
        // profile weights: active 55%, expiring within 7 days 8%, frozen 5%, expired 22%, cancelled 4%, none 6%
        foreach ($members as $idx => $member) {
            $profile = match (true) {
                $idx < 2 => 'active',
                default => $this->weighted(['active' => 55, 'expiring' => 8, 'frozen' => 5, 'expired' => 22, 'cancelled' => 4, 'none' => 6]),
            };
            if ($profile === 'none') {
                continue;
            }
            $plan = $idx === 1 ? $plans[1] : $plans[$this->weighted([0 => 50, 1 => 25, 2 => 18, 3 => 7])];

            // an older, expired subscription for ~half the members (renewal-rate report)
            if (mt_rand(0, 1) === 1 || $profile === 'expired') {
                $oldEnd = Clock::addDays($today, -mt_rand(12, 70));
                $this->subscription($member, $plan, Clock::addDays($oldEnd, -$plan->duration_days + 1), $oldEnd, SubscriptionStatus::Expired, $reception);
            }
            if ($profile === 'expired') {
                continue;
            }

            [$start, $status] = match ($profile) {
                'active', 'frozen' => [Clock::addDays($today, -mt_rand(0, min(25, $plan->duration_days - 8))), SubscriptionStatus::Active],
                'expiring' => [Clock::addDays($today, -($plan->duration_days - mt_rand(1, 7))), SubscriptionStatus::Active],
                'cancelled' => [Clock::addDays($today, -mt_rand(3, 15)), SubscriptionStatus::Cancelled],
            };
            $sub = $this->subscription($member, $plan, $start, Clock::addDays($start, $plan->duration_days - 1), $status, $reception);
            if ($profile === 'frozen') {
                $days = min($plan->max_freeze_days, mt_rand(3, 7));
                $from = Clock::addDays($today, -mt_rand(0, 2));
                $sub->freezes()->create(['from_date' => $from, 'to_date' => Clock::addDays($from, $days - 1), 'days' => $days,
                    'reason' => collect(['سفر', 'وعكة صحية', 'امتحانات', 'ظرف عائلي'])->random(), 'created_by' => $reception?->id]);
                $sub->update(['status' => SubscriptionStatus::Frozen, 'frozen_days_used' => $days, 'end_date' => Clock::addDays($sub->end_date, $days)]);
            }
        }

        // ---- trainer assignments (demo trainer gets 12 men incl. the demo member) ----
        $menMembers = $members->filter(fn (Member $m) => $m->section_id === $men->id)->values();
        $womenMembers = $members->filter(fn (Member $m) => $m->section_id === $women->id)->values();
        $trainers[0]->members()->attach($menMembers->take(12)->pluck('id'));
        foreach ($menTrainers->slice(1) as $k => $t) {
            $t->members()->attach($menMembers->slice(12 + $k * 10, 10)->pluck('id'));
        }
        foreach ($womenTrainers as $k => $t) {
            $t->members()->attach($womenMembers->slice($k * 10, 10)->pluck('id'));
        }

        // ---- measurements for 40 members (monthly over ~3 months) + workout plans ----
        $measured = $menMembers->take(25)->concat($womenMembers->take(15));
        $rows = [];
        foreach ($measured as $m) {
            $trainer = $trainers->first(fn (Trainer $t) => $t->members()->whereKey($m->id)->exists()) ?? $trainers[0];
            $weight = $m->gender === Gender::Female ? mt_rand(55, 85) : mt_rand(68, 110);
            $fat = $m->gender === Gender::Female ? mt_rand(24, 36) : mt_rand(14, 30);
            $waist = $m->gender === Gender::Female ? mt_rand(68, 92) : mt_rand(80, 104);
            for ($k = 3; $k >= 0; $k--) {
                $rows[] = [
                    'member_id' => $m->id, 'trainer_id' => $trainer->id, 'created_by' => $trainer->user_id,
                    'measured_on' => Clock::addDays($today, -$k * 28 - mt_rand(0, 3)),
                    'weight_kg' => round($weight - (3 - $k) * (mt_rand(3, 12) / 10), 2),
                    'body_fat_pct' => round($fat - (3 - $k) * (mt_rand(2, 8) / 10), 1),
                    'circumferences' => json_encode(['chest' => mt_rand(85, 115), 'waist' => $waist - (3 - $k), 'hips' => mt_rand(90, 110), 'arm' => mt_rand(28, 40), 'thigh' => mt_rand(50, 65)]),
                    'notes' => null, 'client_uuid' => null, 'created_at' => now(), 'updated_at' => now(),
                ];
            }
            WorkoutPlan::create([
                'member_id' => $m->id, 'trainer_id' => $trainer->id, 'title' => 'برنامج 3 أيام — مبتدئ متقدم',
                'days' => $this->workoutDays(), 'notes' => 'إحماء 10 دقائق قبل كل تمرين، وشرب الماء.',
            ]);
        }
        DB::table('measurements')->insert($rows);

        // ---- 12 weekly classes (8 men, 4 women) + sessions (past 14 days → next 14 days) ----
        $classes = collect([
            ['كروس فت', $men, 0, 6, '18:00', 60, 14], ['كروس فت', $men, 2, 1, '18:00', 60, 14], ['كروس فت', $men, 2, 3, '18:00', 60, 14],
            ['تمارين وظيفية', $men, 1, 0, '07:00', 45, 12], ['تمارين وظيفية', $men, 1, 2, '07:00', 45, 12],
            ['دائري حرق دهون', $men, 3, 4, '20:00', 45, 16], ['تأهيل ومرونة', $men, 3, 6, '10:00', 50, 8], ['ملاكمة لياقة', $men, 0, 5, '16:00', 60, 10],
            ['يوغا', $women, 4, 6, '09:00', 60, 12], ['يوغا', $women, 4, 1, '09:00', 60, 12],
            ['زومبا', $women, 5, 0, '17:00', 45, 18], ['لياقة نسائية', $women, 5, 3, '17:00', 45, 15],
        ])->map(function ($c) use ($trainers) {
            [$name, $section, $t, $weekday, $time, $duration, $capacity] = $c;

            return GymClass::create(['name' => $name, 'section_id' => $section->id, 'trainer_id' => $trainers[$t]->id,
                'weekday' => $weekday, 'start_time' => $time, 'duration_minutes' => $duration, 'capacity' => $capacity]);
        });
        app(GenerateSessions::class)->handle(28, Clock::addDays($today, -14));

        // bookings: fill sessions 40–90% with eligible members of the section
        ClassSession::query()->with('gymClass')->get()->each(function (ClassSession $s) use ($members, $today) {
            $date = Clock::today($s->starts_at);
            $eligible = $members->filter(fn (Member $m) => $m->section_id === $s->gymClass->section_id)
                ->map(fn (Member $m) => [$m, $m->subscriptionOn($date)])
                ->filter(fn ($p) => $p[1] && $p[1]->status !== SubscriptionStatus::Expired && ! $p[1]->isFrozenOn($date))
                ->shuffle()->take((int) ($s->capacity * mt_rand(40, 90) / 100));
            foreach ($eligible as [$m, $sub]) {
                $credits = $sub->credits();
                if ($credits['limit'] !== null && $credits['remaining'] <= 0) {
                    continue;
                }
                $past = $s->starts_at->isPast();
                $status = $past ? (mt_rand(1, 100) <= 82 ? BookingStatus::Attended : BookingStatus::NoShow)
                    : (mt_rand(1, 100) <= 8 ? BookingStatus::Cancelled : BookingStatus::Booked);
                Booking::create(['class_session_id' => $s->id, 'member_id' => $m->id, 'subscription_id' => $sub->id,
                    'status' => $status, 'credit_refunded' => $status === BookingStatus::Cancelled,
                    'cancelled_at' => $status === BookingStatus::Cancelled ? now() : null, 'client_uuid' => (string) Str::uuid()]);
            }
        });

        // ---- ~3 months of check-ins (bulk insert) ----
        $this->seedCheckIns($members, $men, $women, $reception);
    }

    private function subscription(Member $member, Plan $plan, string $start, string $end, SubscriptionStatus $status, ?User $by): Subscription
    {
        $discount = mt_rand(1, 100) <= 15 ? (int) ($plan->price_minor * 0.1) : 0;
        $sub = Subscription::create([
            'member_id' => $member->id, 'plan_id' => $plan->id, 'start_date' => $start, 'end_date' => $end,
            'status' => $status === SubscriptionStatus::Cancelled ? SubscriptionStatus::Active : $status,
            'price_minor' => $plan->price_minor, 'discount_minor' => $discount, 'currency' => $plan->currency,
            'cancelled_at' => $status === SubscriptionStatus::Cancelled ? now() : null, 'created_by' => $by?->id,
        ]);
        $paidAt = CarbonImmutable::parse($start, Clock::TZ)->setTime(mt_rand(8, 21), mt_rand(0, 59))->utc();
        $due = $sub->dueMinor();
        // most pay in full; ~12% pay in two instalments; ~5% still owe the rest
        $first = mt_rand(1, 100) <= 17 ? intdiv($due, 2) : $due;
        $method = PaymentMethod::from($this->weighted(['cash' => 75, 'transfer' => 10, 'wallet' => 15]));
        app(RecordPayment::class)->handle($sub, $first, $plan->currency, $method, $by, null, $paidAt->isFuture() ? now() : $paidAt);
        if ($first < $due && mt_rand(1, 100) <= 70) {
            $second = $paidAt->addDays(mt_rand(5, 15));
            app(RecordPayment::class)->handle($sub, $due - $first, $plan->currency, PaymentMethod::Cash, $by, null, $second->isFuture() ? now() : $second);
        }
        if ($status === SubscriptionStatus::Cancelled) {
            $sub->update(['status' => $status, 'notes' => 'ألغي بطلب العضو (تجريبي)']);
        }

        return $sub;
    }

    private function seedCheckIns($members, Section $men, Section $women, ?User $reception): void
    {
        $rows = [];
        $start = CarbonImmutable::parse(Clock::today(), Clock::TZ)->subDays(90);
        foreach ($members as $m) {
            $subs = $m->subscriptions()->with('freezes')->get();
            $habit = mt_rand(1, 5); // visits per week
            $section = $m->section_id === $men->id ? $men : $women;
            for ($d = 0; $d <= 90; $d++) {
                $day = $start->addDays($d);
                if (mt_rand(1, 7) > $habit) {
                    continue;
                }
                $date = $day->toDateString();
                $sub = $subs->first(fn (Subscription $s) => $s->status !== SubscriptionStatus::Cancelled && $s->start_date <= $date && $s->end_date >= $date);
                $hour = $section->kind === SectionKind::Women ? collect([9, 10, 11, 12, 17, 18, 19])->random() : collect([6, 7, 8, 16, 17, 18, 19, 19, 20, 20, 21, 22])->random();
                $at = $day->setTime($hour, mt_rand(0, 59));
                if ($at->isFuture()) {
                    continue;
                }
                $reason = null;
                if (! $sub) {
                    if (mt_rand(1, 100) > 6) {
                        continue; // most lapsed members stop coming; a few try
                    }
                    $reason = DenyReason::Expired;
                } elseif ($sub->isFrozenOn($date)) {
                    if (mt_rand(1, 100) > 10) {
                        continue;
                    }
                    $reason = DenyReason::Frozen;
                } elseif (! $section->hours()->isOpenAt($at)) {
                    if (mt_rand(1, 100) > 8) {
                        continue; // members mostly know the hours
                    }
                    $reason = DenyReason::OutsideHours;
                }
                $rows[] = [
                    'member_id' => $m->id, 'section_id' => $section->id, 'checked_at' => $at->utc()->format('Y-m-d H:i:s'),
                    'result' => $reason ? CheckInResult::Denied->value : CheckInResult::Allowed->value, 'reason' => $reason?->value,
                    'counted' => $reason === null, 'device_id' => 'reception-1', 'client_uuid' => (string) Str::uuid(),
                    'checked_by' => $reception?->id, 'created_at' => now(), 'updated_at' => now(),
                ];
                if (count($rows) >= 500) {
                    DB::table('check_ins')->insert($rows);
                    $rows = [];
                }
            }
        }
        if ($rows) {
            DB::table('check_ins')->insert($rows);
        }
    }

    /** @return list<array<string, mixed>> */
    private function workoutDays(): array
    {
        $ex = fn ($name, $sets, $reps, $rest = 90) => ['name' => $name, 'sets' => $sets, 'reps' => $reps, 'rest_sec' => $rest, 'notes' => null];

        return [
            ['name' => 'اليوم 1 — صدر وترايسبس', 'exercises' => [$ex('ضغط بار مستوٍ', 4, '8-10'), $ex('ضغط دمبل مائل', 3, '10-12'), $ex('تفتيح كيبل', 3, '12-15', 60), $ex('ترايسبس حبل', 3, '12', 60)]],
            ['name' => 'اليوم 2 — ظهر وبايسبس', 'exercises' => [$ex('سحب أمامي', 4, '10'), $ex('تجديف بار', 3, '8-10'), $ex('سحب أرضي', 3, '12', 60), $ex('بايسبس دمبل', 3, '12', 60)]],
            ['name' => 'اليوم 3 — أرجل وأكتاف', 'exercises' => [$ex('سكوات', 4, '8', 120), $ex('دفع أرجل', 3, '12'), $ex('ضغط أكتاف دمبل', 3, '10'), $ex('رفرفة جانبي', 3, '15', 45)]],
        ];
    }

    /** @param array<string|int, int> $weights */
    private function weighted(array $weights): string|int
    {
        $r = mt_rand(1, array_sum($weights));
        foreach ($weights as $k => $w) {
            if (($r -= $w) <= 0) {
                return $k;
            }
        }

        return array_key_first($weights);
    }
}
