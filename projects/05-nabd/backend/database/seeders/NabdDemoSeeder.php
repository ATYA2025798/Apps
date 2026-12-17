<?php

namespace Database\Seeders;

use App\Actions\Requests\NotifyNextBatch;
use App\Domain\Compatibility\BloodCompatibility;
use App\Enums\BloodType;
use App\Enums\Component;
use App\Enums\Gender;
use App\Enums\RequestStatus;
use App\Enums\ResponseStatus;
use App\Enums\Role;
use App\Enums\Urgency;
use App\Models\BloodRequest;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\Hospital;
use App\Models\RequestResponse;
use App\Models\User;
use App\Support\Geo;
use Carbon\CarbonImmutable;
use Database\Support\ArabicNames;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Spec §7 demo data — 100% fictional: 5 hospitals (4 verified, 1 pending), 300 donors with a realistic
 * blood-type distribution and donation history, 40 requests in every status with responses and donations.
 *
 * Demo logins (password "password"; donors use OTP 123456):
 *   admin 0590000001 · hospital staff 0590000002 (verified) · staff of the unverified hospital 0590000006 · donor 0599000001
 */
class NabdDemoSeeder extends Seeder
{
    /** Approximate population distribution used for the seed (percent). */
    private const BLOOD_MIX = ['O+' => 32, 'A+' => 33, 'B+' => 15, 'AB+' => 7, 'O-' => 5, 'A-' => 5, 'B-' => 2, 'AB-' => 1];

    private const HOSPITALS = [
        ['مستشفى الأمل التجريبي', 'غزة', 'شارع الوحدة (عنوان تجريبي)', 31.520, 34.450, true],
        ['مجمع النور الطبي التجريبي', 'خانيونس', 'حي الأمل (عنوان تجريبي)', 31.345, 34.305, true],
        ['مستشفى الرحمة التجريبي', 'دير البلح', 'الشارع العام (عنوان تجريبي)', 31.418, 34.351, true],
        ['بنك دم السلام التجريبي', 'جباليا', 'شارع المدارس (عنوان تجريبي)', 31.531, 34.483, true],
        ['مستشفى الوفاء التجريبي', 'رفح', 'حي الجنينة (عنوان تجريبي)', 31.292, 34.248, false],
    ];

    public function run(): void
    {
        mt_srand(2026);
        fake()->seed(2026);
        $password = Hash::make('password');
        $now = CarbonImmutable::now();

        DB::transaction(function () use ($password, $now) {
            $admin = User::query()->create(['name' => 'مشرف نبض', 'phone' => '0590000001', 'password' => $password])->assignRole(Role::Admin->value);

            $hospitals = [];
            foreach (self::HOSPITALS as $i => [$name, $city, $address, $lat, $lng, $verified]) {
                $h = Hospital::query()->create([
                    'name' => $name, 'city' => $city, 'address' => $address,
                    'blood_bank_phone' => '08'.str_pad((string) (2800000 + $i * 1111), 7, '0', STR_PAD_LEFT),
                    'lat' => $lat, 'lng' => $lng,
                ]);
                if ($verified) {
                    $h->forceFill(['verified_at' => $now->subDays(60 - $i * 7), 'verified_by' => $admin->id])->save();
                }
                $hospitals[] = $h;
                User::query()->create([
                    'name' => ArabicNames::person(), 'phone' => '059000000'.($i + 2), 'password' => $password, 'hospital_id' => $h->id,
                ])->assignRole(Role::HospitalStaff->value);
            }
            $verified = array_values(array_filter($hospitals, fn (Hospital $h) => $h->isVerified()));
            $staffOf = fn (Hospital $h) => User::query()->where('hospital_id', $h->id)->first();

            // ---- 300 donors ----
            $cities = config('nabd.cities');
            $cityNames = array_keys(array_slice($cities, 0, 10, true)); // Gaza Strip cities for the demo
            $donors = [];
            for ($n = 1; $n <= 300; $n++) {
                $gender = mt_rand(0, 100) < 62 ? Gender::Male : Gender::Female;
                $city = $n === 1 ? 'غزة' : $cityNames[array_rand($cityNames)];
                [$clat, $clng] = $cities[$city];
                $hasLocation = $n === 1 || mt_rand(1, 100) <= 80;
                $user = User::query()->create([
                    'name' => $n === 1 ? 'سامي التجريبي' : ArabicNames::person($gender->value),
                    'phone' => $n === 1 ? '0599000001' : '0599'.str_pad((string) (100000 + $n * 37), 6, '0', STR_PAD_LEFT),
                    'password' => $password,
                ])->assignRole(Role::Donor->value);
                $donors[] = Donor::query()->create([
                    'user_id' => $user->id,
                    'name' => $user->name,
                    'phone' => $user->phone,
                    'gender' => $n === 1 ? Gender::Male : $gender,
                    'birth_year' => mt_rand(1968, 2007),
                    'blood_type' => $n === 1 ? BloodType::OPos : $this->bloodType(),
                    'city' => $city,
                    'lat' => $hasLocation ? Geo::approximate($clat + mt_rand(-40, 40) / 1000) : null,
                    'lng' => $hasLocation ? Geo::approximate($clng + mt_rand(-40, 40) / 1000) : null,
                    'available' => $n === 1 || mt_rand(1, 100) <= 85,
                    'notify_radius_km' => [10, 15, 15, 20, 30][mt_rand(0, 4)],
                    'created_at' => $now->subDays(mt_rand(10, 700)),
                ]);
            }

            // ---- donation history (walk-in donations confirmed by verified hospitals) ----
            foreach ($donors as $i => $donor) {
                if ($i === 0) {
                    // demo donor: two past donations, eligible again today
                    $this->donation($donor, $verified[0], Component::Whole, $now->subDays(70), $staffOf($verified[0]));
                    $this->donation($donor, $verified[1], Component::Whole, $now->subDays(220), $staffOf($verified[1]));

                    continue;
                }
                $count = [0, 0, 1, 1, 2, 3, 4][mt_rand(0, 6)];
                $day = $now->subDays(mt_rand(5, 120));
                for ($k = 0; $k < $count; $k++) {
                    $component = mt_rand(1, 100) <= 80 ? Component::Whole : (mt_rand(0, 1) ? Component::Platelets : Component::Plasma);
                    $hospital = $verified[array_rand($verified)];
                    $this->donation($donor, $hospital, $component, $day, $staffOf($hospital));
                    $day = $day->subDays(mt_rand(60, 200));
                }
            }

            // ---- 40 requests: 26 closed (fulfilled 16, expired 6, cancelled 4) + 14 open ----
            $plan = array_merge(array_fill(0, 16, 'fulfilled'), array_fill(0, 6, 'expired'), array_fill(0, 4, 'cancelled'));
            foreach ($plan as $k => $status) {
                $this->closedRequest($verified[$k % count($verified)], $status, $now->subDays(3 + $k * 4)->subHours(mt_rand(0, 12)), $donors, $staffOf);
            }
        });

        // open requests go through the real batch notifier (outside the transaction, like production)
        $verified = Hospital::query()->verified()->orderBy('id')->get()->all();
        $notify = app(NotifyNextBatch::class);
        for ($k = 0; $k < 14; $k++) {
            $hospital = $verified[$k % count($verified)];
            $request = BloodRequest::query()->create([
                'hospital_id' => $hospital->id,
                'created_by' => User::query()->where('hospital_id', $hospital->id)->value('id'),
                'blood_type' => $k === 0 ? BloodType::APos : $this->bloodType(),
                'component' => $k % 5 === 4 ? Component::Platelets : ($k % 7 === 6 ? Component::Plasma : Component::Whole),
                'units_needed' => mt_rand(1, 4),
                'urgency' => [Urgency::Critical, Urgency::Urgent, Urgency::Urgent, Urgency::Normal][$k % 4],
                'patient_initials' => $this->initials(),
                'department' => ['الطوارئ', 'الجراحة', 'الأطفال', 'الولادة', 'غسيل الكلى', 'العناية المركزة'][$k % 6],
                'expires_at' => now()->addHours(mt_rand(6, 48)),
                'status' => RequestStatus::Open,
                'created_at' => now()->subMinutes(mt_rand(5, 600)),
            ]);
            $notify->handle($request);
            // a few donors already answered
            $notified = $request->notifications()->with('donor')->get()->shuffle()->take(mt_rand(0, 4));
            foreach ($notified as $j => $n) {
                $status = [ResponseStatus::Accepted, ResponseStatus::Accepted, ResponseStatus::Arrived, ResponseStatus::Declined][$j % 4];
                $this->response($request, $n->donor, $status, now()->subMinutes(mt_rand(1, 120)));
            }
        }
    }

    private function bloodType(): BloodType
    {
        $roll = mt_rand(1, 100);
        foreach (self::BLOOD_MIX as $type => $pct) {
            $roll -= $pct;
            if ($roll <= 0) {
                return BloodType::from($type);
            }
        }

        return BloodType::OPos;
    }

    private function initials(): string
    {
        $letters = ['م', 'ع', 'س', 'ف', 'ر', 'ح', 'ي', 'ن', 'خ', 'ل'];

        return $letters[array_rand($letters)].'.'.$letters[array_rand($letters)];
    }

    private function donation(Donor $donor, Hospital $hospital, Component $component, CarbonImmutable $day, ?User $by, ?BloodRequest $request = null, ?RequestResponse $response = null): void
    {
        $d = new Donation([
            'donor_id' => $donor->id, 'hospital_id' => $hospital->id, 'blood_request_id' => $request?->id,
            'request_response_id' => $response?->id, 'donated_on' => $day->toDateString(), 'component' => $component,
        ]);
        $d->forceFill(['confirmed_at' => $day->setTime(12, 0), 'confirmed_by' => $by?->id, 'created_at' => $day, 'updated_at' => $day])->save();
        if (! $donor->last_donation_at || $donor->last_donation_at->toDateString() < $day->toDateString()) {
            $donor->forceFill(['last_donation_at' => $day->toDateString(), 'last_donation_component' => $component])->saveQuietly();
        }
    }

    private function response(BloodRequest $request, Donor $donor, ResponseStatus $status, CarbonImmutable|\DateTimeInterface $at): RequestResponse
    {
        $at = CarbonImmutable::instance($at);
        $r = new RequestResponse(['blood_request_id' => $request->id, 'donor_id' => $donor->id, 'status' => $status]);
        $r->forceFill([
            'accepted_at' => $status === ResponseStatus::Declined ? null : $at,
            'arrived_at' => in_array($status, [ResponseStatus::Arrived, ResponseStatus::Donated], true) ? $at->addMinutes(40) : null,
            'donated_at' => $status === ResponseStatus::Donated ? $at->addMinutes(70) : null,
            'no_show_at' => $status === ResponseStatus::NoShow ? $at->addHours(3) : null,
            'declined_at' => $status === ResponseStatus::Declined ? $at : null,
            'created_at' => $at, 'updated_at' => $at,
        ])->save();

        return $r;
    }

    /** @param list<Donor> $donors */
    private function closedRequest(Hospital $hospital, string $status, CarbonImmutable $createdAt, array $donors, callable $staffOf): void
    {
        $type = $this->bloodType();
        $units = mt_rand(1, 4);
        $request = BloodRequest::query()->create([
            'hospital_id' => $hospital->id,
            'created_by' => $staffOf($hospital)?->id,
            'blood_type' => $type,
            'component' => Component::Whole,
            'units_needed' => $units,
            'urgency' => [Urgency::Critical, Urgency::Urgent, Urgency::Normal][mt_rand(0, 2)],
            'patient_initials' => $this->initials(),
            'department' => ['الطوارئ', 'الجراحة', 'الأطفال', 'الولادة'][mt_rand(0, 3)],
            'expires_at' => $createdAt->addHours(24),
            'status' => RequestStatus::Open,
        ]);
        $request->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt, 'last_batch_no' => 1, 'last_batch_at' => $createdAt])->save();

        $compatible = array_values(array_filter($donors, fn (Donor $d) => BloodCompatibility::canDonate($d->blood_type, $type) && $d->id !== $donors[0]->id));
        shuffle($compatible);
        $received = 0;
        $minutes = mt_rand(45, 600); // time to fulfil
        $byStaff = $staffOf($hospital);

        $donorsForRequest = array_slice($compatible, 0, $units + 3);
        foreach ($donorsForRequest as $j => $donor) {
            $at = $createdAt->addMinutes(mt_rand(5, 40));
            if ($status === 'fulfilled' && $received < $units) {
                $resp = $this->response($request, $donor, ResponseStatus::Donated, $at);
                $this->donation($donor, $hospital, Component::Whole, $createdAt, $byStaff, $request, $resp);
                $received++;
            } elseif ($status === 'expired' && $j === 0 && $units > 1) {
                $resp = $this->response($request, $donor, ResponseStatus::Donated, $at);
                $this->donation($donor, $hospital, Component::Whole, $createdAt, $byStaff, $request, $resp);
                $received++;
            } else {
                $this->response($request, $donor, [ResponseStatus::Declined, ResponseStatus::NoShow, ResponseStatus::Accepted][$j % 3], $at)
                    ->forceFill(['released_at' => $createdAt->addMinutes($minutes)])->save();
            }
        }
        if ($status === 'expired') {
            $received = min($received, $units - 1);
        }

        $closedAt = match ($status) {
            'fulfilled' => $createdAt->addMinutes($minutes),
            'expired' => $createdAt->addHours(24),
            default => $createdAt->addMinutes(mt_rand(30, 300)),
        };
        $request->forceFill([
            'status' => RequestStatus::from($status),
            'units_received' => $status === 'fulfilled' ? $units : $received,
            'closed_at' => $closedAt,
            'fulfilled_at' => $status === 'fulfilled' ? $closedAt : null,
            'updated_at' => $closedAt,
        ])->save();
    }
}
