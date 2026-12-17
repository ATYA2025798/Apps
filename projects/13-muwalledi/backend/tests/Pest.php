<?php

use App\Actions\Billing\IssuePeriod;
use App\Actions\Readings\RecordReading;
use App\Enums\BillingType;
use App\Enums\PeriodStatus;
use App\Enums\PeriodType;
use App\Enums\ReadingSource;
use App\Enums\Role;
use App\Enums\SubscriberCategory;
use App\Models\BillingPeriod;
use App\Models\Line;
use App\Models\MeterReading;
use App\Models\PowerSource;
use App\Models\Subscriber;
use App\Models\Tariff;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(function () {
        $this->seed(RolesSeeder::class);
        Cache::forget('muwalledi.settings');
        Storage::fake('public');
        Storage::fake('local');
    })
    ->in('Feature', 'Unit');

function userWithRole(Role $role, array $attrs = []): User
{
    return User::factory()->create($attrs)->assignRole($role->value);
}

function admin(array $attrs = []): User
{
    return userWithRole(Role::Admin, $attrs);
}

function accountant(array $attrs = []): User
{
    return userWithRole(Role::Accountant, $attrs);
}

function collector(array $attrs = []): User
{
    return userWithRole(Role::Collector, $attrs);
}

function subscriberUser(?Subscriber $subscriber = null, array $attrs = []): User
{
    $user = userWithRole(Role::Subscriber, $attrs);
    $subscriber?->update(['user_id' => $user->id]);

    return $user;
}

function line(?User $collector = null, ?PowerSource $source = null): Line
{
    return Line::factory()->create(['collector_id' => $collector?->id, 'power_source_id' => ($source ?? PowerSource::factory()->create())->id]);
}

function subscriber(?Line $line = null, array $attrs = []): Subscriber
{
    return Subscriber::factory()->create(['line_id' => ($line ?? line())->id] + $attrs)->load('activeMeter');
}

function tariff(BillingType $type, int $priceMinor, array $attrs = []): Tariff
{
    return Tariff::factory()->create(array_merge([
        'billing_type' => $type,
        'price_minor' => $priceMinor,
        'period_type' => $type === BillingType::Metered ? null : PeriodType::Weekly,
        'category' => SubscriberCategory::Residential,
    ], $attrs));
}

/** A weekly period (Gaza dates) starting $daysAgo days ago. */
function period(int $daysAgo = 7, int $length = 7, PeriodType $type = PeriodType::Weekly): BillingPeriod
{
    $start = CarbonImmutable::now('Asia/Gaza')->subDays($daysAgo)->startOfDay();

    return BillingPeriod::query()->create([
        'starts_on' => $start->toDateString(),
        'ends_on' => $start->addDays($length - 1)->toDateString(),
        'type' => $type,
        'status' => PeriodStatus::Open,
    ]);
}

/** Records a reading through the real action (collector of the line, or an admin). */
function reading(Subscriber $s, int $value, $at = null, ?User $by = null, bool $rollover = false): MeterReading
{
    $by ??= $s->line->collector ?? admin();

    return app(RecordReading::class)->handle($s->fresh(['activeMeter', 'line']), $value, $at ?? now()->subMinutes(5), $by,
        $by->isCollector() ? ReadingSource::App : ReadingSource::Dashboard, rollover: $rollover);
}

function issue(BillingPeriod $period, ?User $by = null): array
{
    return app(IssuePeriod::class)->handle($period, $by ?? accountant());
}

/** Gaza local time (string like "2026-12-10 12:00") → UTC Carbon. */
function gaza(string $local): CarbonImmutable
{
    return CarbonImmutable::parse($local, 'Asia/Gaza')->utc();
}

/** Noon (Gaza) $n days ago, as UTC. */
function daysAgo(int $n, string $time = '12:00'): CarbonImmutable
{
    return gaza(CarbonImmutable::now('Asia/Gaza')->subDays($n)->toDateString().' '.$time);
}
