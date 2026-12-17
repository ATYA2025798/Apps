<?php

use App\Actions\Subscriptions\SubscribeMember;
use App\Enums\Role;
use App\Models\ClassSession;
use App\Models\GymClass;
use App\Models\Member;
use App\Models\Plan;
use App\Models\Section;
use App\Models\Subscription;
use App\Models\Trainer;
use App\Models\User;
use App\Support\Clock;
use Carbon\CarbonImmutable;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Every test runs at a fixed instant: Saturday 2026-12-19 10:00 in Gaza (08:00 UTC). */
const TEST_NOW = '2026-12-19 10:00:00';

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(function () {
        travelToLocal(TEST_NOW);
        $this->seed(RolesSeeder::class);
        Storage::fake('public');
    })
    ->in('Feature');

pest()->extend(TestCase::class)
    ->beforeEach(fn () => travelToLocal(TEST_NOW))
    ->in('Unit');

/** Freeze time at a Gaza-local wall-clock moment. */
function travelToLocal(string $local): CarbonImmutable
{
    $at = CarbonImmutable::parse($local, 'Asia/Gaza');
    Carbon::setTestNow($at->utc());
    CarbonImmutable::setTestNow($at->utc());

    return $at;
}

function userWithRole(Role $role, array $attrs = []): User
{
    return User::factory()->create($attrs)->assignRole($role->value);
}

function admin(): User
{
    return userWithRole(Role::Admin);
}

function reception(): User
{
    return userWithRole(Role::Reception);
}

function trainerUser(): User
{
    $u = userWithRole(Role::Trainer);
    Trainer::factory()->create(['user_id' => $u->id]);

    return $u->refresh();
}

/** A member linked to a login account, in $section (default: a new men's section open all day). */
function memberUser(?Section $section = null, array $attrs = []): User
{
    $u = userWithRole(Role::Member);
    Member::factory()->create(['user_id' => $u->id, 'section_id' => ($section ?? Section::factory()->create())->id] + $attrs);

    return $u->refresh();
}

function d(int $offset): string
{
    return Clock::addDays(Clock::today(), $offset);
}

/** Subscription covering [today+$from, today+$to] for $member. */
function subscribe(Member $member, ?Plan $plan = null, int $from = -5, int $to = 24, array $attrs = []): Subscription
{
    $plan ??= Plan::factory()->create();

    return Subscription::factory()->create([
        'member_id' => $member->id, 'plan_id' => $plan->id, 'start_date' => d($from), 'end_date' => d($to),
        'price_minor' => $plan->price_minor, 'currency' => $plan->currency,
    ] + $attrs);
}

function renew(Member $member, Plan $plan): Subscription
{
    return app(SubscribeMember::class)->handle($member, $plan);
}

/** A future session (default: tomorrow 18:00 Gaza) of a class in $section. */
function sessionIn(Section $section, string $localStart = '2026-12-20 18:00', int $capacity = 10, ?Trainer $trainer = null): ClassSession
{
    $class = GymClass::factory()->create(['section_id' => $section->id, 'capacity' => $capacity] + ($trainer ? ['trainer_id' => $trainer->id] : []));
    $start = CarbonImmutable::parse($localStart, 'Asia/Gaza')->utc();

    return ClassSession::create(['gym_class_id' => $class->id, 'starts_at' => $start, 'ends_at' => $start->addHour(), 'capacity' => $capacity]);
}
