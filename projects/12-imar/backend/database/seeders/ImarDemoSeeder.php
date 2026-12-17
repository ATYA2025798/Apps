<?php

namespace Database\Seeders;

use App\Actions\Appeals\RespondToAppeal;
use App\Actions\Appeals\SubmitAppeal;
use App\Actions\Assessments\ReviewAssessment;
use App\Actions\Cases\AdvanceCase;
use App\Actions\Cases\AllocateFunds;
use App\Actions\Duplicates\ResolveDuplicate;
use App\Actions\Field\SubmitAssessment;
use App\Actions\Field\UpsertBuilding;
use App\Enums\AppealStatus;
use App\Enums\AssessmentStatus;
use App\Enums\BuildingType;
use App\Enums\CaseStage;
use App\Enums\DamageElement;
use App\Enums\DamageLevel;
use App\Enums\PartnerType;
use App\Enums\Role;
use App\Enums\Vulnerability;
use App\Models\Appeal;
use App\Models\Area;
use App\Models\Assessment;
use App\Models\BoqItem;
use App\Models\Building;
use App\Models\CaseFile;
use App\Models\DuplicateFlag;
use App\Models\HousingUnit;
use App\Models\Partner;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Support\ArabicNames;
use Database\Support\BoqCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Spec §7 demo data — 100 % fictional: 3 fictional governorates, 12 neighbourhoods, 400 buildings inside
 * fictional rectangles, 1,200 units with assessments in every status, 20 duplicate flags, 60 BOQ items,
 * 4 partners, cases in every stage and 15 appeals. Everything is produced through the real domain actions,
 * so costs, timelines, versions and flags are consistent with the business rules.
 *
 * `IMAR_SEED_SCALE` (0 < scale ≤ 1) shrinks the volumes (used by the seeder smoke test).
 */
class ImarDemoSeeder extends Seeder
{
    public const GOVERNORATES = [
        ['محافظة الساحل', 'SAH', 31.520, 34.440, ['حي الياسمين', 'حي المنارة', 'حي الصيادين', 'حي الكرمة']],
        ['محافظة الوادي', 'WAD', 31.440, 34.380, ['حي الزيتونة', 'حي العين', 'حي السنابل', 'حي البيدر']],
        ['محافظة التلال', 'TAL', 31.360, 34.320, ['حي الربوة', 'حي النخيل', 'حي القلعة', 'حي الرمان']],
    ];

    private float $scale = 1.0;

    private int $ownerSeq = 0;

    /** @var array<int, User> area_id => engineer */
    private array $engineerOf = [];

    /** @var array<int, User> area_id => reviewer */
    private array $reviewerOf = [];

    private User $admin;

    /** @var list<array{0: Partner, 1: User}> */
    private array $partners = [];

    public function run(): void
    {
        mt_srand(1212);
        $this->scale = max(0.01, min(1.0, (float) env('IMAR_SEED_SCALE', 1)));
        $realNow = CarbonImmutable::now();
        $start = $realNow->subDays(180)->setTime(8, 0);
        Date::setTestNow($start->subDays(5));

        $this->seedCatalogue();
        $areas = $this->seedAreasAndUsers();

        // ---- Buildings (400) and units (1,200), surveyed over ~5 months ----
        $buildingTarget = max(12, (int) round(400 * $this->scale));
        $unitTarget = max(36, (int) round(1200 * $this->scale));
        $both = 3;                                                  // same owner ID *and* nearby
        $dupDistance = max($both + 1, (int) round(13 * $this->scale)); // 10 distance-only + 3 both
        $dupOwner = max($both + 1, (int) round(10 * $this->scale));    // 7 owner-only + 3 both
        $baseBuildings = $buildingTarget - $dupDistance;

        $buildings = [];
        foreach ($areas as $ai => $area) {
            $count = intdiv($baseBuildings, count($areas)) + ($ai < $baseBuildings % count($areas) ? 1 : 0);
            for ($k = 0; $k < $count; $k++) {
                $buildings[] = $this->makeBuilding($area, $k);
            }
        }

        // Unit counts per building: 1–6, totalling the target (minus duplicate units added later).
        $unitsLeft = $unitTarget - $dupDistance - ($dupOwner - $both);
        $plan = [];
        foreach ($buildings as $i => $b) {
            $plan[$i] = 1;
        }
        $unitsLeft -= count($buildings);
        while ($unitsLeft > 0) {
            $i = mt_rand(0, count($buildings) - 1);
            if ($plan[$i] < min(6, $buildings[$i]->floors_count * 2)) {
                $plan[$i]++;
                $unitsLeft--;
            }
        }

        $total = array_sum($plan) + $dupDistance + $dupOwner - $both;
        $step = (150 * 24 * 60) / max(1, $total); // minutes between surveys
        $n = 0;
        $assessments = [];
        foreach ($buildings as $i => $b) {
            for ($u = 0; $u < $plan[$i]; $u++) {
                $at = $start->addMinutes((int) ($n++ * $step));
                $assessments[] = $this->survey($b, intdiv($u, 2), (string) ($u % 2 + 1), $at);
            }
        }

        // ---- Duplicates: nearby building with the same floor/number, and/or the same owner ID elsewhere ----
        $dupSources = [];
        for ($d = 0; $d < $dupDistance; $d++) {
            $src = $assessments[mt_rand(0, count($assessments) - 1)];
            $srcUnit = $src->unit()->with('building.area')->first();
            $bNear = $this->makeBuilding($srcUnit->building->area, 900 + $d, $srcUnit->building);
            $sameOwner = $d < $both ? $srcUnit->owner_national_id : null;
            $at = $start->addMinutes((int) ($n++ * $step));
            $dupSources[] = $this->survey($bNear, $srcUnit->floor, $srcUnit->unit_number, $at, $sameOwner, $srcUnit->owner_name);
        }
        for ($d = $both; $d < $dupOwner; $d++) {
            $src = $assessments[mt_rand(0, count($assessments) - 1)];
            $srcUnit = $src->unit;
            $other = $buildings[mt_rand(0, count($buildings) - 1)];
            if ($other->id === $srcUnit->building_id) {
                $other = $buildings[($i = array_search($other, $buildings, true)) === 0 ? 1 : $i - 1];
            }
            $at = $start->addMinutes((int) ($n++ * $step));
            $dupSources[] = $this->survey($other, 20 + $d, 'A', $at, $srcUnit->owner_national_id, $srcUnit->owner_name);
        }

        // ---- Reviews and stage progression ----
        $this->resolveSomeDuplicates();
        $this->reviewAndProgress(array_merge($assessments, $dupSources), $realNow);
        $this->seedAppeals($realNow);
        $this->demoOwnerAccess();

        Date::setTestNow();
    }

    private function seedCatalogue(): void
    {
        foreach (BoqCatalog::items() as [$code, $cat, $ar, $en, $unit, $price]) {
            BoqItem::query()->create([
                'code' => $code, 'category' => $cat, 'description_ar' => $ar, 'description_en' => $en,
                'unit' => $unit, 'unit_price' => $price, 'currency' => 'USD', 'is_active' => true,
            ]);
        }
    }

    /** @return list<Area> */
    private function seedAreasAndUsers(): array
    {
        $areas = [];
        foreach (self::GOVERNORATES as $g => [$gov, $prefix, $lat0, $lng0, $hoods]) {
            foreach ($hoods as $h => $hood) {
                $lat = $lat0 + intdiv($h, 2) * 0.008;
                $lng = $lng0 + ($h % 2) * 0.009;
                $areas[] = Area::query()->create([
                    'governorate' => $gov, 'name' => $hood, 'code' => $prefix.($h + 1),
                    'center_lat' => round($lat + 0.003, 6), 'center_lng' => round($lng + 0.0035, 6),
                    'polygon' => [[$lat, $lng], [$lat, $lng + 0.007], [$lat + 0.006, $lng + 0.007], [$lat + 0.006, $lng]],
                ]);
            }
        }

        // Partners: 2 donors, 2 implementers — each with a portal user (the first is the demo partner login).
        $partnerDefs = [
            ['مؤسسة البيت الآمن للإعمار (وهمية)', PartnerType::Implementer],
            ['صندوق الأمل للإسكان (وهمي)', PartnerType::Donor],
            ['شركة اللبنة للمقاولات (وهمية)', PartnerType::Implementer],
            ['جمعية سقف لكل أسرة (وهمية)', PartnerType::Donor],
        ];
        foreach ($partnerDefs as $i => [$name, $type]) {
            $p = Partner::query()->create([
                'name' => $name, 'type' => $type, 'contact_name' => ArabicNames::person('male'),
                'contact_phone' => '0599'.str_pad((string) (100000 + $i), 6, '0', STR_PAD_LEFT), 'email' => 'partner'.($i + 1).'@imar.test',
            ]);
            $this->partners[] = [$p, null];
        }

        $password = Hash::make(DemoUsersSeeder::PASSWORD);
        $users = [];
        foreach (DemoUsersSeeder::USERS as [$phone, $name, $email, $role]) {
            $users[$role->value] = User::query()->create([
                'name' => $name, 'phone' => $phone, 'email' => $email, 'password' => $password, 'is_active' => true,
                'partner_id' => $role === Role::Partner ? $this->partners[0][0]->id : null,
            ])->assignRole($role->value);
        }
        $this->admin = $users['admin'];
        $this->partners[0][1] = $users['partner'];
        for ($i = 1; $i < 4; $i++) {
            $this->partners[$i][1] = User::query()->create([
                'name' => ArabicNames::person(), 'phone' => '059100000'.$i, 'password' => $password, 'partner_id' => $this->partners[$i][0]->id,
            ])->assignRole(Role::Partner->value);
        }

        // Reviewers: one per governorate (the demo reviewer covers the first).
        $reviewers = [$users['reviewer']];
        for ($i = 1; $i < 3; $i++) {
            $reviewers[] = User::query()->create(['name' => ArabicNames::person(), 'phone' => '059200000'.$i, 'password' => $password])
                ->assignRole(Role::Reviewer->value);
        }
        // Engineers: 6, two neighbourhoods each (the demo engineer covers the first two).
        $engineers = [$users['engineer']];
        for ($i = 1; $i < 6; $i++) {
            $engineers[] = User::query()->create(['name' => 'م. '.ArabicNames::person(), 'phone' => '059300000'.$i, 'password' => $password])
                ->assignRole(Role::Engineer->value);
        }
        foreach ($areas as $i => $area) {
            $eng = $engineers[intdiv($i, 2)];
            $rev = $reviewers[intdiv($i, 4)];
            $area->users()->attach([$eng->id, $rev->id]);
            $this->engineerOf[$area->id] = $eng;
            $this->reviewerOf[$area->id] = $rev;
        }
        foreach (array_merge($engineers, $reviewers) as $u) {
            $u->forgetAreaIds();
        }

        return $areas;
    }

    /** Buildings on a jittered grid inside the area (≥ 50 m apart), or 5–10 m from `$near` for duplicates. */
    private function makeBuilding(Area $area, int $k, ?Building $near = null): Building
    {
        if ($near) {
            $lat = $near->lat + (mt_rand(4, 7) / 100000) * (mt_rand(0, 1) ? 1 : -1);
            $lng = $near->lng + (mt_rand(3, 6) / 100000) * (mt_rand(0, 1) ? 1 : -1);
        } else {
            [$lat0, $lng0] = $area->polygon[0];
            $lat = $lat0 + 0.0004 + intdiv($k % 36, 6) * 0.00095 + mt_rand(-15, 15) / 100000;
            $lng = $lng0 + 0.0004 + ($k % 6) * 0.00110 + mt_rand(-15, 15) / 100000;
        }
        $landmarks = ['قرب المسجد الكبير', 'مقابل المدرسة الابتدائية', 'خلف السوق الشعبي', 'قرب دوار البلدية', 'بجانب المخبز', 'قرب العيادة', 'على الشارع العام', 'قرب الملعب'];
        $floors = [1, 2, 2, 3, 3, 4, 5, 6][mt_rand(0, 7)];

        return app(UpsertBuilding::class)->handle([
            'client_uuid' => (string) Str::uuid(),
            'area_id' => $area->id,
            'lat' => round($lat, 7),
            'lng' => round($lng, 7),
            'landmark' => $landmarks[mt_rand(0, count($landmarks) - 1)],
            'floors_count' => $floors,
            'type' => mt_rand(1, 10) <= 8 ? BuildingType::Residential->value : BuildingType::Mixed->value,
            'structural_damage' => DamageLevel::cases()[mt_rand(0, 3)]->value,
        ], $this->engineerOf[$area->id])['building'];
    }

    private function survey(Building $b, int $floor, string $number, CarbonImmutable $at, ?string $ownerId = null, ?string $ownerName = null): Assessment
    {
        Date::setTestNow($at);
        $r = mt_rand(1, 100);
        $level = match (true) {
            $r <= 35 => DamageLevel::Total, $r <= 60 => DamageLevel::Severe, $r <= 85 => DamageLevel::Partial,
            $r <= 95 => DamageLevel::Minor, default => DamageLevel::None,
        };
        $area = [65, 80, 95, 110, 120, 140, 160][mt_rand(0, 6)];
        $items = array_map(fn ($t) => [
            'code' => $t[0], 'quantity' => max(1, round(str_starts_with($t[0], 'DW-0') && $t[1] >= 1 ? $t[1] : $t[1] * $area, 2)),
        ], BoqCatalog::template($level->value));
        $elements = [];
        foreach (DamageElement::cases() as $el) {
            $elements[$el->value] = $level === DamageLevel::None ? DamageLevel::None->value : DamageLevel::cases()[min(4, max(0, array_search($level, DamageLevel::cases(), true) + mt_rand(-1, 1)))]->value;
        }
        $vul = [];
        foreach (Vulnerability::cases() as $v) {
            if (mt_rand(1, 100) <= 12) {
                $vul[] = $v->value;
            }
        }
        $gender = mt_rand(1, 100) <= 70 ? 'male' : 'female';
        $habitable = in_array($level, [DamageLevel::Minor, DamageLevel::None], true) || ($level === DamageLevel::Partial && mt_rand(0, 1));
        $occupied = $habitable ? mt_rand(1, 100) <= 85 : mt_rand(1, 100) <= ($level === DamageLevel::Total ? 4 : 30);

        return app(SubmitAssessment::class)->handle([
            'client_uuid' => (string) Str::uuid(),
            'damage_level' => $level->value,
            'habitable' => $habitable,
            'occupied' => $occupied,
            'damage_items' => $elements,
            'notes' => $level === DamageLevel::Total ? 'الوحدة مهدمة بالكامل، الركام يغطي المدخل.' : 'تم الحصر بحضور المالك.',
            'gps' => ['lat' => $b->lat + mt_rand(-5, 5) / 1000000, 'lng' => $b->lng + mt_rand(-5, 5) / 1000000, 'accuracy' => mt_rand(3, 15)],
            'captured_at' => $at->toIso8601String(),
            'unit' => [
                'client_uuid' => (string) Str::uuid(),
                'building_id' => $b->id,
                'floor' => $floor,
                'unit_number' => $number,
                'area_m2' => $area,
                'rooms' => intdiv($area, 30) + 1,
                'owner_name' => $ownerName ?? ArabicNames::full($gender),
                // Clearly fictional IDs: "00" + a 7-digit sequence (real IDs never start with 00).
                'owner_national_id' => $ownerId ?? '00'.str_pad((string) ++$this->ownerSeq, 7, '0', STR_PAD_LEFT),
                'owner_phone' => mt_rand(1, 100) <= 85 ? '059'.mt_rand(1000000, 9999999) : null,
                'household_size' => mt_rand(2, 11),
                'vulnerabilities' => $vul,
            ],
            'items' => $items,
        ], $this->engineerOf[$b->area_id])['assessment'];
    }

    /** Of 20 flags: 4 merged, 4 dismissed, the rest stay open (and block approval). */
    private function resolveSomeDuplicates(): void
    {
        $flags = DuplicateFlag::query()->orderBy('id')->get();
        foreach ($flags as $i => $flag) {
            $rev = $this->reviewerOf[$flag->unitA->building->area_id];
            if ($i % 5 === 1) {
                app(ResolveDuplicate::class)->merge($flag, $flag->unit_a_id, $this->admin, 'نفس الشقة، حُصرت مرتين من فريقين.');
            } elseif ($i % 5 === 3) {
                app(ResolveDuplicate::class)->dismiss($flag, $this->admin, 'وحدتان مختلفتان بعد مراجعة الصور.');
            }
            unset($rev);
        }
    }

    /** @param list<Assessment> $assessments */
    private function reviewAndProgress(array $assessments, CarbonImmutable $realNow): void
    {
        $review = app(ReviewAssessment::class);
        $advance = app(AdvanceCase::class);
        $allocate = app(AllocateFunds::class);

        foreach ($assessments as $a) {
            $a = $a->fresh();
            if (! $a || ! $a->unit) {
                continue; // merged away
            }
            $areaId = $a->unit->building->area_id;
            $reviewer = $this->reviewerOf[$areaId];
            $t = CarbonImmutable::parse($a->captured_at)->addDays(mt_rand(1, 4))->setTime(mt_rand(8, 15), mt_rand(0, 59));
            $tick = function () use (&$t, $realNow) {
                $t = $t->addDays(mt_rand(2, 9));
                Date::setTestNow($t->min($realNow->subHour()));
            };
            Date::setTestNow($t->min($realNow->subHour()));

            if ($a->unit->hasOpenDuplicateFlag()) {
                continue; // stays "awaiting review" until the flag is resolved
            }
            $r = mt_rand(1, 100);
            if ($r <= 15) {
                continue; // submitted, awaiting review
            }
            if ($r <= 22) {
                $a = $review->return($a, $reviewer, 'الصور لا تُظهر السقف، والمساحة تبدو أكبر من المسجلة. أعد القياس وأرفق صورة للسقف.');
                if ($r <= 18) {
                    continue; // still with the engineer
                }
                // Corrected and re-sent: version 2, approved below.
                $tick();
                $a = app(SubmitAssessment::class)->handle([
                    'client_uuid' => $a->client_uuid, 'version' => $a->version, 'damage_level' => $a->damage_level->value,
                    'habitable' => $a->habitable, 'occupied' => $a->occupied, 'damage_items' => $a->damage_items,
                    'notes' => $a->notes.' (أُعيد القياس وأضيفت صورة السقف)', 'captured_at' => now()->toIso8601String(),
                    'unit' => ['building_id' => $a->unit->building_id, 'floor' => $a->unit->floor, 'unit_number' => $a->unit->unit_number,
                        'area_m2' => max(40, $a->unit->area_m2 - 10), 'owner_name' => $a->unit->owner_name, 'household_size' => $a->unit->household_size],
                    'items' => $a->items->map(fn ($i) => ['boq_item_id' => $i->boq_item_id, 'quantity' => $i->quantity])->all(),
                ], $a->engineer)['assessment'];
                $tick();
            }
            if ($r > 22 && $r <= 24) {
                $review->reject($a, $reviewer, 'المبنى تجاري بالكامل وليس وحدة سكنية.');

                continue;
            }

            $review->approve($a, $reviewer);
            $case = $a->unit->case()->first();
            if ($a->damage_level === DamageLevel::None) {
                continue; // nothing to fund
            }
            $s = mt_rand(1, 100);
            $target = match (true) {
                $s <= 20 => CaseStage::Verified, $s <= 35 => CaseStage::Approved, $s <= 50 => CaseStage::Funded,
                $s <= 70 => CaseStage::InProgress, $s <= 90 => CaseStage::HandedOver, default => CaseStage::Closed,
            };
            if ($target === CaseStage::Verified) {
                continue;
            }
            $tick();
            $advance->handle($case, CaseStage::Approved, $reviewer, 'مطابق لمعايير الأهلية.');
            if ($target === CaseStage::Approved) {
                continue;
            }
            [$partner, $partnerUser] = $this->partners[mt_rand(0, 3)];
            $tick();
            $amount = (int) (ceil($case->fresh()->estimated_cost / 10000) * 10000);
            $allocate->handle($case->fresh(), $partner, max(10000, $amount), $this->admin);
            foreach ([CaseStage::InProgress, CaseStage::HandedOver] as $stage) {
                if ($target->position() < $stage->position()) {
                    continue 2;
                }
                $tick();
                $advance->handle($case->fresh(), $stage, $partnerUser, $stage === CaseStage::InProgress ? 'بدأ المقاول الأعمال.' : 'سُلّمت الوحدة للمالك بمحضر استلام.');
            }
            if ($target === CaseStage::Closed) {
                $tick();
                $advance->handle($case->fresh(), CaseStage::Closed, $this->admin, 'انتهت فترة الضمان دون ملاحظات.');
            }
        }
    }

    private function seedAppeals(CarbonImmutable $realNow): void
    {
        $count = max(3, (int) round(15 * $this->scale));
        $cases = CaseFile::query()->orderBy('id')->get()->shuffle(77)->take($count)->values();
        $texts = [
            'درجة الضرر المسجلة جزئي لكن الجدار الخارجي منهار بالكامل، أرجو إعادة الكشف.',
            'المساحة المسجلة أقل من مساحة الشقة الفعلية حسب عقد الملكية.',
            'لم يُذكر أن أحد أفراد الأسرة من ذوي الإعاقة ويحتاج تعديلات في الحمام.',
            'تأخر بدء الأعمال منذ أكثر من شهر بعد التمويل.',
            'الأعمال المنفذة لا تشمل تمديدات المياه المتفق عليها.',
        ];
        foreach ($cases as $i => $case) {
            Date::setTestNow(CarbonImmutable::parse($case->stage_changed_at ?? $case->created_at)->addDays(2)->min($realNow->subHour()));
            $appeal = app(SubmitAppeal::class)->handle($case, $texts[$i % count($texts)], [], (string) Str::uuid());
            if ($i % 15 < 8) {
                Date::setTestNow(Carbon::now()->addDays(3)->min($realNow->subMinutes(30)));
                $reviewer = $this->reviewerOf[$case->unit->building->area_id];
                $accept = $i % 2 === 0;
                app(RespondToAppeal::class)->handle($appeal, $accept ? AppealStatus::Accepted : AppealStatus::Rejected,
                    $accept ? 'قُبل الاعتراض، سيزورك مهندس لإعادة الكشف خلال أسبوع.' : 'بعد مراجعة الصور والقياسات، البيانات المسجلة صحيحة.', $reviewer);
            }
        }
    }

    /** Three demo owner files (different stages) open with the documented access code. */
    private function demoOwnerAccess(): void
    {
        foreach ([CaseStage::InProgress, CaseStage::Surveyed, CaseStage::HandedOver] as $stage) {
            $case = CaseFile::query()->where('stage', $stage->value)->orderBy('id')->first();
            if ($case) {
                $case->update(['owner_access_code' => DemoUsersSeeder::OWNER_CODE]);
                $this->command?->info('Owner demo: '.$case->file_number.' / '.DemoUsersSeeder::OWNER_CODE.' ('.$stage->value.')');
            }
        }
        $this->command?->info(sprintf('Seeded: %d buildings, %d units, %d assessments (%d awaiting review), %d cases, %d duplicate flags (%d open), %d appeals.',
            Building::query()->count(), HousingUnit::withTrashed()->count(), Assessment::withTrashed()->count(),
            Assessment::query()->where('status', AssessmentStatus::Submitted->value)->count(), CaseFile::withTrashed()->count(),
            DuplicateFlag::query()->count(), DuplicateFlag::query()->open()->count(), Appeal::query()->count()));
    }
}
