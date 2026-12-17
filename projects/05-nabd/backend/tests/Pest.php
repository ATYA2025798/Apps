<?php

use App\Enums\BloodType;
use App\Enums\Component;
use App\Enums\Role;
use App\Models\BloodRequest;
use App\Models\Donor;
use App\Models\Hospital;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(function () {
        $this->seed(RolesSeeder::class);
        // Thursday 2026-12-17, 10:00 Gaza time
        Date::setTestNow(CarbonImmutable::parse('2026-12-17 10:00', 'Asia/Gaza'));
    })
    ->afterEach(fn () => Date::setTestNow())
    ->in('Feature');

pest()->extend(TestCase::class)->in('Unit');

/** Gaza City centre used by the helpers below. */
const GAZA = [31.52, 34.45];

function admin(): User
{
    return User::factory()->admin()->create();
}

/** A verified hospital in Gaza City (with coordinates) and one staff login. @return array{hospital: Hospital, staff: User} */
function hospitalSetup(array $attrs = [], bool $verified = true): array
{
    $hospital = Hospital::factory()->create($attrs + ['city' => 'غزة', 'lat' => GAZA[0], 'lng' => GAZA[1]]);
    if ($verified) {
        $hospital->forceFill(['verified_at' => now()])->save();
    }
    $staff = User::factory()->staff($hospital->id)->create();

    return ['hospital' => $hospital->refresh(), 'staff' => $staff];
}

/** A donor (with user) near Gaza City by default. */
function donor(BloodType $type = BloodType::OPos, array $attrs = []): Donor
{
    return Donor::factory()->create($attrs + ['blood_type' => $type, 'city' => 'غزة', 'lat' => GAZA[0], 'lng' => GAZA[1]]);
}

function bloodRequest(Hospital $hospital, BloodType $type = BloodType::OPos, array $attrs = []): BloodRequest
{
    return BloodRequest::factory()->create($attrs + ['hospital_id' => $hospital->id, 'blood_type' => $type, 'component' => Component::Whole]);
}

/** Move the clock (Gaza local time). */
function travel(string $when): void
{
    Date::setTestNow(CarbonImmutable::parse($when, 'Asia/Gaza'));
}

function asRole(Role $role): User
{
    return User::factory()->withRole($role)->create();
}
