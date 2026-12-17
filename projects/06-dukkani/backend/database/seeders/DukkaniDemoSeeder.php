<?php

namespace Database\Seeders;

use App\Enums\LedgerType;
use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Enums\StockReason;
use App\Enums\Unit;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Shop;
use App\Models\Supplier;
use App\Models\User;
use App\Support\Ean13;
use App\Support\Money;
use Database\Support\ArabicNames;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * One fictional neighbourhood grocery (spec §7): 250 products with valid EAN-13 barcodes (GS1 "20"-prefix =
 * in-store numbers, so they can never collide with a real product), 60 customers of whom 35 owe money,
 * 90 days of sales with an evening peak, supplier purchases, daily USD rates and cash sessions.
 * Everything is generated and fictional. Bulk inserts keep it fast; the ledger/stock invariants hold
 * exactly as if every sale had gone through RecordSale.
 */
class DukkaniDemoSeeder extends Seeder
{
    /** [category, [ [name, unit, cost ₪, by weight?], ... ]] */
    private const CATALOG = [
        ['ألبان وأجبان', [['حليب طازج 1 لتر', 'piece', 5.0], ['لبنة 500 غ', 'piece', 8.5], ['جبنة بيضاء 500 غ', 'piece', 13], ['لبن رائب 1 كغ', 'piece', 6.5], ['زبدة 200 غ', 'piece', 8.5], ['جبنة مثلثات 8 قطع', 'piece', 7.5], ['قشطة علبة', 'piece', 3.5], ['جبنة صفراء شرائح', 'piece', 11]]],
        ['مخبوزات', [['خبز كماج ربطة', 'piece', 4.5], ['خبز توست', 'piece', 6.5], ['كعك بالسمسم', 'piece', 5], ['بسكويت شاي', 'piece', 2.5], ['معمول تمر علبة', 'box', 12]]],
        ['معلبات', [['تونة 160 غ', 'piece', 5.5], ['فول مدمس علبة', 'piece', 3.5], ['حمص مطبوخ علبة', 'piece', 3.5], ['ذرة حلوة علبة', 'piece', 4.5], ['سردين علبة', 'piece', 4.5], ['معجون طماطم 400 غ', 'piece', 3], ['فطر شرائح علبة', 'piece', 5.5], ['مرتديلا علبة', 'piece', 6]]],
        ['حبوب وبقوليات', [['أرز (بالكيلو)', 'kg', 6.5, true], ['سكر (بالكيلو)', 'kg', 4, true], ['عدس أحمر (بالكيلو)', 'kg', 7.5, true], ['فاصوليا بيضاء (بالكيلو)', 'kg', 8.5, true], ['برغل (بالكيلو)', 'kg', 5.5, true], ['فريكة (بالكيلو)', 'kg', 17, true], ['حمص حب (بالكيلو)', 'kg', 8.5, true], ['أرز مصري 5 كغ', 'piece', 28], ['سكر 2 كغ', 'piece', 8], ['معكرونة 500 غ', 'piece', 3], ['شعيرية 500 غ', 'piece', 3]]],
        ['زيوت وتوابل', [['زيت زيتون 1 لتر', 'piece', 33], ['زيت ذرة 1.5 لتر', 'piece', 13], ['ملح طعام 1 كغ', 'piece', 1.8], ['كمون 100 غ', 'piece', 4.5], ['بهارات مشكلة 100 غ', 'piece', 5.5], ['زعتر (بالكيلو)', 'kg', 28, true], ['سماق 100 غ', 'piece', 6.5], ['فلفل أسود 100 غ', 'piece', 6]]],
        ['مشروبات', [['شاي 100 كيس', 'box', 11], ['قهوة مطحونة 200 غ', 'piece', 17], ['مياه معدنية 1.5 لتر', 'piece', 1.6], ['عصير برتقال 1 لتر', 'piece', 5.5], ['مشروب غازي 1.5 لتر', 'piece', 5.5], ['ميرمية مجففة', 'piece', 4], ['نسكافيه أظرف 10', 'box', 9]]],
        ['منظفات', [['سائل جلي 1 لتر', 'piece', 5.5], ['مسحوق غسيل 3 كغ', 'piece', 28], ['كلور 1 لتر', 'piece', 3.5], ['شامبو 400 مل', 'piece', 13], ['ورق محارم 10 رولات', 'piece', 9.5], ['صابون يد', 'piece', 3.5], ['معطر أرضيات', 'piece', 7]]],
        ['سناكس وحلويات', [['شيبس كيس', 'piece', 2], ['شوكولاتة لوح', 'piece', 3], ['علكة', 'piece', 0.7], ['بسكويت محشو', 'piece', 2], ['حلاوة طحينية 500 غ', 'piece', 13], ['بوظة كوب', 'piece', 2.5], ['سكاكر (بالكيلو)', 'kg', 18, true]]],
        ['خضار وفواكه', [['بندورة (بالكيلو)', 'kg', 3.5, true], ['خيار (بالكيلو)', 'kg', 3.5, true], ['بطاطا (بالكيلو)', 'kg', 3, true], ['بصل (بالكيلو)', 'kg', 2.5, true], ['ليمون (بالكيلو)', 'kg', 5.5, true], ['تفاح (بالكيلو)', 'kg', 7, true], ['موز (بالكيلو)', 'kg', 6, true], ['فلفل حلو (بالكيلو)', 'kg', 6.5, true]]],
        ['أطفال', [['حفاضات مقاس 4', 'box', 42], ['حليب أطفال 400 غ', 'box', 52], ['مناديل مبللة', 'piece', 9]]],
        ['أدوات منزلية', [['أكياس نفايات', 'piece', 6], ['قداحة', 'piece', 1.5], ['شمع 6 حبات', 'box', 4.5], ['بطاريات AA زوج', 'piece', 7], ['أعواد ثقاب', 'piece', 0.8], ['ورق ألمنيوم', 'piece', 8]]],
    ];

    /** Fictional brand names (variants of the same item). */
    private const BRANDS = ['الواحة', 'السنبلة', 'نجمة الصباح', 'الريف', 'الحقول', 'زهرة البلد', 'الأصيل', 'البيدر'];

    private int $seq = 0;

    public function run(): void
    {
        mt_srand(606);
        $shop = Shop::query()->where('name', 'بقالة الحارة (تجريبي)')->firstOrFail();
        $owner = User::role(Role::Owner->value)->where('shop_id', $shop->id)->firstOrFail();
        $cashiers = User::role(Role::Cashier->value)->where('shop_id', $shop->id)->orderBy('id')->get();
        $evening = $cashiers->first() ?? $owner;
        $morning = $cashiers->skip(1)->first() ?? $owner;

        DB::disableQueryLog();
        $products = $this->products($shop);
        $customers = $this->customers($shop, $owner);
        $suppliers = collect(['مؤسسة الحقول للمواد الغذائية', 'شركة النظافة الحديثة', 'خضار وفواكه أبو سامي', 'موزع المشروبات', 'مخابز الفجر'])
            ->map(fn ($n) => Supplier::query()->create(['shop_id' => $shop->id, 'name' => $n.' (تجريبي)', 'phone' => '059'.mt_rand(1000000, 9999999)]));
        $this->rates($shop);
        $this->history($shop, $owner, $morning, $evening, $products, $customers, $suppliers);
    }

    /** @return list<Product> */
    private function products(Shop $shop): array
    {
        $all = [];
        $sort = 0;
        $bases = [];
        foreach (self::CATALOG as [$catName, $items]) {
            $cat = Category::query()->create(['shop_id' => $shop->id, 'name' => $catName, 'sort' => $sort++]);
            foreach ($items as $it) {
                $bases[] = [$cat, $it];
            }
        }
        // weighed goods: one product each; packaged goods: brand variants until we reach 250
        $variants = [];
        foreach ($bases as $i => [$cat, $it]) {
            $variants[$i] = ($it[3] ?? false) ? 1 : 2;
        }
        $i = 0;
        while (array_sum($variants) < 250) {
            if (! ($bases[$i % count($bases)][1][3] ?? false)) {
                $variants[$i % count($bases)]++;
            }
            $i += 7;
        }
        foreach ($bases as $i => [$cat, $it]) {
            [$name, $unit, $cost] = $it;
            $weight = $it[3] ?? false;
            $brands = self::BRANDS;
            shuffle($brands);
            for ($v = 0; $v < $variants[$i]; $v++) {
                $factor = $weight ? 1.0 : (0.85 + mt_rand(0, 35) / 100);
                $c = (int) round($cost * $factor * 100);
                $price = (int) (ceil($c * (1.15 + mt_rand(0, 20) / 100) / 50) * 50); // round up to 0.5 ₪
                $all[] = Product::query()->create([
                    'shop_id' => $shop->id,
                    'category_id' => $cat->id,
                    'name' => $weight ? $name : $name.' — '.$brands[$v % count($brands)],
                    // "21" = in-store code for weighed goods (scale labels), "20" = in-store packaged goods
                    'barcode' => Ean13::make(($weight ? '21' : '20').str_pad((string) (++$this->seq * 7919 % 9_999_999_999), 10, '0', STR_PAD_LEFT)),
                    'unit' => Unit::from($unit),
                    'sold_by_weight' => $weight,
                    'cost_minor' => $c,
                    'price_minor' => max($price, $c + 20),
                    'stock_milli' => 0,
                    'low_stock_milli' => ($weight ? 5 : mt_rand(3, 8)) * 1000,
                    'is_active' => true,
                ]);
            }
        }

        return array_slice($all, 0, 250);
    }

    /** @return array{debtors: list<Customer>, others: list<Customer>} */
    private function customers(Shop $shop, User $owner): array
    {
        $debtors = [];
        $others = [];
        for ($i = 0; $i < 60; $i++) {
            $c = Customer::query()->create([
                'shop_id' => $shop->id,
                'name' => ArabicNames::person(),
                'phone' => mt_rand(0, 9) < 8 ? '059'.mt_rand(1000000, 9999999) : null,
                'credit_limit_minor' => [20000, 30000, 50000, 80000, 150000, null][mt_rand(0, 5)],
                'created_by' => $owner->id,
            ]);
            $i < 35 ? $debtors[] = $c : $others[] = $c;
        }

        return ['debtors' => $debtors, 'others' => $others];
    }

    private function rates(Shop $shop): void
    {
        $rate = 3.65;
        $rows = [];
        for ($d = 89; $d >= 0; $d--) {
            $rate = max(3.45, min(3.85, $rate + mt_rand(-20, 20) / 1000));
            $rows[] = ['shop_id' => $shop->id, 'date' => now('Asia/Gaza')->subDays($d)->toDateString(), 'currency' => 'USD',
                'rate' => number_format($rate, 3, '.', ''), 'created_at' => now(), 'updated_at' => now()];
        }
        DB::table('exchange_rates')->insert($rows);
    }

    /** Hour weights (local time): quiet morning, lunch bump, strong evening peak 18–21. */
    private function hour(): int
    {
        $w = [7 => 2, 8 => 4, 9 => 5, 10 => 5, 11 => 5, 12 => 6, 13 => 7, 14 => 5, 15 => 5, 16 => 7, 17 => 10, 18 => 14, 19 => 16, 20 => 15, 21 => 11, 22 => 6];
        $r = mt_rand(1, array_sum($w));
        foreach ($w as $h => $x) {
            if (($r -= $x) <= 0) {
                return $h;
            }
        }

        return 19;
    }

    private function history(Shop $shop, User $owner, User $morning, User $evening, array $products, array $customers, $suppliers): void
    {
        $now = now();
        $sold = array_fill_keys(array_map(fn ($p) => $p->id, $products), 0);
        $balances = [];
        $saleId = (int) DB::table('sales')->max('id');
        $sessionId = (int) DB::table('cash_sessions')->max('id');
        $sales = $items = $ledger = $moves = $sessions = [];
        // popular products sell more (Zipf-like)
        shuffle($products);
        $weights = [];
        foreach ($products as $k => $p) {
            $weights[] = (int) max(1, 400 / ($k + 4));
        }
        $wSum = array_sum($weights);
        $pick = function () use ($products, $weights, $wSum) {
            $r = mt_rand(1, $wSum);
            foreach ($weights as $k => $w) {
                if (($r -= $w) <= 0) {
                    return $products[$k];
                }
            }

            return $products[0];
        };

        for ($d = 89; $d >= 0; $d--) {
            $day = Carbon::now('Asia/Gaza')->subDays($d)->startOfDay();
            $dayRate = (string) DB::table('exchange_rates')->where('shop_id', $shop->id)->where('date', $day->toDateString())->value('rate');
            $count = mt_rand(32, 55) + ($day->isFriday() ? 12 : 0);
            $daySessions = [];
            foreach (['m' => [$morning, 7, 15], 'e' => [$evening, 15, 23]] as $k => [$user, $from, $to]) {
                $opened = $day->copy()->setTime($from, 0)->utc();
                if ($opened->isAfter($now)) {
                    continue;
                }
                $closed = $day->copy()->setTime($to, 0)->utc();
                $daySessions[$k] = ['id' => ++$sessionId, 'user' => $user, 'opened' => $opened, 'closed' => $closed->isAfter($now) ? null : $closed, 'cash' => 0, 'opening' => 20000];
            }
            $times = [];
            for ($n = 0; $n < $count; $n++) {
                $t = $day->copy()->setTime($this->hour(), mt_rand(0, 59), mt_rand(0, 59))->utc();
                if ($t->isBefore($now)) {
                    $times[] = $t;
                }
            }
            sort($times);
            foreach ($times as $t) {
                $sk = (int) $t->copy()->setTimezone('Asia/Gaza')->format('G') < 15 ? 'm' : 'e';
                $sess = &$daySessions[$sk];
                $lines = [];
                $subtotal = $cost = 0;
                for ($j = 0, $n = mt_rand(1, 6); $j < $n; $j++) {
                    $p = $pick();
                    if (isset($lines[$p->id])) {
                        continue;
                    }
                    $qty = $p->sold_by_weight ? mt_rand(2, 30) * 100 : (mt_rand(1, 10) <= 8 ? 1000 : mt_rand(2, 4) * 1000);
                    $lt = Money::lineTotal($qty, $p->price_minor);
                    $lc = Money::lineTotal($qty, $p->cost_minor);
                    $lines[$p->id] = [$p, $qty, $lt, $lc];
                    $subtotal += $lt;
                    $cost += $lc;
                    $sold[$p->id] += $qty;
                }
                $discount = mt_rand(1, 20) === 1 ? min($subtotal, 50 * mt_rand(1, 4)) : 0;
                $total = $subtotal - $discount;
                $r = mt_rand(1, 100);
                $customer = null;
                $cash = $app = $debt = 0;
                $currency = 'ILS';
                $foreign = null;
                if ($r <= 22) {
                    $method = PaymentMethod::Debt;
                    $customer = $customers['debtors'][array_rand($customers['debtors'])];
                    $debt = $total;
                } elseif ($r <= 28) {
                    $method = PaymentMethod::Mixed;
                    $customer = $customers['debtors'][array_rand($customers['debtors'])];
                    $cash = (int) (floor($total * mt_rand(30, 70) / 100 / 100) * 100);
                    $debt = $total - $cash;
                } elseif ($r <= 36) {
                    $method = PaymentMethod::App;
                    $app = $total;
                    $customer = mt_rand(0, 1) ? $customers['others'][array_rand($customers['others'])] : null;
                } else {
                    $method = PaymentMethod::Cash;
                    $cash = $total;
                    if (mt_rand(1, 25) === 1 && $dayRate) { // paid with a dollar note
                        $currency = 'USD';
                        $foreign = (int) (ceil($total / (float) $dayRate / 100) * 100);
                    }
                }
                $saleId++;
                $sess['cash'] += $cash;
                $sales[] = [
                    'id' => $saleId, 'shop_id' => $shop->id, 'number' => 'S'.str_pad((string) $saleId, 6, '0', STR_PAD_LEFT),
                    'cashier_id' => $sess['user']->id, 'customer_id' => $customer?->id, 'cash_session_id' => $sess['id'],
                    'subtotal_minor' => $subtotal, 'discount_minor' => $discount, 'total_minor' => $total, 'cost_minor' => $cost,
                    'payment_method' => $method->value, 'paid_cash_minor' => $cash, 'paid_app_minor' => $app, 'debt_minor' => $debt,
                    'currency' => $currency, 'exchange_rate' => $currency === 'USD' ? $dayRate : '1', 'cash_foreign_minor' => $foreign,
                    'limit_override' => 'none', 'reviewed_at' => null, 'reviewed_by' => null,
                    'client_uuid' => (string) Str::uuid(), 'created_offline' => mt_rand(1, 5) === 1, 'sold_at' => $t,
                    'created_at' => $t, 'updated_at' => $t,
                ];
                foreach ($lines as [$p, $qty, $lt, $lc]) {
                    $items[] = ['sale_id' => $saleId, 'product_id' => $p->id, 'name' => $p->name, 'qty_milli' => $qty,
                        'unit_price_minor' => $p->price_minor, 'unit_cost_minor' => $p->cost_minor, 'line_total_minor' => $lt, 'line_cost_minor' => $lc];
                    $moves[] = ['shop_id' => $shop->id, 'product_id' => $p->id, 'qty_milli' => -$qty, 'reason' => StockReason::Sale->value,
                        'sale_id' => $saleId, 'purchase_id' => null, 'user_id' => $sess['user']->id, 'note' => null, 'created_at' => $t, 'updated_at' => $t];
                }
                if ($debt > 0) {
                    $balances[$customer->id] = ($balances[$customer->id] ?? 0) + $debt;
                    $ledger[] = $this->entry($shop, $customer->id, LedgerType::Debt, $debt, $sess['user']->id, $t, $saleId, 'S'.str_pad((string) $saleId, 6, '0', STR_PAD_LEFT));
                }
                unset($sess);
            }
            // debtors pay something back now and then (keeps a positive balance for the 35 debtors)
            foreach ($customers['debtors'] as $c) {
                $bal = $balances[$c->id] ?? 0;
                if ($bal > 3000 && mt_rand(1, 9) === 1) {
                    $t = $day->copy()->setTime(mt_rand(17, 21), mt_rand(0, 59))->utc();
                    if ($t->isAfter($now)) {
                        continue;
                    }
                    $pay = (int) (floor($bal * mt_rand(40, 80) / 100 / 500) * 500);
                    if ($pay <= 0) {
                        continue;
                    }
                    $balances[$c->id] -= $pay;
                    $sk = isset($daySessions['e']) ? 'e' : 'm';
                    $daySessions[$sk]['cash'] += $pay;
                    $ledger[] = $this->entry($shop, $c->id, LedgerType::Payment, -$pay, $daySessions[$sk]['user']->id, $t, null, null, $daySessions[$sk]['id']);
                }
            }
            foreach ($daySessions as $s) {
                $expected = $s['opening'] + $s['cash'];
                $counted = $s['closed'] ? $expected + [0, 0, 0, -500, 500, -1000, 0, 200][mt_rand(0, 7)] : null;
                $sessions[] = ['id' => $s['id'], 'shop_id' => $shop->id, 'user_id' => $s['user']->id, 'opened_at' => $s['opened'],
                    'closed_at' => $s['closed'], 'opening_minor' => $s['opening'], 'expected_minor' => $s['closed'] ? $expected : null,
                    'counted_minor' => $counted, 'difference_minor' => $s['closed'] ? $counted - $expected : null, 'note' => null,
                    'client_uuid' => null, 'created_at' => $s['opened'], 'updated_at' => $s['closed'] ?? $s['opened']];
            }
        }
        // opening balances from the paper book for 3 debtors who never bought on credit in the period
        foreach ($customers['debtors'] as $c) {
            if (! isset($balances[$c->id]) || $balances[$c->id] <= 0) {
                $amt = mt_rand(5, 40) * 1000;
                $balances[$c->id] = ($balances[$c->id] ?? 0) + $amt;
                $ledger[] = $this->entry($shop, $c->id, LedgerType::Adjustment, $amt, $owner->id, now()->subDays(90), null, 'رصيد افتتاحي من الدفتر الورقي');
            }
        }

        DB::transaction(function () use ($sessions, $sales, $items, $ledger, $moves) {
            foreach (array_chunk($sessions, 300) as $c) {
                DB::table('cash_sessions')->insert($c);
            }
            foreach (array_chunk($sales, 300) as $c) {
                DB::table('sales')->insert($c);
            }
            foreach (array_chunk($items, 500) as $c) {
                DB::table('sale_items')->insert($c);
            }
            foreach (array_chunk($ledger, 500) as $c) {
                DB::table('ledger_entries')->insert($c);
            }
            foreach (array_chunk($moves, 500) as $c) {
                DB::table('stock_movements')->insert($c);
            }
        });

        $this->purchases($shop, $owner, $products, $sold, $suppliers);
    }

    /** Supplier invoices that brought in what was sold + what is on the shelf now (a dozen items end up low). */
    private function purchases(Shop $shop, User $owner, array $products, array $sold, $suppliers): void
    {
        $low = array_rand($products, 12);
        $rows = [];
        foreach ($products as $k => $p) {
            $remain = in_array($k, (array) $low, true) ? mt_rand(0, (int) ($p->low_stock_milli / 1000)) * 1000 : mt_rand(8, 40) * 1000;
            $rows[] = [$p, $sold[$p->id] + $remain, $sold[$p->id]];
        }
        // three deliveries: day -90 (opening stock), day -60 and day -30
        foreach ([90, 60, 30] as $n => $daysAgo) {
            foreach ($suppliers as $s => $supplier) {
                $part = array_filter($rows, fn ($r) => $r[0]->id % count($suppliers) === $s);
                if (! $part) {
                    continue;
                }
                $at = now('Asia/Gaza')->subDays($daysAgo)->setTime(9, 0)->utc();
                $pid = DB::table('purchases')->insertGetId(['shop_id' => $shop->id, 'supplier_id' => $supplier->id, 'user_id' => $owner->id,
                    'reference' => 'INV-'.(1000 + $n * 10 + $s), 'purchased_on' => $at->toDateString(), 'total_minor' => 0, 'note' => null,
                    'created_at' => $at, 'updated_at' => $at]);
                $total = 0;
                $pi = $mv = [];
                foreach ($part as [$p, $qtyTotal]) {
                    $share = [0.5, 0.25, 0.25][$n];
                    $qty = $n === 2 ? $qtyTotal - (int) (round($qtyTotal * 0.5 / 1000) * 1000) - (int) (round($qtyTotal * 0.25 / 1000) * 1000) : (int) (round($qtyTotal * $share / 1000) * 1000);
                    if ($qty <= 0) {
                        continue;
                    }
                    $line = Money::lineTotal($qty, $p->cost_minor);
                    $total += $line;
                    $pi[] = ['purchase_id' => $pid, 'product_id' => $p->id, 'qty_milli' => $qty, 'unit_cost_minor' => $p->cost_minor, 'line_total_minor' => $line];
                    $mv[] = ['shop_id' => $shop->id, 'product_id' => $p->id, 'qty_milli' => $qty, 'reason' => StockReason::Purchase->value, 'sale_id' => null,
                        'purchase_id' => $pid, 'user_id' => $owner->id, 'note' => null, 'created_at' => $at, 'updated_at' => $at];
                }
                DB::table('purchase_items')->insert($pi);
                DB::table('stock_movements')->insert($mv);
                DB::table('purchases')->where('id', $pid)->update(['total_minor' => $total]);
            }
        }
        // stock on hand = Σ movements (the invariant the app relies on)
        foreach (DB::table('stock_movements')->where('shop_id', $shop->id)->groupBy('product_id')
            ->selectRaw('product_id, SUM(qty_milli) as q')->get() as $r) {
            DB::table('products')->where('id', $r->product_id)->update(['stock_milli' => (int) $r->q]);
        }
    }

    /** @return array<string, mixed> */
    private function entry(Shop $shop, int $customerId, LedgerType $type, int $amount, int $userId, $at, ?int $saleId, ?string $note, ?int $sessionId = null): array
    {
        return ['shop_id' => $shop->id, 'customer_id' => $customerId, 'type' => $type->value, 'amount_minor' => $amount,
            'sale_id' => $saleId, 'reverses_id' => null, 'user_id' => $userId, 'cash_session_id' => $sessionId, 'currency' => 'ILS',
            'exchange_rate' => '1', 'foreign_amount_minor' => null, 'note' => $note, 'client_uuid' => null,
            'occurred_at' => $at, 'created_at' => $at, 'updated_at' => $at];
    }
}
