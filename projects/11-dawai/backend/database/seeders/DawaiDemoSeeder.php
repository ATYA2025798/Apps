<?php

namespace Database\Seeders;

use App\Actions\Dispense\RecordDispense;
use App\Actions\Exchange\CreateOffer;
use App\Actions\Exchange\TransferFlow;
use App\Actions\Stock\ExpireBatches;
use App\Enums\MovementType;
use App\Enums\OfferReason;
use App\Enums\Role;
use App\Models\AvailabilityAlert;
use App\Models\Batch;
use App\Models\Medicine;
use App\Models\Pharmacy;
use App\Models\User;
use Database\Support\ArabicNames;
use Database\Support\Catalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * 100% fictional demo network (spec §7): 12 pharmacies in invented districts, staff, 40 patients,
 * batches with mixed expiries (some expired, some within 30/90 days), ~3 months of dispenses,
 * 8 exchange offers in every state, availability alerts and search logs for the unmet-demand report.
 *
 * Demo logins (password "password"): admin 0590000001 · owner 0590000002 · pharmacist 0590000003 · patient 0590000004.
 */
class DawaiDemoSeeder extends Seeder
{
    private string $password;

    /** @var array<int, int> medicine_id => base purchase price (agorot) */
    private array $basePrice = [];

    public function run(): void
    {
        mt_srand(11);
        fake()->seed(11);
        $this->password = Hash::make('password');

        $admin = $this->user('مدير الشبكة', '0590000001', Role::Admin);

        // ---------- pharmacies + staff ----------
        $pharmacies = [];
        $districts = array_keys(Catalog::DISTRICTS);
        foreach (Catalog::PHARMACY_NAMES as $i => $name) {
            $district = $districts[$i % count($districts)];
            [$lat, $lng] = Catalog::DISTRICTS[$district];
            $pharmacies[] = Pharmacy::query()->create([
                'name' => 'صيدلية '.$name,
                'address' => 'شارع '.(['الورد', 'الجامعة', 'السوق', 'البحر', 'المدارس', 'الحديقة'][$i % 6]).'، بناية '.($i + 3),
                'district' => $district,
                'lat' => round($lat + (mt_rand(-40, 40) / 10000), 7),
                'lng' => round($lng + (mt_rand(-40, 40) / 10000), 7),
                'phone' => '082'.str_pad((string) (860000 + $i * 137), 6, '0', STR_PAD_LEFT),
                'working_hours' => $i % 4 === 1 ? '24 ساعة' : '08:00–23:00',
                'night_shift' => $i % 4 === 1,
                'public_listing' => $i !== 11,      // the last pharmacy hides itself from public search
                'is_active' => true,
            ]);
        }

        $owners = [];
        $pharmacists = [];
        foreach ($pharmacies as $i => $p) {
            $owners[$p->id] = $this->user('د. '.ArabicNames::person(), $i === 0 ? '0590000002' : sprintf('05911%05d', $i), Role::PharmacyOwner, $p);
            $pharmacists[$p->id] = [$this->user('د. '.ArabicNames::person(), $i === 0 ? '0590000003' : sprintf('05912%05d', $i), Role::Pharmacist, $p)];
            if ($i % 3 === 0) {
                $pharmacists[$p->id][] = $this->user('د. '.ArabicNames::person(), sprintf('05913%05d', $i), Role::Pharmacist, $p);
            }
        }

        $patients = [$this->user('مريض تجريبي', '0590000004', Role::Patient)];
        for ($i = 1; $i < 40; $i++) {
            $patients[] = $this->user(ArabicNames::person(), sprintf('05920%05d', $i), Role::Patient);
        }

        // ---------- stock ----------
        $medicines = Medicine::query()->orderBy('id')->get();
        foreach ($medicines as $m) {
            $this->basePrice[$m->id] = 300 + (($m->id * 7919) % 57) * 100;
        }
        // 20 medicines nobody stocks → real unmet demand + active alerts.
        $unstocked = $medicines->filter(fn ($m) => $m->id % 15 === 0)->pluck('id')->all();
        $stockable = $medicines->reject(fn ($m) => in_array($m->id, $unstocked, true))->values();

        $receivedAt = now()->subDays(100);
        $batchRows = [];
        foreach ($pharmacies as $pi => $p) {
            $pick = $stockable->shuffle(1000 + $pi)->take(110);
            foreach ($pick as $m) {
                $n = mt_rand(1, 100) <= 30 ? 2 : 1;
                for ($k = 0; $k < $n; $k++) {
                    $batchRows[] = $this->newBatch($p, $m, $receivedAt);
                }
            }
        }
        // Demo pharmacy: one medicine with two batches expiring at different dates (FEFO demo) and one low-stock line.
        $fefo = $stockable->first();
        $batchRows[] = $this->newBatch($pharmacies[0], $fefo, $receivedAt, today()->addDays(45)->toDateString(), 30, 'FEFO-A');
        $batchRows[] = $this->newBatch($pharmacies[0], $fefo, $receivedAt, today()->addDays(400)->toDateString(), 60, 'FEFO-B');

        // ---------- three months of dispenses (history; FEFO at each date, never an expired batch) ----------
        $this->history($pharmacies, $pharmacists, $batchRows);

        // Expired stock still on the shelf → the daily job writes it off.
        app(ExpireBatches::class)->handle();

        // Two offline dispenses that synced with problems → stock conflicts to review (demo pharmacy).
        $this->conflicts($pharmacies[0], $pharmacists[$pharmacies[0]->id][0]);

        // ---------- exchange board: 8 offers in every state ----------
        $this->exchange($pharmacies, $owners);

        // ---------- patients: alerts + search logs ----------
        $this->patientActivity($patients, $pharmacies, $medicines, $unstocked);

        $this->command?->info('Dawai demo: '.count($pharmacies).' pharmacies, '.$medicines->count().' medicines, '
            .Batch::query()->count().' batches, '.DB::table('dispenses')->count().' dispenses. Admin: '.$admin->phone);
    }

    private function user(string $name, string $phone, Role $role, ?Pharmacy $pharmacy = null): User
    {
        $u = User::query()->create(['name' => $name, 'phone' => $phone, 'password' => $this->password, 'locale' => 'ar',
            'is_active' => true, 'pharmacy_id' => $pharmacy?->id]);
        $u->assignRole($role->value);

        return $u;
    }

    /** @return array<string, mixed> in-memory batch (persisted, with its receive movement) */
    private function newBatch(Pharmacy $p, Medicine $m, $receivedAt, ?string $expiry = null, ?int $qty = null, ?string $no = null): array
    {
        if ($expiry === null) {
            $r = mt_rand(1, 100);
            $expiry = match (true) {
                $r <= 4 => today()->subDays(mt_rand(1, 60)),
                $r <= 9 => today()->addDays(mt_rand(0, 30)),
                $r <= 18 => today()->addDays(mt_rand(31, 90)),
                default => today()->addDays(mt_rand(120, 900)),
            };
            $expiry = $expiry->toDateString();
        }
        $qty ??= $m->is_chronic ? mt_rand(40, 140) : mt_rand(12, 90);
        $cost = $this->basePrice[$m->id];
        $sale = (int) (round($cost * (1.25 + mt_rand(0, 15) / 100) / 50) * 50);
        $batch = Batch::query()->create([
            'pharmacy_id' => $p->id, 'medicine_id' => $m->id,
            'batch_no' => $no ?? strtoupper(Str::random(2)).mt_rand(1000, 9999),
            'expiry_date' => $expiry, 'quantity' => $qty, 'reserved_qty' => 0,
            'purchase_price_minor' => $cost, 'sale_price_minor' => $sale,
            'supplier' => ['مستودع الأمل للأدوية', 'شركة الشفاء للتوزيع', 'مستودع النور الطبي'][$m->id % 3],
        ]);
        DB::table('stock_movements')->insert(['pharmacy_id' => $p->id, 'batch_id' => $batch->id, 'type' => MovementType::Receive->value,
            'quantity' => $qty, 'reason' => $batch->supplier, 'user_id' => null, 'created_at' => $receivedAt, 'updated_at' => $receivedAt]);

        return ['id' => $batch->id, 'pharmacy_id' => $p->id, 'medicine_id' => $m->id, 'expiry' => $expiry, 'left' => $qty, 'sale' => $sale];
    }

    /** @param list<Pharmacy> $pharmacies @param array<int, list<User>> $pharmacists @param list<array<string,mixed>> $batches */
    private function history(array $pharmacies, array $pharmacists, array &$batches): void
    {
        $byPharmacy = [];
        foreach ($batches as $idx => $b) {
            $byPharmacy[$b['pharmacy_id']][$b['medicine_id']][] = $idx;
        }
        $seq = [];
        DB::transaction(function () use ($pharmacies, $pharmacists, &$batches, $byPharmacy, &$seq) {
            for ($d = 90; $d >= 1; $d--) {
                $day = today()->subDays($d);
                foreach ($pharmacies as $p) {
                    $meds = array_keys($byPharmacy[$p->id]);
                    $count = mt_rand(2, 6);
                    for ($k = 0; $k < $count; $k++) {
                        $at = $day->copy()->setTime(mt_rand(8, 22), mt_rand(0, 59))->subHours(2); // Gaza → UTC
                        $lines = [];
                        foreach ((array) array_rand(array_flip($meds), mt_rand(1, 3)) as $mid) {
                            $want = mt_rand(1, 3);
                            $idxs = $byPharmacy[$p->id][$mid];
                            usort($idxs, fn ($a, $b) => strcmp($batches[$a]['expiry'], $batches[$b]['expiry']));
                            foreach ($idxs as $ix) {
                                if ($want === 0) {
                                    break;
                                }
                                if ($batches[$ix]['expiry'] < $day->toDateString() || $batches[$ix]['left'] <= 0) {
                                    continue;
                                }
                                $take = min($want, $batches[$ix]['left']);
                                $batches[$ix]['left'] -= $take;
                                $want -= $take;
                                $lines[] = [$mid, $ix, $take];
                            }
                        }
                        if ($lines === []) {
                            continue;
                        }
                        $seq[$p->id] = ($seq[$p->id] ?? 0) + 1;
                        $ph = $pharmacists[$p->id][array_rand($pharmacists[$p->id])];
                        $total = 0;
                        foreach ($lines as [, $ix, $q]) {
                            $total += $batches[$ix]['sale'] * $q;
                        }
                        $did = DB::table('dispenses')->insertGetId([
                            'pharmacy_id' => $p->id, 'pharmacist_id' => $ph->id, 'number' => sprintf('D%d-%06d', $p->id, $seq[$p->id]),
                            'total_minor' => $total, 'currency' => 'ILS', 'payment_method' => mt_rand(1, 10) <= 8 ? 'cash' : 'app',
                            'with_prescription' => mt_rand(1, 10) <= 3, 'client_uuid' => (string) Str::uuid(),
                            'created_offline' => mt_rand(1, 10) <= 2, 'has_conflict' => false,
                            'dispensed_at' => $at, 'created_at' => $at, 'updated_at' => $at,
                        ]);
                        foreach ($lines as [$mid, $ix, $q]) {
                            DB::table('dispense_items')->insert(['dispense_id' => $did, 'medicine_id' => $mid, 'batch_id' => $batches[$ix]['id'],
                                'quantity' => $q, 'unit_price_minor' => $batches[$ix]['sale'], 'line_total_minor' => $batches[$ix]['sale'] * $q,
                                'created_at' => $at, 'updated_at' => $at]);
                            DB::table('stock_movements')->insert(['pharmacy_id' => $p->id, 'batch_id' => $batches[$ix]['id'],
                                'type' => MovementType::Dispense->value, 'quantity' => -$q, 'user_id' => $ph->id,
                                'source_type' => 'App\\Models\\Dispense', 'source_id' => $did, 'created_at' => $at, 'updated_at' => $at]);
                        }
                    }
                }
            }
            foreach ($batches as $b) {
                DB::table('batches')->where('id', $b['id'])->update(['quantity' => $b['left']]);
            }
        });
    }

    private function conflicts(Pharmacy $p, User $pharmacist): void
    {
        $record = app(RecordDispense::class);
        $low = Batch::query()->where('pharmacy_id', $p->id)->fefo()->where('quantity', '<=', 40)->first();
        if ($low) {
            $record->handle($pharmacist, ['client_uuid' => (string) Str::uuid(), 'dispensed_at' => now()->subHours(5)->toIso8601String(),
                'created_offline' => true, 'items' => [['medicine_id' => $low->medicine_id,
                    'quantity' => Batch::query()->where('pharmacy_id', $p->id)->where('medicine_id', $low->medicine_id)->fefo()->get()->sum(fn ($b) => $b->available()) + 3]]]);
        }
        $expired = Batch::query()->where('pharmacy_id', $p->id)->whereDate('expiry_date', '<', today())->first();
        if ($expired) {
            $record->handle($pharmacist, ['client_uuid' => (string) Str::uuid(), 'dispensed_at' => now()->subHours(3)->toIso8601String(),
                'created_offline' => true, 'items' => [['medicine_id' => $expired->medicine_id, 'batch_id' => $expired->id, 'quantity' => 1]]]);
        }
    }

    /** @param list<Pharmacy> $pharmacies @param array<int, User> $owners */
    private function exchange(array $pharmacies, array $owners): void
    {
        $create = app(CreateOffer::class);
        $flow = app(TransferFlow::class);
        $offers = [];
        // sellers: pharmacies 1..8 (index 0 = demo pharmacy), batches 35–160 days from expiry with enough stock
        foreach (array_slice($pharmacies, 0, 8) as $i => $p) {
            $batch = Batch::query()->where('pharmacy_id', $p->id)->where('quantity', '>=', 12)
                ->whereDate('expiry_date', '>=', today()->addDays(35))->orderBy('expiry_date')->skip($i)->first();
            if (! $batch) {
                continue;
            }
            $near = $batch->expiry_date->lte(today()->addDays(120));
            $offers[] = $create->handle($owners[$p->id], [
                'batch_id' => $batch->id, 'quantity' => min(10, $batch->quantity - 2),
                'price_minor' => (int) (round($batch->purchase_price_minor * 0.8 / 50) * 50),
                'reason' => ($near ? OfferReason::NearExpiry : OfferReason::Surplus)->value,
            ]);
        }
        $buyer = fn (int $k) => $owners[$pharmacies[$k]->id];
        // offer 0 (demo pharmacy sells): a pending request from pharmacy 3 → the demo owner can accept it.
        if (isset($offers[0])) {
            $flow->request($buyer(3), $offers[0], 4, 'نحتاجها لمرضى مزمنين');
        }
        // offer 1: fully reserved (accepted request for everything).
        if (isset($offers[1])) {
            $t = $flow->request($buyer(0), $offers[1], $offers[1]->quantity);
            $flow->accept($owners[$offers[1]->pharmacy_id], $t);
        }
        // offer 2: full cycle → closed, stock moved with the same batch number and expiry.
        if (isset($offers[2])) {
            $t = $flow->request($buyer(5), $offers[2], $offers[2]->quantity);
            $flow->accept($owners[$offers[2]->pharmacy_id], $t);
            $flow->ship($owners[$offers[2]->pharmacy_id], $t);
            $flow->receive($buyer(5), $t);
        }
        // offer 3: shipped, waiting for the demo pharmacy to receive.
        if (isset($offers[3])) {
            $t = $flow->request($buyer(0), $offers[3], 3);
            $flow->accept($owners[$offers[3]->pharmacy_id], $t);
            $flow->ship($owners[$offers[3]->pharmacy_id], $t);
        }
        // offer 4: one rejected request.
        if (isset($offers[4])) {
            $flow->reject($owners[$offers[4]->pharmacy_id], $flow->request($buyer(9), $offers[4], 2), 'الكمية محجوزة لمرضانا');
        }
    }

    /** @param list<User> $patients @param list<Pharmacy> $pharmacies @param list<int> $unstocked */
    private function patientActivity(array $patients, array $pharmacies, $medicines, array $unstocked): void
    {
        $districts = array_keys(Catalog::DISTRICTS);
        $chronicStocked = $medicines->where('is_chronic', true)->reject(fn ($m) => in_array($m->id, $unstocked, true))->values();
        foreach ($patients as $i => $patient) {
            if ($i % 3 === 2) {
                continue;
            }
            $med = $medicines->firstWhere('id', $unstocked[$i % count($unstocked)]);
            $byIngredient = $i % 4 === 1;
            $area = $i % 2 === 0 ? ['district' => $districts[$i % count($districts)]]
                : ['lat' => Catalog::DISTRICTS[$districts[$i % 6]][0], 'lng' => Catalog::DISTRICTS[$districts[$i % 6]][1], 'radius_km' => 5];
            AvailabilityAlert::query()->create(['user_id' => $patient->id,
                'medicine_id' => $byIngredient ? null : $med->id,
                'active_ingredient_id' => $byIngredient ? $med->active_ingredient_id : null] + $area
                + ($i % 5 === 0 ? ['notified_at' => now()->subDays(mt_rand(2, 20)), 'notified_pharmacy_id' => $pharmacies[$i % 11]->id] : []));
        }

        $rows = [];
        for ($k = 0; $k < 1500; $k++) {
            $miss = mt_rand(1, 100) <= 25;
            $m = $miss ? $medicines->firstWhere('id', $unstocked[array_rand($unstocked)]) : $chronicStocked->random();
            $at = now()->subMinutes(mt_rand(10, 60 * 24 * 30));
            $rows[] = ['medicine_id' => $m->id, 'query' => null, 'district' => $districts[array_rand($districts)], 'found' => ! $miss, 'created_at' => $at];
        }
        foreach (['إنسولين سريع المفعول', 'سالبيوتامول للأطفال', 'بخاخ ربو للأطفال', 'حليب أطفال علاجي'] as $q) {
            for ($k = 0; $k < mt_rand(5, 25); $k++) {
                $rows[] = ['medicine_id' => null, 'query' => $q, 'district' => $districts[array_rand($districts)], 'found' => false, 'created_at' => now()->subMinutes(mt_rand(10, 60 * 24 * 30))];
            }
        }
        foreach (array_chunk($rows, 300) as $chunk) {
            DB::table('search_logs')->insert($chunk);
        }
    }
}
