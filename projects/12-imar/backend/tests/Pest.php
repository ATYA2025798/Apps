<?php

use App\Actions\Field\SubmitAssessment;
use App\Enums\Role;
use App\Models\Area;
use App\Models\Assessment;
use App\Models\BoqItem;
use App\Models\Building;
use App\Models\Partner;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Str;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(function () {
        $this->seed(RolesSeeder::class);
        // Thursday 2026-12-17, 10:00 Gaza time.
        Date::setTestNow(CarbonImmutable::parse('2026-12-17 10:00', 'Asia/Gaza'));
    })
    ->afterEach(fn () => Date::setTestNow())
    ->in('Feature');

// Unit tests boot the framework (config, translations) but never touch the database.
pest()->extend(TestCase::class)->in('Unit');

function userWithRole(Role $role, array $attrs = []): User
{
    return User::factory()->create($attrs)->assignRole($role->value);
}

/**
 * Two areas (North / South), a small BOQ catalogue (rebuild RB-01 at $300/m², walls MS-01 at $28/m², window DW-03 at $90/m²),
 * an admin, a reviewer and an engineer for North, another engineer and reviewer for South, and an implementing partner with its user.
 *
 * @return array<string, mixed>
 */
function imar(): array
{
    $north = Area::factory()->create(['governorate' => 'محافظة الساحل', 'name' => 'حي الياسمين', 'code' => 'NOR', 'center_lat' => 31.52, 'center_lng' => 34.44]);
    $south = Area::factory()->create(['governorate' => 'محافظة الوادي', 'name' => 'حي الزيتونة', 'code' => 'SOU', 'center_lat' => 31.44, 'center_lng' => 34.38]);
    BoqItem::factory()->create(['code' => 'RB-01', 'category' => 'rebuild', 'unit' => 'm2', 'unit_price' => 30000]);
    $walls = BoqItem::factory()->create(['code' => 'MS-01', 'category' => 'masonry', 'unit' => 'm2', 'unit_price' => 2800]);
    $window = BoqItem::factory()->create(['code' => 'DW-03', 'category' => 'openings', 'unit' => 'm2', 'unit_price' => 9000]);
    $partner = Partner::factory()->create(['name' => 'مؤسسة البيت الآمن (وهمية)']);
    $otherPartner = Partner::factory()->create(['name' => 'صندوق الأمل (وهمي)']);

    $admin = userWithRole(Role::Admin);
    $reviewer = userWithRole(Role::Reviewer);
    $engineer = userWithRole(Role::Engineer, ['phone' => '0590000004']);
    $engineerSouth = userWithRole(Role::Engineer);
    $reviewerSouth = userWithRole(Role::Reviewer);
    $partnerUser = userWithRole(Role::Partner, ['partner_id' => $partner->id]);
    $otherPartnerUser = userWithRole(Role::Partner, ['partner_id' => $otherPartner->id]);
    $north->users()->attach([$reviewer->id, $engineer->id]);
    $south->users()->attach([$reviewerSouth->id, $engineerSouth->id]);

    return compact('north', 'south', 'walls', 'window', 'partner', 'otherPartner', 'admin', 'reviewer', 'engineer', 'engineerSouth',
        'reviewerSouth', 'partnerUser', 'otherPartnerUser');
}

function building(Area $area, array $attrs = []): Building
{
    return Building::factory()->create($attrs + ['area_id' => $area->id, 'lat' => 31.5200000, 'lng' => 34.4400000]);
}

/** A valid batch item (partial damage, two BOQ lines) for a unit in $building. */
function assessmentPayload(Building $building, array $over = [], array $unitOver = []): array
{
    static $n = 0;
    $n++;

    return array_replace_recursive([
        'client_uuid' => (string) Str::uuid(),
        'damage_level' => 'partial',
        'habitable' => true,
        'occupied' => true,
        'damage_items' => ['walls' => 'severe', 'roof' => 'minor'],
        'notes' => 'تشقق في الجدار الشمالي',
        'gps' => ['lat' => $building->lat, 'lng' => $building->lng, 'accuracy' => 6],
        'captured_at' => now()->subHour()->toIso8601String(),
        'unit' => [
            'client_uuid' => (string) Str::uuid(),
            'building_id' => $building->id,
            'floor' => 1,
            'unit_number' => (string) $n,
            'area_m2' => 100,
            'rooms' => 4,
            'owner_name' => 'مالك تجريبي '.$n,
            'owner_national_id' => '00'.str_pad((string) (1000 + $n), 7, '0', STR_PAD_LEFT),
            'owner_phone' => '0599000'.str_pad((string) ($n % 1000), 3, '0', STR_PAD_LEFT),
            'household_size' => 6,
            'vulnerabilities' => ['elderly'],
        ],
        'items' => [['code' => 'MS-01', 'quantity' => 10], ['code' => 'DW-03', 'quantity' => 2.5]],
    ], ['unit' => $unitOver], $over);
}

function submitAssessment(User $engineer, Building $building, array $over = [], array $unitOver = []): Assessment
{
    return app(SubmitAssessment::class)->handle(assessmentPayload($building, $over, $unitOver), $engineer)['assessment'];
}
