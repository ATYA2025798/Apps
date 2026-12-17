<?php

namespace Database\Seeders;

use App\Actions\Batches\AdvanceBatch;
use App\Actions\Batches\SaveAllocations;
use App\Actions\Donations\RecordDonation;
use App\Actions\Inventory\RecordInventoryMovement;
use App\Enums\BatchStatus;
use App\Enums\ConflictStatus;
use App\Enums\DonationType;
use App\Models\CookingBatch;
use App\Models\DistributionPoint;
use App\Models\Donor;
use App\Models\Household;
use App\Models\InventoryItem;
use App\Models\MealClaim;
use App\Models\PublicReport;
use App\Models\User;
use App\Support\PortionRules;
use Database\Factories\CookingBatchFactory;
use Database\Support\ArabicNames;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Spec §7: 3 points, 400 households, 14 days of batches, 15 stock items, 10 donors.
 * All people are fictional (random combinations of common names).
 */
class TakiyaDemoSeeder extends Seeder
{
    public function run(): void
    {
        mt_srand(2026);
        fake()->seed(2026);
        $admin = User::query()->where('phone', '0590000001')->firstOrFail();
        $kitchen = User::query()->where('phone', '0590000002')->firstOrFail();
        $d1 = User::query()->where('phone', '0590000003')->firstOrFail();
        $d2 = User::query()->where('phone', '0590000005')->firstOrFail();
        auth()->setUser($kitchen);

        // --- Points
        $points = collect([
            ['نقطة مدرسة الرمال', 'غزة - الرمال', 31.5225, 34.4441],
            ['نقطة مخيم النصيرات', 'النصيرات', 31.4497, 34.3933],
            ['نقطة مواصي خانيونس', 'خانيونس', 31.3700, 34.2800],
        ])->map(fn ($p) => DistributionPoint::query()->create([
            'name' => $p[0], 'area' => $p[1], 'lat' => $p[2], 'lng' => $p[3], 'manager_id' => $kitchen->id, 'is_active' => true,
        ]));
        $points[0]->distributors()->sync([$d1->id, $d2->id]);
        $points[1]->distributors()->sync([$d1->id]);
        $points[2]->distributors()->sync([$d2->id]);

        // --- 400 households (realistic sizes: mostly 4–8 members)
        $sizes = [1, 2, 2, 3, 3, 4, 4, 5, 5, 5, 6, 6, 6, 7, 7, 8, 8, 9, 10, 12];
        $needs = ['مسن يحتاج وجبة لينة', 'طفل رضيع', 'مريض سكري', 'ذوو إعاقة حركية', null, null, null, null, null, null, null, null];
        $households = collect();
        for ($i = 1; $i <= 400; $i++) {
            $households->push(Household::query()->create([
                'card_number' => sprintf('TK%05d', $i),
                'head_name' => ArabicNames::full(mt_rand(1, 10) <= 7 ? 'male' : 'female'),
                'phone' => mt_rand(1, 10) <= 8 ? '059'.str_pad((string) mt_rand(0, 9999999), 7, '0', STR_PAD_LEFT) : null,
                'members_count' => $sizes[array_rand($sizes)],
                'default_point_id' => $points[$i <= 160 ? 0 : ($i <= 290 ? 1 : 2)]->id,
                'status' => $i % 47 === 0 ? 'suspended' : 'active',
                'special_needs' => $needs[array_rand($needs)],
            ]));
        }

        // --- 15 stock items
        $items = collect([
            ['أرز', 'كغ', 900, 150], ['عدس', 'كغ', 260, 60], ['برغل', 'كغ', 180, 40], ['زيت نباتي', 'لتر', 140, 30],
            ['ملح', 'كغ', 40, 5], ['بصل', 'كغ', 220, 50], ['معكرونة', 'كغ', 160, 40], ['فاصولياء بيضاء', 'كغ', 90, 25],
            ['حمص', 'كغ', 70, 20], ['صلصة طماطم', 'علبة', 300, 60], ['دجاج مجمد', 'كغ', 120, 40], ['بهارات مشكلة', 'كغ', 12, 3],
            ['غاز طبخ', 'أسطوانة', 14, 4], ['بازيلاء', 'كغ', 18, 20], ['ملوخية مجففة', 'كغ', 8, 10],
        ])->map(fn ($r) => InventoryItem::query()->create(['name' => $r[0], 'unit' => $r[1], 'alert_threshold' => $r[3]]))
            ->each(function (InventoryItem $item, int $k) {
                $start = [1400, 420, 260, 220, 55, 360, 240, 130, 100, 460, 260, 18, 26, 16, 8][$k];
                app(RecordInventoryMovement::class)->handle([
                    'item_id' => $item->id, 'type' => 'in', 'source' => 'purchase', 'quantity' => $start,
                    'unit_cost_minor' => mt_rand(300, 2500), 'note' => 'رصيد افتتاحي', 'occurred_at' => now()->subDays(16),
                ]);
            });

        // --- 10 donors (+ the demo donor login)
        $donors = collect(range(1, 10))->map(fn ($i) => Donor::query()->create([
            'name' => $i === 1 ? 'مانح تجريبي' : ($i % 3 === 0 ? 'مؤسسة '.ArabicNames::family().' الخيرية' : ArabicNames::person('male')),
            'country' => ['PS', 'JO', 'SA', 'QA', 'TR', 'DE', 'GB', 'KW', 'MY', 'US'][$i - 1],
            'phone' => $i === 1 ? '0590000004' : '+9665'.str_pad((string) (10000000 + $i * 7919), 8, '0', STR_PAD_LEFT),
            'email' => "donor{$i}@takiya.test",
            'user_id' => $i === 1 ? User::query()->where('phone', '0590000004')->value('id') : null,
        ]));

        $rules = PortionRules::current();

        // --- 14 days of batches (oldest closed … today distributing)
        $dishes = CookingBatchFactory::DISHES;
        for ($day = 13; $day >= 0; $day--) {
            $date = now('Asia/Gaza')->subDays($day)->toDateString();
            // Cook roughly what the active households need (±5%); attendance below keeps distributed ≤ cooked.
            $need = (int) $households->filter(fn ($h) => $h->status->value === 'active')->sum(fn ($h) => $rules->portionsFor($h->members_count));
            $cooked = (int) round($need * mt_rand(95, 105) / 100);
            $batch = CookingBatch::query()->create([
                'date' => $date, 'dish' => $dishes[$day % count($dishes)], 'portions_cooked' => $cooked,
                'total_cost_minor' => $cooked * mt_rand(380, 520), 'currency' => 'ILS', 'status' => BatchStatus::Planned,
                'created_by' => $kitchen->id,
            ]);
            app(SaveAllocations::class)->handle($batch, [
                $points[0]->id => intdiv($cooked * 40, 100), $points[1]->id => intdiv($cooked * 33, 100), $points[2]->id => intdiv($cooked * 27, 100),
            ]);
            app(RecordInventoryMovement::class)->handle(['item_id' => $items[0]->id, 'type' => 'out', 'source' => 'batch_usage', 'quantity' => round($cooked * 0.12, 1), 'batch_id' => $batch->id, 'occurred_at' => Carbon::parse($date)->setTime(7, 0)]);
            app(RecordInventoryMovement::class)->handle(['item_id' => $items[3]->id, 'type' => 'out', 'source' => 'batch_usage', 'quantity' => round($cooked * 0.01, 1), 'batch_id' => $batch->id, 'occurred_at' => Carbon::parse($date)->setTime(7, 0)]);
            app(AdvanceBatch::class)->handle($batch, BatchStatus::Cooking);
            app(AdvanceBatch::class)->handle($batch, BatchStatus::Distributing);

            // Claims: 75–92% of active households show up (today: ~half, distribution in progress).
            $rate = $day === 0 ? 0.45 : mt_rand(75, 92) / 100;
            $rows = [];
            foreach ($households as $h) {
                if ($h->status->value !== 'active' || mt_rand(1, 1000) > $rate * 1000) {
                    continue;
                }
                $pointIdx = $points->search(fn ($p) => $p->id === $h->default_point_id);
                $rows[] = [
                    'client_uuid' => (string) Str::uuid(), 'household_id' => $h->id, 'batch_id' => $batch->id,
                    'point_id' => $h->default_point_id, 'distributor_id' => $pointIdx === 2 ? $d2->id : $d1->id,
                    'portions' => $rules->portionsFor($h->members_count),
                    'claimed_at' => Carbon::parse($date, 'Asia/Gaza')->setTime(11, 0)->addMinutes(mt_rand(0, 150))->utc(),
                    'device_id' => 'demo-device-'.($pointIdx + 1), 'synced_at' => now(), 'dedupe_key' => MealClaim::dedupeKey($batch->id, $h->id),
                    'conflict_flag' => false, 'is_late' => false, 'created_at' => now(), 'updated_at' => now(),
                ];
            }
            foreach (array_chunk($rows, 200) as $chunk) {
                DB::table('meal_claims')->insert($chunk);
            }

            // A couple of two-device conflicts for the review page.
            if (in_array($day, [0, 2, 5], true) && $rows) {
                $orig = MealClaim::query()->where('batch_id', $batch->id)->where('point_id', $points[0]->id)->inRandomOrder()->first();
                if ($orig) {
                    MealClaim::query()->create([
                        'client_uuid' => (string) Str::uuid(), 'household_id' => $orig->household_id, 'batch_id' => $batch->id,
                        'point_id' => $orig->point_id, 'distributor_id' => $d2->id, 'portions' => $orig->portions,
                        'claimed_at' => $orig->claimed_at->copy()->addMinutes(37), 'device_id' => 'demo-device-9', 'synced_at' => now(),
                        'conflict_flag' => true, 'conflict_of_id' => $orig->id,
                        'conflict_status' => $day === 5 ? ConflictStatus::Voided : ConflictStatus::Pending,
                        'reviewed_by' => $day === 5 ? $admin->id : null, 'reviewed_at' => $day === 5 ? now() : null,
                        'review_note' => $day === 5 ? 'الجهاز الثاني سجّل بالخطأ بعد انقطاع الشبكة' : null,
                    ]);
                }
            }

            if ($day > 0) {
                app(AdvanceBatch::class)->handle($batch->refresh(), BatchStatus::Closed);
                $batch->forceFill(['closed_at' => Carbon::parse($date, 'Asia/Gaza')->setTime(15, 0)->utc()])->save();
            }
        }

        // --- Donations: cash in three currencies + in-kind into stock
        $record = app(RecordDonation::class);
        $batches = CookingBatch::query()->orderBy('date')->get();
        foreach (range(1, 24) as $i) {
            $donor = $donors[$i % 10];
            $currency = ['USD', 'ILS', 'JOD'][$i % 3];
            $record->handle([
                'donor_id' => $donor->id, 'type' => DonationType::Cash, 'currency' => $currency,
                'amount_minor' => match ($currency) {
                    'JOD' => mt_rand(50, 400) * 1000, default => mt_rand(100, 1500) * 100
                },
                'batch_id' => $i % 2 ? $batches[$i % 14]->id : null,
                'received_at' => now()->subDays(mt_rand(0, 14))->toDateString(),
            ]);
        }
        foreach ([[1, 0, 200], [4, 1, 50], [7, 5, 80], [2, 10, 40]] as [$dIdx, $itemIdx, $qty]) {
            $record->handle([
                'donor_id' => $donors[$dIdx]->id, 'type' => DonationType::InKind, 'item_id' => $items[$itemIdx]->id,
                'quantity' => $qty, 'received_at' => now()->subDays(mt_rand(1, 10))->toDateString(),
            ]);
        }

        // --- Reports: last week (published, general) + personal one for the demo donor
        PublicReport::query()->create([
            'title' => 'تقرير الأسبوع الماضي', 'period_from' => now('Asia/Gaza')->subDays(7)->toDateString(),
            'period_to' => now('Asia/Gaza')->subDay()->toDateString(), 'is_published' => true, 'created_by' => $admin->id,
            'token' => 'demo-week-report-0000000000000001',
        ]);
        PublicReport::query()->create([
            'title' => 'تقرير خاص بالمانح التجريبي', 'period_from' => now('Asia/Gaza')->subDays(13)->toDateString(),
            'period_to' => now('Asia/Gaza')->toDateString(), 'donor_id' => $donors[0]->id, 'is_published' => true, 'created_by' => $admin->id,
        ]);
        auth()->forgetUser();
    }
}
