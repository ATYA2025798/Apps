<?php

use App\Actions\Stock\ReceiveBatch;
use App\Enums\Role;
use App\Models\ActiveIngredient;
use App\Models\Batch;
use App\Models\Medicine;
use App\Models\Pharmacy;
use App\Models\StockMovement;
use App\Models\User;
use App\Support\Clock;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

function pharmacy(array $attrs = []): Pharmacy
{
    return Pharmacy::factory()->create($attrs);
}

function userWithRole(Role $role, ?Pharmacy $pharmacy = null, array $attrs = []): User
{
    return User::factory()->create(['pharmacy_id' => $pharmacy?->id] + $attrs)->assignRole($role->value);
}

function admin(): User
{
    return userWithRole(Role::Admin);
}

function owner(?Pharmacy $p = null): User
{
    return userWithRole(Role::PharmacyOwner, $p ?? pharmacy());
}

function pharmacist(?Pharmacy $p = null): User
{
    return userWithRole(Role::Pharmacist, $p ?? pharmacy());
}

function patient(): User
{
    return userWithRole(Role::Patient);
}

function ingredient(string $name = 'Paracetamol', ?string $ar = 'باراسيتامول'): ActiveIngredient
{
    return ActiveIngredient::query()->firstOrCreate(['name' => $name], ['name_ar' => $ar]);
}

function medicine(array $attrs = []): Medicine
{
    return Medicine::factory()->create($attrs + ['active_ingredient_id' => ingredient()->id]);
}

/** A batch received through the real action (so the movement ledger is consistent). */
function receive(User $staff, Medicine $m, int $qty, string|int $expiry = 365, array $over = []): Batch
{
    $date = is_int($expiry) ? Clock::today()->addDays($expiry)->toDateString() : $expiry;

    return app(ReceiveBatch::class)->handle($staff, $over + [
        'medicine_id' => $m->id, 'batch_no' => 'B'.Str::upper(Str::random(5)), 'expiry_date' => $date,
        'quantity' => $qty, 'purchase_price_minor' => 1000, 'sale_price_minor' => 1500,
    ])['batch'];
}

/** A raw batch row that is already expired (cannot be received through the action). */
function expiredBatch(Pharmacy $p, Medicine $m, int $qty, int $daysAgo = 3): Batch
{
    $b = Batch::factory()->create(['pharmacy_id' => $p->id, 'medicine_id' => $m->id, 'expiry_date' => Clock::today()->subDays($daysAgo)->toDateString(), 'quantity' => $qty]);
    StockMovement::query()->create(['pharmacy_id' => $p->id, 'batch_id' => $b->id, 'type' => 'receive', 'quantity' => $qty]);

    return $b;
}

/** A dispense payload as the app sends it. $items: [[Medicine, qty, ?batch_id], ...] */
function dispensePayload(array $items, array $over = []): array
{
    return $over + [
        'client_uuid' => (string) Str::uuid(),
        'dispensed_at' => now()->subMinutes(2)->toIso8601String(),
        'created_offline' => false,
        'payment_method' => 'cash',
        'items' => array_map(fn ($i) => array_filter([
            'medicine_id' => $i[0]->id, 'quantity' => $i[1], 'batch_id' => $i[2] ?? null,
        ], fn ($v) => $v !== null), $items),
    ];
}

/** Standard scenario: two pharmacies (A visible, B hidden from public search), staff, medicines. */
function network(): array
{
    $a = pharmacy(['name' => 'صيدلية أ', 'district' => 'حي الندى', 'lat' => 31.5210, 'lng' => 34.4450]);
    $b = pharmacy(['name' => 'صيدلية ب', 'district' => 'حي السنابل', 'lat' => 31.5130, 'lng' => 34.4560]);
    $c = pharmacy(['name' => 'صيدلية ج المخفية', 'district' => 'حي الندى', 'lat' => 31.5215, 'lng' => 34.4455, 'public_listing' => false]);
    $para = ingredient();

    return [
        'a' => $a, 'b' => $b, 'hidden' => $c,
        'ownerA' => owner($a), 'pharmA' => pharmacist($a),
        'ownerB' => owner($b), 'pharmB' => pharmacist($b),
        'ownerC' => owner($c),
        'admin' => admin(), 'patient' => patient(),
        'panadolish' => medicine(['name_ar' => 'سيفاليكس', 'name_en' => 'Sifalex', 'active_ingredient_id' => $para->id, 'strength' => '500 mg', 'form' => 'tablet', 'barcode' => '2000000000017']),
        'generic' => medicine(['name_ar' => 'باراتيك', 'name_en' => 'Paratek', 'active_ingredient_id' => $para->id, 'strength' => '500 mg', 'form' => 'tablet', 'barcode' => '2000000000024']),
        'syrup' => medicine(['name_ar' => 'سيفاليكس شراب', 'name_en' => 'Sifalex syrup', 'active_ingredient_id' => $para->id, 'strength' => '500mg', 'form' => 'syrup', 'barcode' => '2000000000031']),
        'other_strength' => medicine(['name_ar' => 'سيفاليكس فورت', 'name_en' => 'Sifalex forte', 'active_ingredient_id' => $para->id, 'strength' => '1 g', 'form' => 'tablet', 'barcode' => '2000000000048']),
        'amox' => medicine(['name_ar' => 'أموكسال', 'name_en' => 'Amoxal', 'active_ingredient_id' => ingredient('Amoxicillin', 'أموكسيسيلين')->id, 'strength' => '500 mg', 'form' => 'capsule', 'barcode' => '2000000000055']),
    ];
}
