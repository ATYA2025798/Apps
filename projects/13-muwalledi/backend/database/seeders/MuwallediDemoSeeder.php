<?php

namespace Database\Seeders;

use App\Actions\Billing\IssuePeriod;
use App\Actions\Collection\CloseSession;
use App\Actions\Ledger\RecordPayment;
use App\Actions\Readings\RecordReading;
use App\Actions\Service\CompleteServiceOrder;
use App\Actions\Service\CreateServiceOrder;
use App\Actions\Service\SuggestDisconnections;
use App\Enums\AnnouncementType;
use App\Enums\BillingType;
use App\Enums\ExpenseCategory;
use App\Enums\PaymentMethod;
use App\Enums\PeriodStatus;
use App\Enums\PeriodType;
use App\Enums\ReadingSource;
use App\Enums\Role;
use App\Enums\ServiceOrderType;
use App\Enums\SourceType;
use App\Enums\SubscriberCategory;
use App\Enums\SubscriberStatus;
use App\Models\Announcement;
use App\Models\BillingPeriod;
use App\Models\Expense;
use App\Models\FuelLog;
use App\Models\Line;
use App\Models\Meter;
use App\Models\MeterReading;
use App\Models\Payment;
use App\Models\PowerSource;
use App\Models\Schedule;
use App\Models\Subscriber;
use App\Models\Tariff;
use App\Models\User;
use App\Support\LocalTime;
use Carbon\CarbonImmutable;
use Database\Support\ArabicNames;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Spec §7 demo data (100% fictional): 2 sources (diesel + solar), 6 lines, 3 collectors, 400 subscribers across the three
 * billing types, 12 weekly periods of readings / bills / payments (with anomalies and accumulated debts), fuel and expenses,
 * 5 disconnect orders, 2 announcements. Volumes scale with config('muwalledi.seed_scale').
 * Everything goes through the real Actions, so the data obeys the business rules.
 */
class MuwallediDemoSeeder extends Seeder
{
    private const WEEKS = 12;

    public function run(): void
    {
        config(['services.fcm.credentials' => null]); // three months of demo bills and payments ring nobody
        mt_srand(13);
        $scale = (float) config('muwalledi.seed_scale', 1.0);
        $subscriberCount = max(12, (int) round(400 * $scale));
        $weeks = $scale >= 0.5 ? self::WEEKS : 4;

        $admin = User::query()->where('phone', '0590000001')->firstOrFail();
        $collectors = User::role(Role::Collector->value)->orderBy('phone')->get()->values();
        $tz = LocalTime::tz();

        // Weeks run Saturday → Friday (Gaza). The last full week ended last Friday.
        $today = LocalTime::today();
        $lastFriday = $today->dayOfWeek === CarbonImmutable::FRIDAY ? $today->subWeek() : $today->previous(CarbonImmutable::FRIDAY);
        $firstSaturday = $lastFriday->subDays(7 * $weeks - 1);

        // ── Sources, lines, schedules ─────────────────────────────────────────────
        $diesel = PowerSource::query()->create(['name' => 'مولّد الشارع العام (تجريبي)', 'type' => SourceType::Diesel, 'capacity_kva' => 250, 'location' => 'غزة - الرمال']);
        $solar = PowerSource::query()->create(['name' => 'منظومة سطح المدرسة الشمسية (تجريبي)', 'type' => SourceType::Solar, 'capacity_kva' => 80, 'location' => 'غزة - الرمال']);
        Schedule::query()->create(['power_source_id' => $diesel->id, 'days' => [0, 1, 2, 3, 4, 5, 6], 'starts_at' => '16:00', 'ends_at' => '23:59']);
        Schedule::query()->create(['power_source_id' => $solar->id, 'days' => [0, 1, 2, 3, 4, 5, 6], 'starts_at' => '08:00', 'ends_at' => '16:00']);

        $lineDefs = [
            ['خط الشارع العام', $diesel, 0], ['خط السوق', $diesel, 0], ['لوحة العمارات', $diesel, 1],
            ['خط المسجد', $diesel, 1], ['لوحة الخيام الشمسية', $solar, 2], ['خط المدرسة', $solar, 2],
        ];
        $lines = collect($lineDefs)->map(fn ($d, $i) => Line::query()->create([
            'name' => $d[0].' (تجريبي)', 'power_source_id' => $d[1]->id, 'area' => ArabicNames::region(),
            'collector_id' => $collectors[$d[2]]->id ?? null, 'route_order' => $i + 1,
        ]));

        // ── Tariffs (the second metered commercial tariff is above the official cap on purpose) ───────────
        $mid = $firstSaturday->addWeeks(intdiv($weeks, 2));
        $tariffs = [
            ['metered', 'residential', null, 2500, $firstSaturday->subWeek()], ['metered', 'residential', null, 2800, $mid],
            ['metered', 'commercial', null, 2900, $firstSaturday->subWeek()], ['metered', 'commercial', null, 3100, $mid],
            ['metered', 'tent_point', null, 2000, $firstSaturday->subWeek()],
            ['ampere', 'residential', 'weekly', 1500, $firstSaturday->subWeek()], ['ampere', 'commercial', 'weekly', 2000, $firstSaturday->subWeek()],
            ['ampere', 'tent_point', 'weekly', 1000, $firstSaturday->subWeek()],
            ['ampere', 'residential', 'monthly', 6000, $firstSaturday->subWeek()], ['ampere', 'commercial', 'monthly', 8000, $firstSaturday->subWeek()],
            ['ampere', 'tent_point', 'monthly', 4000, $firstSaturday->subWeek()],
            ['flat', 'residential', 'weekly', 3000, $firstSaturday->subWeek()], ['flat', 'commercial', 'weekly', 5000, $firstSaturday->subWeek()],
            ['flat', 'tent_point', 'weekly', 1500, $firstSaturday->subWeek()],
            ['flat', 'residential', 'monthly', 12000, $firstSaturday->subWeek()], ['flat', 'commercial', 'monthly', 20000, $firstSaturday->subWeek()],
            ['flat', 'tent_point', 'monthly', 6000, $firstSaturday->subWeek()],
        ];
        foreach ($tariffs as [$type, $cat, $period, $price, $from]) {
            Tariff::query()->create(['billing_type' => $type, 'category' => $cat, 'period_type' => $period, 'price_minor' => $price,
                'currency' => 'ILS', 'effective_from' => $from->toDateString()]);
        }

        // ── Subscribers ───────────────────────────────────────────────────────────
        $profiles = [];
        $order = array_fill_keys($lines->pluck('id')->all(), 0);
        for ($i = 1; $i <= $subscriberCount; $i++) {
            $line = $lines[($i - 1) % $lines->count()];
            $isSolar = (int) $line->power_source_id === $solar->id;
            $category = $isSolar && mt_rand(1, 100) <= 45 ? SubscriberCategory::TentPoint
                : (mt_rand(1, 100) <= 17 ? SubscriberCategory::Commercial : SubscriberCategory::Residential);
            $r = mt_rand(1, 100);
            $billing = $r <= 60 ? BillingType::Metered : ($r <= 85 ? BillingType::Ampere : BillingType::Flat);
            $gender = mt_rand(0, 1) ? 'male' : 'female';
            $s = Subscriber::query()->create([
                'account_no' => sprintf('S%04d', $i),
                'name' => ArabicNames::first($gender).' '.ArabicNames::family(),
                'phone' => '059'.str_pad((string) mt_rand(1000000, 9999999), 7, '0'),
                'address' => ArabicNames::region().' — '.['بجانب البقالة', 'مقابل المسجد', 'الطابق الثاني', 'خيمة رقم '.mt_rand(1, 90), 'عمارة '.mt_rand(1, 30)][mt_rand(0, 4)],
                'lat' => 31.52 + mt_rand(0, 900) / 100000, 'lng' => 34.44 + mt_rand(0, 900) / 100000,
                'line_id' => $line->id,
                'category' => $category,
                'billing_type' => $billing,
                'contracted_amperes' => $billing === BillingType::Ampere ? [2, 3, 5, 5, 10][mt_rand(0, 4)] : null,
                'status' => SubscriberStatus::Active,
                'route_order' => ++$order[$line->id],
            ]);
            if ($billing === BillingType::Metered) {
                Meter::query()->create(['subscriber_id' => $s->id, 'serial' => sprintf('MTR-%05d', $i), 'start_reading' => mt_rand(500, 20000),
                    'digits' => 6, 'installed_at' => $firstSaturday->subMonths(3)->toDateString()]);
            }
            $p = mt_rand(1, 100);
            $profiles[$s->id] = [
                'weekly_kwh' => match ($category) {
                    SubscriberCategory::Commercial => mt_rand(40, 90), SubscriberCategory::TentPoint => mt_rand(4, 12), default => mt_rand(12, 35)
                },
                'payer' => $p <= 68 ? 'good' : ($p <= 90 ? 'partial' : 'debtor'),
            ];
        }
        // The demo subscriber login owns the first metered account.
        $demoSub = Subscriber::query()->where('billing_type', BillingType::Metered->value)->orderBy('id')->first();
        $demoSub?->update(['user_id' => User::query()->where('phone', '0590000010')->value('id'), 'name' => 'مشترك تجريبي']);

        $photo = $this->placeholderPhoto();
        $readings = app(RecordReading::class);
        $issue = app(IssuePeriod::class);
        $pay = app(RecordPayment::class);
        $accountant = User::query()->where('phone', '0590000002')->first() ?? $admin;
        $subscribers = Subscriber::query()->with(['line', 'activeMeter'])->get();

        // ── Weekly cycles ─────────────────────────────────────────────────────────
        for ($w = 0; $w < $weeks; $w++) {
            $start = $firstSaturday->addWeeks($w);
            $end = $start->addDays(6);
            $period = BillingPeriod::query()->create(['starts_on' => $start->toDateString(), 'ends_on' => $end->toDateString(),
                'type' => PeriodType::Weekly, 'status' => PeriodStatus::Open]);

            foreach ($subscribers as $s) {
                if ($s->billing_type !== BillingType::Metered || mt_rand(1, 100) <= 4) {
                    continue; // ~4% missed readings each week
                }
                $kwh = $profiles[$s->id]['weekly_kwh'] + mt_rand(-3, 3);
                $roll = mt_rand(1, 1000);
                if ($w > 2 && $roll <= 12) {
                    $kwh *= 5; // spike → anomaly_high
                } elseif ($w > 2 && $roll <= 20) {
                    $kwh = 0; // → anomaly_zero
                }
                $at = CarbonImmutable::parse($end->toDateString().' '.sprintf('%02d:%02d', mt_rand(9, 17), mt_rand(0, 59)), $tz)->utc();
                $collector = $collectors->firstWhere('id', $s->line->collector_id) ?? $admin;
                $value = $s->activeMeter->lastValue() + max(0, $kwh);
                $reading = $readings->handle($s, $value, $at, $collector, ReadingSource::App, fake()->uuid(),
                    $s->lat, $s->lng);
                MeterReading::query()->whereKey($reading->id)->update(['photo_path' => $photo]);
                $s->activeMeter->unsetRelation('readings');
            }

            $issue->handle($period, $accountant);

            // Payments in the days after the period (never in the future).
            foreach ($subscribers as $s) {
                $bill = $s->bills()->where('billing_period_id', $period->id)->first();
                if (! $bill) {
                    continue;
                }
                $payer = $profiles[$s->id]['payer'];
                $amount = match ($payer) {
                    'good' => mt_rand(1, 100) <= 92 ? $bill->amount_minor : 0,
                    'partial' => (int) round($bill->amount_minor * mt_rand(40, 80) / 100),
                    default => mt_rand(1, 100) <= 20 ? (int) round($bill->amount_minor * 0.5) : 0,
                };
                $paidAt = CarbonImmutable::parse($end->addDays(mt_rand(1, 5))->toDateString().' '.sprintf('%02d:%02d', mt_rand(9, 19), mt_rand(0, 59)), $tz)->utc();
                if ($amount <= 0 || $paidAt->isAfter(now())) {
                    continue;
                }
                $collector = $collectors->firstWhere('id', $s->line->collector_id);
                $method = mt_rand(1, 100) <= 82 ? PaymentMethod::Cash : (mt_rand(0, 1) ? PaymentMethod::Transfer : PaymentMethod::Wallet);
                $pay->handle($s, $amount, $method, $collector ?? $accountant, null, $paidAt, fake()->uuid(),
                    $method === PaymentMethod::Cash ? null : 'TRX'.mt_rand(100000, 999999));
            }

            if ($w < $weeks - 1) {
                $period->update(['status' => PeriodStatus::Closed, 'closed_at' => $end->addDays(3)]);
            }

            // Fuel (diesel) and running expenses.
            $liters = mt_rand(650, 900);
            FuelLog::query()->create(['power_source_id' => $diesel->id, 'liters' => $liters, 'price_per_liter_minor' => mt_rand(2200, 2800),
                'logged_on' => $start->addDays(1)->toDateString(), 'run_hours' => mt_rand(50, 56), 'kwh_produced' => (int) round($liters * 2.9),
                'notes' => 'تعبئة أسبوعية (تجريبي)', 'created_by' => $accountant->id]);
            Expense::query()->create(['power_source_id' => $diesel->id, 'category' => ExpenseCategory::Oil, 'amount_minor' => mt_rand(40000, 70000),
                'spent_on' => $start->addDays(2)->toDateString(), 'description' => 'زيت محرك (تجريبي)', 'created_by' => $accountant->id]);
            Expense::query()->create(['power_source_id' => null, 'category' => ExpenseCategory::Salary, 'amount_minor' => 210000,
                'spent_on' => $end->toDateString(), 'description' => 'أجور المحصّلين والفني (تجريبي)', 'created_by' => $accountant->id]);
            if ($w % 3 === 1) {
                Expense::query()->create(['power_source_id' => $diesel->id, 'category' => ExpenseCategory::Parts, 'amount_minor' => mt_rand(80000, 250000),
                    'spent_on' => $start->addDays(4)->toDateString(), 'description' => 'فلاتر وقطع غيار (تجريبي)', 'created_by' => $accountant->id]);
            }
            if ($w % 4 === 2) {
                Expense::query()->create(['power_source_id' => $solar->id, 'category' => ExpenseCategory::Maintenance, 'amount_minor' => mt_rand(30000, 90000),
                    'spent_on' => $start->addDays(3)->toDateString(), 'description' => 'تنظيف ألواح وفحص بطاريات (تجريبي)', 'created_by' => $accountant->id]);
            }
        }

        // The current (open) week.
        BillingPeriod::query()->create(['starts_on' => $lastFriday->addDay()->toDateString(), 'ends_on' => $lastFriday->addDays(7)->toDateString(),
            'type' => PeriodType::Weekly, 'status' => PeriodStatus::Open]);

        // ── Daily settlements for the last 10 days (one with a shortage) ─────────
        $close = app(CloseSession::class);
        foreach ($collectors as $ci => $collector) {
            for ($d = 10; $d >= 1; $d--) {
                $day = $today->subDays($d)->toDateString();
                $totals = $close->cashTotals($collector, $day);
                if ($totals['count'] === 0) {
                    continue;
                }
                $short = ($ci === 1 && $d === 3) ? 2000 : 0;
                $session = $close->handle($collector, $day, max(0, $totals['sum'] - $short));
                if ($d > 2) {
                    $close->confirm($session, $accountant);
                }
            }
        }

        // ── 5 disconnect orders from the suggestion rule (2 done, 1 reconnected after payment) ───────────
        $suggest = app(SuggestDisconnections::class);
        $create = app(CreateServiceOrder::class);
        $complete = app(CompleteServiceOrder::class);
        $top = $suggest->query()->orderByDesc('balance_minor')->limit(5)->get();
        foreach ($top as $i => $s) {
            $order = $create->handle($s, ServiceOrderType::Disconnect, $admin, $suggest->reason($s));
            if ($i < 2) {
                $complete->handle($order, $s->line->collector ?? $admin, now()->subDays(2));
            }
        }
        if ($reconnect = $top->first()) {
            $reconnect->refresh();
            $collector = $reconnect->line->collector ?? $accountant;
            $pay->handle($reconnect, $reconnect->balance(), PaymentMethod::Cash, $collector, null, now()->subDay(), fake()->uuid());
            $order = $create->handle($reconnect, ServiceOrderType::Reconnect, $admin, 'سدّد كامل الرصيد');
            $complete->handle($order, $collector, now()->subHours(20));
        }

        // ── Announcements ─────────────────────────────────────────────────────────
        $a = Announcement::query()->create(['title' => 'صيانة دورية للمولّد', 'body' => 'سيتوقف مولّد الشارع العام يوم السبت من 16:00 حتى 19:00 لتغيير الزيت والفلاتر.',
            'type' => AnnouncementType::PlannedOutage, 'starts_at' => $today->next(CarbonImmutable::SATURDAY)->setTime(16, 0)->utc(),
            'ends_at' => $today->next(CarbonImmutable::SATURDAY)->setTime(19, 0)->utc(), 'created_by' => $admin->id]);
        $a->lines()->sync($lines->where('power_source_id', $diesel->id)->pluck('id'));
        Announcement::query()->create(['title' => 'تعرفة جديدة', 'body' => 'بسبب ارتفاع أسعار الوقود والزيت تم تعديل سعر الكيلوواط ابتداءً من '.$mid->format('Y-m-d').'.',
            'type' => AnnouncementType::Info, 'starts_at' => now()->subDays(2), 'ends_at' => now()->addDays(10), 'created_by' => $admin->id]);
    }

    /** A generated meter-display picture (no real photo) shared by demo readings. */
    private function placeholderPhoto(): string
    {
        $path = 'meter-photos/demo/meter-sample.png';
        if (! Storage::disk('public')->exists($path) && function_exists('imagecreatetruecolor')) {
            $img = imagecreatetruecolor(480, 320);
            imagefill($img, 0, 0, imagecolorallocate($img, 30, 58, 138));
            imagefilledrectangle($img, 60, 110, 420, 210, imagecolorallocate($img, 11, 18, 32));
            imagestring($img, 5, 150, 150, '0 1 2 3 4 5  kWh', imagecolorallocate($img, 250, 204, 21));
            imagestring($img, 3, 150, 260, 'DEMO METER', imagecolorallocate($img, 239, 246, 255));
            ob_start();
            imagepng($img);
            Storage::disk('public')->put($path, (string) ob_get_clean());
        }

        return $path;
    }
}
