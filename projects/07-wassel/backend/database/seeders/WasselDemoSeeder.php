<?php

namespace Database\Seeders;

use App\Actions\Settlements\CreateMerchantSettlement;
use App\Actions\Settlements\DriverCustody;
use App\Enums\DriverSettlementStatus;
use App\Enums\DriverStatus;
use App\Enums\FailureReason;
use App\Enums\FeePayer;
use App\Enums\MerchantSettlementStatus;
use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Enums\VehicleType;
use App\Models\Address;
use App\Models\Customer;
use App\Models\Driver;
use App\Models\DriverSettlement;
use App\Models\Merchant;
use App\Models\MerchantSettlement;
use App\Models\Order;
use App\Models\User;
use App\Models\Zone;
use App\Support\Clock;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Database\Support\ArabicNames;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Spec §7: 8 merchants, 12 drivers, 10 zones, 1500 orders over 30 days, closed and open settlements.
 * Everything is fictional (names combined at random, phones in a demo range). Deterministic (mt_srand).
 */
class WasselDemoSeeder extends Seeder
{
    /** Neighbourhood names (places, not people) with approximate centres and fees in agorot. */
    private const ZONES = [
        ['الرمال', 31.5225, 34.4440, 1000], ['تل الهوى', 31.5040, 34.4480, 1000], ['الشيخ رضوان', 31.5310, 34.4630, 1000],
        ['النصر', 31.5330, 34.4520, 1000], ['الشجاعية', 31.5120, 34.4800, 1200], ['الزيتون', 31.4960, 34.4660, 1200],
        ['الدرج', 31.5180, 34.4680, 1000], ['التفاح', 31.5250, 34.4740, 1200], ['الصبرة', 31.5020, 34.4590, 1000],
        ['الشاطئ', 31.5300, 34.4430, 1500],
    ];

    private const MERCHANTS = [
        ['مطعم السنبلة', 'merchant'], ['حلويات الياسمين', 'customer'], ['صيدلية الأمل', 'customer'], ['بقالة البركة', 'customer'],
        ['مكتبة القلم', 'merchant'], ['متجر أزياء ليلك', 'customer'], ['إلكترونيات النجمة', 'merchant'], ['مخبز الفجر', 'customer'],
    ];

    private const LANDMARKS = ['قرب مسجد', 'خلف مدرسة', 'مقابل صيدلية', 'بجانب مخبز', 'قرب دوار', 'شارع', 'عمارة', 'قرب سوبرماركت'];

    private const PLACES = ['النور', 'الهدى', 'الصفا', 'الرحمة', 'الأقصى', 'السلام', 'الوحدة', 'الجلاء', 'عمر المختار', 'الشهداء', 'الكرامة', 'الزهراء'];

    public function run(): void
    {
        mt_srand(707);
        activity()->disableLogging();
        $pw = Hash::make(DemoUsersSeeder::PASSWORD);
        $now = CarbonImmutable::now();
        $today = CarbonImmutable::parse(Clock::today(), Clock::TZ);

        // ---- zones, merchants ----
        $zones = collect(self::ZONES)->map(fn ($z) => Zone::query()->create([
            'name' => $z[0], 'center_lat' => $z[1], 'center_lng' => $z[2], 'delivery_fee' => $z[3],
            'polygon' => $this->square($z[1], $z[2]),
        ]));
        $merchants = collect(self::MERCHANTS)->values()->map(function ($m, $i) use ($zones) {
            return Merchant::query()->create([
                'name' => $m[0], 'phone' => '0599'.str_pad((string) (100001 + $i), 6, '0', STR_PAD_LEFT),
                'pickup_address' => 'شارع '.self::PLACES[$i].'، '.$zones[$i % 10]->name,
                'zone_id' => $zones[$i % 10]->id,
                'fee_override' => $i === 6 ? 800 : null,   // one merchant with an agreed flat fee
                'default_fee_payer' => FeePayer::from($m[1]),
            ]);
        });

        // ---- demo logins ----
        foreach (DemoUsersSeeder::USERS as [$phone, $name, $email, $role]) {
            $u = User::query()->create(['name' => $name, 'phone' => $phone, 'email' => $email, 'password' => $pw,
                'merchant_id' => $role === Role::Merchant ? $merchants[0]->id : null]);
            $u->assignRole($role->value);
        }

        // ---- 12 drivers (the first one is the demo driver login) ----
        $drivers = collect(range(0, 11))->map(function ($i) use ($pw) {
            $phone = $i === 0 ? '0590000004' : '0598'.str_pad((string) (200001 + $i), 6, '0', STR_PAD_LEFT);
            $user = $i === 0 ? User::query()->where('phone', $phone)->first()
                : tap(User::query()->create(['name' => ArabicNames::person('male'), 'phone' => $phone, 'password' => $pw]))->assignRole(Role::Driver->value);
            if ($i === 0) {
                $user->update(['name' => 'سامر '.ArabicNames::family()]);
            }

            return Driver::query()->create([
                'user_id' => $user->id, 'name' => $user->name, 'phone' => $phone,
                'vehicle_type' => [VehicleType::Motorcycle, VehicleType::Motorcycle, VehicleType::Car, VehicleType::Bicycle, VehicleType::Tuktuk][$i % 5],
                'vehicle_plate' => $i % 5 === 3 ? null : (string) mt_rand(100000, 999999),
                'status' => DriverStatus::Offline,
                'commission_percent' => [40, 40, 50, 35][$i % 4],
                'is_active' => $i !== 11, // one inactive driver
            ]);
        });
        $working = $drivers->filter(fn (Driver $d) => $d->is_active)->values();

        // ---- customers with 1–2 saved descriptive addresses ----
        $addresses = [];
        for ($c = 0; $c < 420; $c++) {
            $cust = Customer::query()->create(['name' => ArabicNames::person(), 'phone' => '056'.str_pad((string) (1000000 + $c * 37), 7, '0', STR_PAD_LEFT)]);
            foreach (range(1, mt_rand(1, 10) > 8 ? 2 : 1) as $_) {
                $zone = $zones[mt_rand(0, 9)];
                $pin = mt_rand(1, 10) <= 4;
                $addresses[] = Address::query()->create([
                    'customer_id' => $cust->id, 'zone_id' => $zone->id,
                    'description' => self::LANDMARKS[mt_rand(0, 7)].' '.self::PLACES[mt_rand(0, 11)].'، '.['الطابق الأول', 'الطابق الثاني', 'الطابق الثالث', 'بيت أرضي، باب أخضر', 'محل في الأسفل'][mt_rand(0, 4)],
                    'lat' => $pin ? $zone->center_lat + mt_rand(-40, 40) / 10000 : null,
                    'lng' => $pin ? $zone->center_lng + mt_rand(-40, 40) / 10000 : null,
                ]);
            }
        }

        // ---- 1500 orders over the last 30 days ----
        $dispatcherId = User::query()->where('phone', '0590000002')->value('id');
        $orders = [];
        $events = [];
        $total = 1500;
        $todayCount = 40;
        $perDay = intdiv($total - $todayCount, 29);
        $n = 0;
        for ($d = 29; $d >= 0; $d--) {
            $day = $today->subDays($d);
            $count = $d === 0 ? $todayCount : ($d === 1 ? $total - $todayCount - $perDay * 28 : $perDay);
            for ($k = 0; $k < $count; $k++, $n++) {
                $merchant = $merchants[$this->weighted([20, 16, 12, 14, 6, 12, 8, 12])];
                $address = $addresses[mt_rand(0, count($addresses) - 1)];
                $zone = $zones->firstWhere('id', $address->zone_id);
                $created = $day->setTime(9, 0)->addMinutes(mt_rand(0, $d === 0 ? max(1, (int) $now->setTimezone(Clock::TZ)->diffInMinutes($day->setTime(9, 0), true) - 60) : 690))->utc();
                if ($created->gt($now)) {
                    $created = $now->subMinutes(mt_rand(30, 120));
                }
                $fee = $merchant->feeFor($zone);
                $goods = mt_rand(10, 300) * 100;
                $codPaid = mt_rand(1, 10) <= 2; // 20% prepaid (COD 0)
                $o = [
                    'number' => sprintf('W-%06d', $n + 1),
                    'merchant_id' => $merchant->id, 'customer_id' => $address->customer_id, 'address_id' => $address->id, 'zone_id' => $zone->id,
                    'driver_id' => null, 'currency' => 'ILS', 'goods_value' => $goods, 'cod_amount' => $codPaid ? 0 : $goods,
                    'delivery_fee' => $fee, 'fee_payer' => $merchant->default_fee_payer->value,
                    'collected_amount' => null, 'return_fee' => 0, 'driver_commission' => 0,
                    'status' => OrderStatus::New->value, 'attempts' => 0, 'failure_reason' => null,
                    'notes' => mt_rand(1, 10) === 1 ? 'اتصل قبل الوصول بخمس دقائق' : null,
                    'tracking_token' => Str::random(32), 'created_by' => $dispatcherId,
                    'assigned_at' => null, 'picked_up_at' => null, 'on_the_way_at' => null, 'delivered_at' => null, 'failed_at' => null, 'returned_at' => null,
                    'created_at' => $created, 'updated_at' => $created,
                ];
                $driver = $working[mt_rand(0, $working->count() - 1)];
                $evs = [[OrderStatus::New, $created, null, null]];

                $fate = match (true) {
                    $d === 0 => $this->weighted([10, 12, 8, 12, 50, 8, 0]),
                    $d === 1 => $this->weighted([0, 0, 0, 0, 88, 6, 6]),
                    default => $this->weighted([0, 0, 0, 0, 94, 0, 6]),
                };
                // 0 new · 1 assigned · 2 picked_up · 3 on_the_way · 4 delivered · 5 failed (1st) · 6 returned
                $t = $created;
                if ($fate >= 1) {
                    $o['driver_id'] = $driver->id;
                    $t = $t->addMinutes(mt_rand(3, 20));
                    $o['assigned_at'] = $t;
                    $evs[] = [OrderStatus::Assigned, $t, null, $driver->id];
                }
                $failures = $fate === 6 ? 2 : ($fate === 5 ? 1 : (($fate === 4 && mt_rand(1, 12) === 1) ? 1 : 0));
                for ($f = 0; $f < $failures; $f++) {
                    $t = $t->addMinutes(mt_rand(8, 25));
                    $evs[] = [OrderStatus::PickedUp, $t, null, $driver->id];
                    $t = $t->addMinutes(mt_rand(2, 6));
                    $evs[] = [OrderStatus::OnTheWay, $t, null, $driver->id];
                    $t = $t->addMinutes(mt_rand(10, 30));
                    $reason = [FailureReason::NoAnswer, FailureReason::WrongAddress, FailureReason::Postponed, FailureReason::Refused][mt_rand(0, 3)];
                    $evs[] = [OrderStatus::Failed, $t, $reason, $driver->id];
                    $o['attempts']++;
                    $o['failure_reason'] = $reason->value;
                    $o['failed_at'] = $t;
                    if ($f === 0 && $failures === 2 || ($f === 0 && $fate === 4)) {
                        $t = $t->addMinutes(mt_rand(30, 180));
                        $evs[] = [OrderStatus::Assigned, $t, null, $driver->id];
                        $o['assigned_at'] = $t;
                    }
                }
                if (in_array($fate, [2, 3, 4], true)) {
                    $t = $t->addMinutes(mt_rand(8, 25));
                    $o['picked_up_at'] = $t;
                    $evs[] = [OrderStatus::PickedUp, $t, null, $driver->id];
                }
                if (in_array($fate, [3, 4], true)) {
                    $t = $t->addMinutes(mt_rand(2, 6));
                    $o['on_the_way_at'] = $t;
                    $evs[] = [OrderStatus::OnTheWay, $t, null, $driver->id];
                }
                if ($fate === 4) {
                    $t = $t->addMinutes(mt_rand(10, 45));
                    $o['delivered_at'] = $t;
                    $o['failure_reason'] = null;
                    $collect = $o['cod_amount'] + ($o['fee_payer'] === 'customer' ? $fee : 0);
                    $o['collected_amount'] = mt_rand(1, 40) === 1 ? max(0, $collect - 500) : $collect;
                    $o['driver_commission'] = Money::percent($fee, $driver->commission_percent);
                    $evs[] = [OrderStatus::Delivered, $t, null, $driver->id];
                }
                if ($fate === 6) {
                    $t = $t->addMinutes(1);
                    $o['returned_at'] = $t;
                    $o['return_fee'] = Money::percent($fee, (int) config('wassel.return_fee_percent'));
                    $o['collected_amount'] = 0;
                    $o['driver_commission'] = Money::percent($o['return_fee'], $driver->commission_percent);
                    $evs[] = [OrderStatus::Returned, $t, null, $driver->id];
                }
                $statusByFate = [OrderStatus::New, OrderStatus::Assigned, OrderStatus::PickedUp, OrderStatus::OnTheWay, OrderStatus::Delivered, OrderStatus::Failed, OrderStatus::Returned];
                $o['status'] = $statusByFate[$fate]->value;
                $o['updated_at'] = $t->gt($now) ? $now : $t;
                foreach (['assigned_at', 'picked_up_at', 'on_the_way_at', 'delivered_at', 'failed_at', 'returned_at'] as $col) {
                    if ($o[$col] && $o[$col]->gt($now)) {
                        $o[$col] = $now;
                    }
                }
                $orders[] = $o;
                $events[] = $evs;
            }
        }

        // ---- write orders + events + proofs (bulk) ----
        foreach (array_chunk($orders, 250, true) as $chunk) {
            Order::query()->insert(array_values(array_map(fn ($o) => array_map(fn ($v) => $v instanceof CarbonImmutable ? $v->toDateTimeString() : $v, $o), $chunk)));
        }
        $ids = Order::query()->orderBy('id')->pluck('id', 'number');
        $eventRows = [];
        $proofRows = [];
        foreach ($orders as $i => $o) {
            $orderId = $ids[$o['number']];
            $prev = null;
            foreach ($events[$i] as [$status, $at, $reason, $driverId]) {
                $at = $at->gt($now) ? $now : $at;
                $eventRows[] = ['order_id' => $orderId, 'status' => $status->value, 'from_status' => $prev?->value, 'actor_id' => null,
                    'driver_id' => $driverId, 'reason' => $reason?->value, 'note' => null, 'happened_at' => $at->toDateTimeString(),
                    'created_at' => $at->toDateTimeString(), 'updated_at' => $at->toDateTimeString()];
                $prev = $status;
            }
            if ($o['status'] === OrderStatus::Delivered->value) {
                $proofRows[] = ['order_id' => $orderId, 'recipient_name' => ArabicNames::first(), 'photo_path' => null,
                    'created_at' => $o['delivered_at']->toDateTimeString(), 'updated_at' => $o['delivered_at']->toDateTimeString()];
            }
        }
        foreach (array_chunk($eventRows, 500) as $chunk) {
            DB::table('order_events')->insert($chunk);
        }
        foreach (array_chunk($proofRows, 500) as $chunk) {
            DB::table('proofs')->insert($chunk);
        }
        foreach ($addresses as $a) {
            $uses = Order::query()->where('address_id', $a->id);
            $a->forceFill(['uses_count' => $uses->count(), 'last_used_at' => $uses->max('created_at')])->saveQuietly();
        }

        // ---- driver settlements: one per driver per past day (closed), today's open ----
        $custody = app(DriverCustody::class);
        $adminId = User::query()->where('phone', '0590000001')->value('id');
        $final = Order::query()->whereIn('status', [OrderStatus::Delivered, OrderStatus::Returned])->get()
            ->groupBy(fn (Order $o) => $o->driver_id.'|'.$o->finalAt()->setTimezone(Clock::TZ)->toDateString());
        foreach ($final as $key => $group) {
            [$driverId, $date] = explode('|', $key);
            $s = new DriverSettlement(['driver_id' => (int) $driverId, 'date' => $date]);
            $s->status = DriverSettlementStatus::Open;
            $s->created_at = CarbonImmutable::parse($date.' 09:00', Clock::TZ)->utc();
            $s->save();
            Order::query()->whereKey($group->modelKeys())->update(['driver_settlement_id' => $s->id]);
            $custody->recalculate($s);
            if ($date !== $today->toDateString()) {
                $diff = [0, 0, 0, 0, 0, 0, -500, -1000, 200][mt_rand(0, 8)];
                $s->forceFill([
                    'received_amount' => max(0, $s->expected_handover + $diff),
                    'difference' => max(0, $s->expected_handover + $diff) - $s->expected_handover,
                    'status' => DriverSettlementStatus::Closed,
                    'closed_by' => $dispatcherId,
                    'closed_at' => CarbonImmutable::parse($date.' 22:'.str_pad((string) mt_rand(0, 45), 2, '0', STR_PAD_LEFT), Clock::TZ)->utc(),
                    'notes' => $diff < 0 ? 'عجز — يُخصم من عمولة الأسبوع القادم' : null,
                ])->save();
            }
        }

        // ---- merchant settlements: weekly; older weeks paid, last full week pending ----
        $create = app(CreateMerchantSettlement::class);
        foreach ($merchants as $m) {
            for ($w = 4; $w >= 1; $w--) {
                $from = $today->subDays(7 * $w + 1)->toDateString();
                $to = $today->subDays(7 * ($w - 1) + 2)->toDateString();
                if (! CreateMerchantSettlement::eligible($m, $from, $to)->exists()) {
                    continue;
                }
                $s = $create->handle($m, $from, $to, User::query()->find($adminId));
                if ($w > 1) {
                    $s->forceFill(['status' => MerchantSettlementStatus::Paid, 'paid_at' => CarbonImmutable::parse($to, Clock::TZ)->addDays(2)->setTime(12, 0)->utc(),
                        'payment_reference' => 'TRX-'.mt_rand(10000, 99999)])->save();
                }
            }
        }

        // ---- live state: drivers with active orders are busy; on_the_way drivers have a fresh location ----
        foreach ($working as $i => $driver) {
            $active = Order::query()->where('driver_id', $driver->id)->whereIn('status', ['assigned', 'picked_up', 'on_the_way'])->exists();
            $driver->status = $active ? DriverStatus::Busy : ($i % 3 === 2 ? DriverStatus::Offline : DriverStatus::Available);
            $otw = Order::query()->where('driver_id', $driver->id)->where('status', 'on_the_way')->with('zone')->first();
            if ($otw && $driver->status !== DriverStatus::Offline) {
                $driver->forceFill(['last_lat' => $otw->zone->center_lat + 0.002, 'last_lng' => $otw->zone->center_lng - 0.002, 'last_location_at' => $now->subSeconds(mt_rand(5, 60))]);
            }
            $driver->save();
        }
        // Bulk updates above touched updated_at; restore it to the order's last real change (used by sync + dashboard).
        DB::table('orders')->update(['updated_at' => DB::raw('COALESCE(returned_at, delivered_at, failed_at, on_the_way_at, picked_up_at, assigned_at, created_at)')]);
        activity()->enableLogging();
    }

    /** @param list<int> $weights */
    private function weighted(array $weights): int
    {
        $r = mt_rand(1, array_sum($weights));
        foreach ($weights as $i => $w) {
            if (($r -= $w) <= 0) {
                return $i;
            }
        }

        return 0;
    }

    /** A ~1 km square around a centre as the optional zone polygon. */
    private function square(float $lat, float $lng): array
    {
        $d = 0.006;

        return [[$lat - $d, $lng - $d], [$lat - $d, $lng + $d], [$lat + $d, $lng + $d], [$lat + $d, $lng - $d]];
    }
}
