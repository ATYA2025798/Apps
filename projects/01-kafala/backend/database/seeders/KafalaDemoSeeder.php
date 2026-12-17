<?php

namespace Database\Seeders;

use App\Actions\Deliveries\ReviewDelivery;
use App\Actions\Payments\RecordPayment;
use App\Actions\Sharing\RecordShareView;
use App\Actions\Sponsorships\ChangeSponsorshipStatus;
use App\Actions\Sponsorships\CreateSponsorship;
use App\Enums\Currency;
use App\Enums\DeliveryStatus;
use App\Enums\Frequency;
use App\Enums\OrphanStatus;
use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Enums\SessionStatus;
use App\Enums\SponsorshipStatus;
use App\Enums\VideoStatus;
use App\Models\Delivery;
use App\Models\DeliverySession;
use App\Models\ExchangeRate;
use App\Models\Guardian;
use App\Models\Orphan;
use App\Models\OrphanUpdate;
use App\Models\Payment;
use App\Models\Sponsor;
use App\Models\Sponsorship;
use App\Models\User;
use App\Models\Video;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Spec §7: 30 orphans, 20 guardians, 15 sponsors, 25 sponsorships (3 shared → 6 records),
 * 3 months of payments, deliveries in every status, generated sample video. 100% fictional.
 */
class KafalaDemoSeeder extends Seeder
{
    public function run(): void
    {
        mt_srand(2026);
        $officer = User::role(Role::Officer->value)->firstOrFail();
        $agents = User::role(Role::Agent->value)->orderBy('id')->get();
        $months = collect([2, 1, 0])->map(fn ($i) => now('Asia/Gaza')->startOfMonth()->subMonths($i)->format('Y-m'));

        $this->exchangeRates();

        $guardians = Guardian::factory()->count(20)->create();
        $orphans = collect();
        for ($i = 0; $i < 30; $i++) {
            $orphans->push(Orphan::factory()->create([
                'guardian_id' => $guardians[$i % 20]->id,
                'agent_id' => $agents[$i % 3 === 2 ? 1 : 0]->id,
            ]));
        }
        // 2 orphans awaiting document review, 1 suspended, 1 graduated
        $orphans[29]->update(['documents_reviewed_at' => null]);
        $orphans[28]->update(['documents_reviewed_at' => null]);
        $orphans[27]->update(['status' => OrphanStatus::Suspended]);
        $orphans[26]->update(['status' => OrphanStatus::Graduated]);

        $sponsors = Sponsor::factory()->count(15)->create();
        $demoSponsorUser = User::where('phone', '0590000004')->first();
        $sponsors[0]->update(['user_id' => $demoSponsorUser?->id, 'name' => 'كافل تجريبي', 'country' => 'SA', 'preferred_currency' => Currency::USD]);

        $sponsorships = $this->sponsorships($orphans, $sponsors, $months->first());
        $this->payments($sponsorships, $months, $officer);
        $this->deliveries($agents, $months, $officer);
        $this->updates($orphans->take(22), $agents);
    }

    private function exchangeRates(): void
    {
        $start = now()->subMonths(4)->startOfMonth();
        for ($d = $start->copy(); $d->lte(now()); $d->addWeek()) {
            $usd = 3.55 + (mt_rand(0, 300) / 1000);
            ExchangeRate::query()->updateOrCreate(['from_currency' => 'USD', 'to_currency' => 'ILS', 'date' => $d->toDateString()], ['rate' => number_format($usd, 6, '.', '')]);
            ExchangeRate::query()->updateOrCreate(['from_currency' => 'JOD', 'to_currency' => 'ILS', 'date' => $d->toDateString()], ['rate' => number_format($usd / 0.709, 6, '.', '')]);
        }
    }

    /** @return Collection<int, Sponsorship> */
    private function sponsorships(Collection $orphans, Collection $sponsors, string $firstMonth): Collection
    {
        $create = app(CreateSponsorship::class);
        $out = collect();
        $start = $firstMonth.'-01';
        // 19 orphans with a single sponsor
        for ($i = 0; $i < 19; $i++) {
            $sponsor = $sponsors[$i % 15];
            $currency = $sponsor->preferred_currency;
            $out->push($create->handle([
                'orphan_id' => $orphans[$i]->id,
                'sponsor_id' => $sponsor->id,
                'amount_minor' => match ($currency) {
                    Currency::JOD => 35_000,
                    Currency::ILS => 18_000,
                    default => [5000, 5000, 7500, 10000][$i % 4],
                },
                'currency' => $currency->value,
                'frequency' => $i === 5 || $i === 11 ? Frequency::Quarterly->value : Frequency::Monthly->value,
                'start_date' => $start,
            ]));
        }
        // 3 shared sponsorships (2 sponsors × 50%) → 6 records, total 25
        for ($i = 19; $i < 22; $i++) {
            foreach ([0, 1] as $k) {
                $out->push($create->handle([
                    'orphan_id' => $orphans[$i]->id,
                    'sponsor_id' => $sponsors[($i + $k * 5) % 15]->id,
                    'amount_minor' => 2500,
                    'currency' => Currency::USD->value,
                    'frequency' => Frequency::Monthly->value,
                    'start_date' => $start,
                    'share_percent' => 50,
                ]));
            }
        }
        // one paused sponsorship to show the status
        app(ChangeSponsorshipStatus::class)->handle($out[18], SponsorshipStatus::Paused);

        return $out;
    }

    private function payments(Collection $sponsorships, Collection $months, User $officer): void
    {
        $record = app(RecordPayment::class);
        foreach ($sponsorships as $idx => $s) {
            foreach ($months as $mi => $month) {
                if ($s->frequency === Frequency::Quarterly && $mi > 0) {
                    continue;
                }
                if ($s->status === SponsorshipStatus::Paused && $mi === 2) {
                    continue;
                }
                // 3 sponsors haven't paid the current month yet
                if ($mi === 2 && in_array($idx, [3, 9, 14], true)) {
                    continue;
                }
                $record->handle([
                    'sponsorship_id' => $s->id,
                    'amount_minor' => $s->amount_minor,
                    'currency' => $s->currency->value,
                    'period_month' => $month,
                    'paid_at' => $month.'-0'.(1 + $idx % 5),
                    'method' => collect(PaymentMethod::cases())->random()->value,
                    'reference' => 'TRX-'.strtoupper(Str::random(8)),
                ], $officer);
            }
        }
    }

    private function deliveries(Collection $agents, Collection $months, User $officer): void
    {
        $samplePath = $this->sampleVideo();
        $review = app(ReviewDelivery::class);
        $viewer = app(RecordShareView::class);
        $signature = $this->signaturePng();

        foreach ($months as $mi => $month) {
            foreach ($agents as $agent) {
                $payments = Payment::query()->where('period_month', $month)
                    ->whereHas('sponsorship.orphan', fn ($q) => $q->where('agent_id', $agent->id))
                    ->orderBy('id')->get();
                if ($payments->isEmpty()) {
                    continue;
                }
                $session = DeliverySession::create([
                    'client_uuid' => (string) Str::uuid(),
                    'agent_id' => $agent->id,
                    'date' => $month.'-15',
                    'region' => $payments->first()->sponsorship->orphan->guardian->region,
                    'status' => SessionStatus::Open,
                ]);

                foreach ($payments as $pi => $payment) {
                    // current month: only part of the deliveries are done so far
                    if ($mi === 2 && $pi % 2 === 1) {
                        continue;
                    }
                    $sigPath = 'signatures/'.Str::uuid().'.png';
                    Storage::disk('local')->put($sigPath, $signature);
                    $delivery = Delivery::create([
                        'client_uuid' => (string) Str::uuid(),
                        'session_id' => $session->id,
                        'sponsorship_id' => $payment->sponsorship_id,
                        'payment_id' => $payment->id,
                        'period_month' => $month,
                        'amount_ils_minor' => $payment->amount_ils_minor,
                        'signature_path' => $sigPath,
                        'delivered_at' => $month.'-15 10:00:00',
                        'status' => DeliveryStatus::PendingUpload,
                    ]);

                    $state = match (true) {
                        $mi === 2 && $pi % 4 === 0 => 'pending',
                        $mi === 2 => 'uploaded',
                        $mi === 1 && $pi === 2 => 'rejected',
                        $mi === 1 && $pi % 3 === 1 => 'uploaded',
                        default => 'approved',
                    };
                    if ($state === 'pending') {
                        continue;
                    }
                    $video = Video::create([
                        'upload_id' => (string) Str::uuid(),
                        'uploaded_by' => $agent->id,
                        'upload_length' => $samplePath ? Storage::disk('local')->size($samplePath) : 0,
                        'upload_offset' => $samplePath ? Storage::disk('local')->size($samplePath) : 0,
                        'original_name' => 'delivery.mp4',
                        'mime' => 'video/mp4',
                        'path' => $samplePath,
                        'duration_seconds' => 6,
                        'size_bytes' => $samplePath ? Storage::disk('local')->size($samplePath) : 0,
                        'processing_status' => VideoStatus::Ready,
                    ]);
                    $delivery->update(['video_id' => $video->id, 'status' => DeliveryStatus::Uploaded]);

                    if ($state === 'approved') {
                        $review->approve($delivery, $officer);
                        // most sponsors watched older videos
                        if ($mi === 0 || $pi % 3 !== 0) {
                            $viewer->handle($delivery->refresh()->shareLink);
                        }
                    } elseif ($state === 'rejected') {
                        $review->reject($delivery, $officer, 'الفيديو لا يظهر فيه تسليم المبلغ بوضوح، يرجى إعادة التصوير.');
                    }
                }
                if ($mi < 2) {
                    $session->refresh();
                    if ($session->status === SessionStatus::Open) {
                        $session->update(['status' => SessionStatus::Submitted]);
                    }
                }
            }
        }
    }

    private function updates(Collection $orphans, Collection $agents): void
    {
        foreach ($orphans as $i => $orphan) {
            OrphanUpdate::factory()->count(1 + $i % 3)->create([
                'orphan_id' => $orphan->id,
                'author_id' => $orphan->agent_id ?? $agents->first()->id,
                'created_at' => now()->subDays(mt_rand(1, 80)),
            ]);
        }
    }

    /** A hand-drawn-looking squiggle (GD) standing in for a guardian's signature. */
    private function signaturePng(): string
    {
        $img = imagecreatetruecolor(360, 140);
        imagefill($img, 0, 0, imagecolorallocate($img, 255, 255, 255));
        $ink = imagecolorallocate($img, 20, 40, 90);
        imagesetthickness($img, 3);
        $prev = null;
        for ($x = 20; $x <= 340; $x += 4) {
            $y = (int) (70 + 30 * sin($x / 18) * cos($x / 53));
            if ($prev) {
                imageline($img, $prev[0], $prev[1], $x, $y, $ink);
            }
            $prev = [$x, $y];
        }
        ob_start();
        imagepng($img);

        return (string) ob_get_clean();
    }

    /** Generates a 6s 360p sample clip with ffmpeg (testsrc) once; returns null if ffmpeg is missing. */
    private function sampleVideo(): ?string
    {
        $path = 'videos/sample-delivery.mp4';
        if (Storage::disk('local')->exists($path)) {
            return $path;
        }
        Storage::disk('local')->makeDirectory('videos');
        $abs = Storage::disk('local')->path($path);
        $cmd = sprintf(
            'ffmpeg -y -loglevel error -f lavfi -i testsrc=duration=6:size=640x360:rate=24 -f lavfi -i sine=frequency=440:duration=6 -c:v libx264 -pix_fmt yuv420p -preset veryfast -c:a aac -shortest %s 2>&1',
            escapeshellarg($abs)
        );
        @exec($cmd, $out, $code);

        return $code === 0 && file_exists($abs) ? $path : null;
    }
}
