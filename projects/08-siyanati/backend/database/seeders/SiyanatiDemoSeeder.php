<?php

namespace Database\Seeders;

use App\Enums\CheckResult;
use App\Enums\DeviceType;
use App\Enums\LockType;
use App\Enums\PaymentMethod;
use App\Enums\PhotoStage;
use App\Enums\QuoteStatus;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus as S;
use App\Models\Customer;
use App\Models\Device;
use App\Models\Invoice;
use App\Models\Part;
use App\Models\Quote;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Warranty;
use Carbon\CarbonImmutable;
use Database\Support\ArabicNames;
use Database\Support\DeviceCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Spec §7: 3 technicians, 120 customers, 300 tickets in every status, 80 spare parts for common models.
 * All people, phones and IMEIs are fictional. Dates spread over the last ~4 months (UTC).
 */
class SiyanatiDemoSeeder extends Seeder
{
    /** final status => how many tickets */
    private const DISTRIBUTION = [
        'delivered_repaired' => 150, 'delivered_rejected' => 12, 'delivered_cannot' => 8,
        'received' => 15, 'diagnosing' => 15, 'waiting_approval' => 15, 'approved' => 8, 'waiting_parts' => 12,
        'repairing' => 20, 'testing' => 10, 'ready' => 20, 'rejected_by_customer' => 8, 'cannot_repair' => 7,
    ];

    /** @var list<User> */
    private array $techs = [];

    private User $reception;

    private CarbonImmutable $now;

    public function run(): void
    {
        mt_srand(808);
        activity()->disableLogging();
        $this->now = CarbonImmutable::now();

        DB::transaction(function () {
            $this->users();
            $parts = $this->parts();
            $customers = $this->customers();
            $this->tickets($customers, $parts);
        });

        activity()->enableLogging();
    }

    private function users(): void
    {
        foreach (DemoUsersSeeder::USERS as [$phone, $name, $email, $role]) {
            $u = User::query()->updateOrCreate(['phone' => $phone], [
                'name' => $name, 'email' => $email, 'password' => Hash::make('password'), 'is_active' => true, 'locale' => 'ar',
            ]);
            $u->syncRoles([$role->value]);
            match ($role->value) {
                'technician' => $this->techs[] = $u,
                'receptionist' => $this->reception = $u,
                default => null,
            };
        }
    }

    /** @return list<Part> 80 parts: 6 kinds × the most common models + a few generic ones. */
    private function parts(): array
    {
        $out = [];
        $models = [];
        foreach (DeviceCatalog::MODELS as $brand => $list) {
            foreach (array_slice($list, 0, 2) as $m) {
                $models[] = [$brand, $m];
            }
        }
        $i = 0;
        foreach ($models as [$brand, $model]) {
            foreach (DeviceCatalog::PART_KINDS as $kind => [$min, $max, $margin]) {
                if (count($out) >= 80) {
                    break 2;
                }
                $premium = $brand === 'Apple' || str_contains($model, 'S2') ? 1.6 : 1.0;
                $cost = (int) (round(mt_rand($min, $max) * $premium / 500) * 500);
                $out[] = Part::query()->create([
                    'name' => $kind.' '.$model,
                    'sku' => sprintf('SY-%03d', ++$i),
                    'compatible_models' => [$model],
                    'cost_price' => $cost,
                    'sell_price' => (int) (round($cost * (1 + $margin / 100) / 500) * 500),
                    'quantity' => mt_rand(4, 25),
                    'min_quantity' => 2,
                ]);
            }
        }
        foreach (['شاشة لمس عامة 6.5 إنش' => 'generic', 'كابل شحن USB-C أصلي' => 'generic'] as $name => $_) {
            if (count($out) < 80) {
                $out[] = Part::query()->create(['name' => $name, 'sku' => sprintf('SY-%03d', ++$i), 'compatible_models' => [], 'cost_price' => 1500, 'sell_price' => 3000, 'quantity' => 30, 'min_quantity' => 5]);
            }
        }

        return $out;
    }

    /** @return list<Customer> */
    private function customers(): array
    {
        $out = [];
        $phones = [];
        while (count($out) < 120) {
            $phone = '059'.str_pad((string) mt_rand(1000000, 9999999), 7, '0', STR_PAD_LEFT);
            if (isset($phones[$phone]) || str_starts_with($phone, '059000000')) {
                continue;
            }
            $phones[$phone] = true;
            $c = Customer::query()->create(['name' => ArabicNames::person(), 'phone' => $phone]);
            $out[] = $c;
        }

        return $out;
    }

    /**
     * @param  list<Customer>  $customers
     * @param  list<Part>  $parts
     */
    private function tickets(array $customers, array $parts): void
    {
        $plan = [];
        foreach (self::DISTRIBUTION as $kind => $n) {
            for ($k = 0; $k < $n; $k++) {
                $plan[] = [$kind, $this->startFor($kind, $k)];
            }
        }
        usort($plan, fn ($a, $b) => $a[1] <=> $b[1]);

        $devices = [];
        $byYear = [];
        foreach ($plan as $idx => [$kind, $start]) {
            $customer = $customers[$idx % 120];
            // returning customers sometimes bring the same device back
            $device = ($devices[$customer->id] ?? null) && mt_rand(1, 3) === 1 ? $devices[$customer->id] : $this->device($customer);
            $devices[$customer->id] = $device;

            $year = $start->year;
            $byYear[$year] = ($byYear[$year] ?? 0) + 1;
            DB::table('counters')->updateOrInsert(['key' => 'tickets-'.$year], ['value' => $byYear[$year]]);

            $this->ticket($kind, $start, $customer, $device, sprintf('S-%d-%05d', $year, $byYear[$year]), $parts);
        }
    }

    private function startFor(string $kind, int $k): CarbonImmutable
    {
        $hours = match ($kind) {
            'delivered_repaired', 'delivered_rejected', 'delivered_cannot' => mt_rand(24 * 6, 24 * 120),
            'ready' => $k < 6 ? mt_rand(24 * 9, 24 * 20) : mt_rand(30, 24 * 6),   // 6 "ready, not collected for 7+ days"
            'received' => mt_rand(1, 20),
            'diagnosing' => mt_rand(4, 48),
            default => mt_rand(24, 24 * 8),
        };

        return $this->now->subHours($hours)->setTime(mt_rand(6, 16), mt_rand(0, 59));
    }

    private function device(Customer $customer): Device
    {
        $roll = mt_rand(1, 100);
        [$type, $catalog] = $roll <= 88 ? [DeviceType::Phone, DeviceCatalog::MODELS] : ($roll <= 96 ? [DeviceType::Tablet, DeviceCatalog::TABLETS] : [DeviceType::Laptop, DeviceCatalog::LAPTOPS]);
        $brand = array_rand($catalog);

        return $customer->devices()->create([
            'type' => $type, 'brand' => $brand, 'model' => $catalog[$brand][array_rand($catalog[$brand])],
            'imei' => $type === DeviceType::Laptop ? null : DeviceCatalog::imei(),
            'serial' => $type === DeviceType::Laptop ? strtoupper(Str::random(10)) : null,
            'color' => DeviceCatalog::COLORS[array_rand(DeviceCatalog::COLORS)],
        ]);
    }

    /** @return list<S> */
    private function path(string $kind): array
    {
        $main = [S::Received, S::Diagnosing, S::WaitingApproval, S::Approved];
        if (mt_rand(1, 3) === 1) {
            $main[] = S::WaitingParts;
        }
        array_push($main, S::Repairing, S::Testing, S::Ready, S::Delivered);

        return match ($kind) {
            'delivered_repaired' => $main,
            'delivered_rejected' => [S::Received, S::Diagnosing, S::WaitingApproval, S::RejectedByCustomer, S::Delivered],
            'delivered_cannot' => [S::Received, S::Diagnosing, S::CannotRepair, S::Delivered],
            'rejected_by_customer' => [S::Received, S::Diagnosing, S::WaitingApproval, S::RejectedByCustomer],
            'cannot_repair' => [S::Received, S::Diagnosing, S::CannotRepair],
            'waiting_parts' => [S::Received, S::Diagnosing, S::WaitingApproval, S::Approved, S::WaitingParts],
            default => array_slice($main, 0, array_search(S::from($kind), $main, true) + 1),
        };
    }

    /** @param list<Part> $parts */
    private function ticket(string $kind, CarbonImmutable $start, Customer $customer, Device $device, string $number, array $parts): void
    {
        $path = $this->path($kind);
        $final = end($path);
        $tech = mt_rand(1, 10) === 1 && $final === S::Received ? null : $this->techs[array_rand($this->techs)];
        $locked = mt_rand(1, 10) <= 4;
        $estimate = mt_rand(5, 60) * 1000;

        $check = CheckResult::blankInspection();
        foreach ($check as $item => $_) {
            $check[$item] = mt_rand(1, 10) <= 7 ? 'ok' : (mt_rand(0, 1) ? 'damaged' : 'not_checked');
        }
        $acc = array_values(array_intersect_key(DeviceCatalog::ACCESSORIES, array_flip((array) array_rand(DeviceCatalog::ACCESSORIES, mt_rand(1, 3)))));

        $active = Warranty::query()->where('ends_at', '>', $start)->where('starts_at', '<', $start)->where('device_id', $device->id)->first();

        $ticket = Ticket::query()->create([
            'number' => $number, 'customer_id' => $customer->id, 'device_id' => $device->id,
            'problem' => DeviceCatalog::PROBLEMS[array_rand(DeviceCatalog::PROBLEMS)],
            'intake_check' => $check, 'accessories' => $acc,
            'lock_type' => $locked ? (mt_rand(0, 2) ? LockType::Pin : LockType::Pattern) : LockType::None,
            'lock_code' => $locked && $final !== S::Delivered ? (string) mt_rand(1000, 999999) : null,
            'estimate' => $estimate, 'deposit' => mt_rand(1, 4) === 1 ? 2000 : 0,
            'technician_id' => $tech?->id, 'received_by' => $this->reception->id,
            'priority' => [TicketPriority::Low, TicketPriority::Normal, TicketPriority::Normal, TicketPriority::Normal, TicketPriority::High, TicketPriority::Urgent][mt_rand(0, 5)],
            'due_at' => $start->addHours(mt_rand(24, 96)),
            'tracking_token' => Str::random(32), 'status' => $final,
            'warranty_claim_of' => $active?->id,
        ]);
        $ticket->photos()->createMany(array_map(fn ($side) => ['stage' => PhotoStage::Intake, 'path' => 'demo/'.$side.'.jpg', 'caption' => __('admin.wizard.'.$side, [], 'ar')], ['front', 'back', 'left', 'right']));

        $at = $start;
        $prev = null;
        $quoteItems = null;
        foreach ($path as $step) {
            $at = $prev === null ? $start : $at->addHours(mt_rand(1, $step === S::Delivered ? 72 : 20));
            if ($at->greaterThan($this->now)) {
                $at = $this->now->subMinutes(mt_rand(5, 50));
            }
            $actor = in_array($step, [S::Approved, S::RejectedByCustomer], true) ? 'customer' : 'staff';
            $ticket->events()->create([
                'from_status' => $prev, 'status' => $step, 'actor' => $actor, 'is_public' => true,
                'user_id' => $actor === 'customer' ? null : ($step === S::Delivered || $step === S::Received ? $this->reception->id : $tech?->id),
                'note' => $step === S::Received && $active ? 'تحت الضمان' : null,
                'created_at' => $at,
            ]);
            if ($step === S::WaitingApproval) {
                $quoteItems = $this->quoteItems($device, $parts, $estimate);
                $ticket->quotes()->create([
                    'items' => $quoteItems, 'total' => Quote::totalOf($quoteItems), 'status' => QuoteStatus::Sent,
                    'sent_at' => $at, 'created_by' => $tech?->id,
                ]);
            }
            if (in_array($step, [S::Approved, S::RejectedByCustomer], true)) {
                $ticket->quotes()->latest('id')->first()?->update([
                    'status' => $step === S::Approved ? QuoteStatus::Approved : QuoteStatus::Rejected, 'decided_at' => $at, 'decided_via' => 'tracking_page',
                ]);
            }
            if ($step === S::Repairing && $quoteItems) {
                foreach ($quoteItems as $line) {
                    if (isset($line['part_id'])) {
                        $part = Part::query()->find($line['part_id']);
                        if ($part->quantity < 1) {
                            $part->increment('quantity', 5);
                        }
                        $part->decrement('quantity');
                        $ticket->parts()->create(['part_id' => $part->id, 'quantity' => 1, 'unit_price' => $part->sell_price, 'unit_cost' => $part->cost_price, 'added_by' => $tech?->id, 'created_at' => $at, 'updated_at' => $at]);
                    }
                }
            }
            if ($step === S::Ready) {
                $ticket->ready_at = $at;
            }
            if ($step === S::Delivered || ($step === S::Ready && mt_rand(0, 1))) {
                $this->invoice($ticket, in_array(S::Repairing, $path, true) ? $quoteItems : null, $at, $step === S::Delivered);
            }
            if ($step === S::Delivered) {
                $ticket->delivered_at = $at;
                if ($prev === S::Ready) {
                    $ticket->warranty()->create(['device_id' => $device->id, 'days' => 30, 'covers' => config('siyanati.warranty.covers'), 'starts_at' => $at, 'ends_at' => $at->addDays(30)]);
                }
            }
            $prev = $step;
        }
        $ticket->created_at = $start;
        $ticket->updated_at = $at;
        $ticket->saveQuietly();
    }

    /**
     * @param  list<Part>  $parts
     * @return list<array{description: string, qty: int, unit_price: int, part_id?: int}>
     */
    private function quoteItems(Device $device, array $parts, int $estimate): array
    {
        $compatible = array_values(array_filter($parts, fn (Part $p) => in_array($device->model, $p->compatible_models ?? [], true)));
        $items = [];
        if ($compatible && mt_rand(1, 10) <= 8) {
            $p = $compatible[array_rand($compatible)];
            $items[] = ['description' => $p->name, 'qty' => 1, 'unit_price' => $p->sell_price, 'part_id' => $p->id];
        }
        $items[] = ['description' => 'أجرة الصيانة', 'qty' => 1, 'unit_price' => max(2000, (int) round($estimate * 0.3 / 500) * 500)];

        return $items;
    }

    private function invoice(Ticket $ticket, ?array $quoteItems, CarbonImmutable $at, bool $paid): void
    {
        $parts = (int) $ticket->parts()->sum(DB::raw('quantity * unit_price'));
        $labor = $quoteItems ? collect($quoteItems)->whereNull('part_id')->sum(fn ($i) => $i['qty'] * $i['unit_price']) : 2000; // diagnosis fee for rejected/unrepairable
        $discount = $paid && mt_rand(1, 6) === 1 ? 1000 : 0;
        $total = max(0, $labor + $parts - $discount);
        $due = max(0, $total - $ticket->deposit);
        Invoice::query()->updateOrCreate(['ticket_id' => $ticket->id], [
            'labor' => $labor, 'parts_total' => $parts, 'discount' => $discount, 'total' => $total, 'deposit' => $ticket->deposit,
            'amount_paid' => $paid ? $due : 0, 'remaining' => $paid ? 0 : $due,
            'payment_method' => $paid ? [PaymentMethod::Cash, PaymentMethod::Cash, PaymentMethod::BankTransfer, PaymentMethod::EWallet][mt_rand(0, 3)] : null,
            'paid_at' => $paid ? $at : null, 'issued_by' => $this->reception->id, 'created_at' => $at, 'updated_at' => $at,
        ]);
    }
}
