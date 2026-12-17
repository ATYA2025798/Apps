<?php

use App\Actions\Batches\AdvanceBatch;
use App\Actions\Batches\SaveAllocations;
use App\Enums\BatchStatus;
use App\Enums\Role;
use App\Models\CookingBatch;
use App\Models\DistributionPoint;
use App\Models\Household;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(function () {
        $this->seed(RolesSeeder::class);
        Storage::fake('public');
        Storage::fake('local');
    })
    ->in('Feature', 'Unit');

function userWithRole(Role $role, array $attrs = []): User
{
    return User::factory()->create($attrs)->assignRole($role->value);
}

function admin(): User
{
    return userWithRole(Role::Admin);
}

function kitchen(): User
{
    return userWithRole(Role::KitchenManager);
}

function distributor(?DistributionPoint $point = null): User
{
    $u = userWithRole(Role::Distributor);
    if ($point) {
        $u->points()->attach($point);
    }

    return $u;
}

/** A batch already in "distributing" with portions allocated to the given points. */
function openBatch(array $pointPortions, int $cooked = 500, array $attrs = []): CookingBatch
{
    $batch = CookingBatch::factory()->create(['portions_cooked' => $cooked] + $attrs);
    app(SaveAllocations::class)->handle($batch, $pointPortions);
    app(AdvanceBatch::class)->handle($batch, BatchStatus::Cooking);

    return app(AdvanceBatch::class)->handle($batch, BatchStatus::Distributing);
}

/**
 * Standard field scenario: one point, a distributor assigned to it, an open batch, households.
 *
 * @return array{point: DistributionPoint, distributor: User, batch: CookingBatch, households: Collection<int, Household>}
 */
function field(int $households = 3): array
{
    $point = DistributionPoint::factory()->create();
    $distributor = distributor($point);
    $batch = openBatch([$point->id => 300]);
    $hh = Household::factory()->count($households)->sequence(
        ['members_count' => 2], ['members_count' => 5], ['members_count' => 9],
    )->create(['default_point_id' => $point->id]);

    return ['point' => $point, 'distributor' => $distributor, 'batch' => $batch, 'households' => $hh];
}

function claimPayload(array $f, Household $h, array $over = []): array
{
    return $over + [
        'client_uuid' => (string) Str::uuid(),
        'household_id' => $h->id,
        'batch_id' => $f['batch']->id,
        'point_id' => $f['point']->id,
        'claimed_at' => now()->subMinutes(5)->toIso8601String(),
        'device_id' => 'device-A',
    ];
}
