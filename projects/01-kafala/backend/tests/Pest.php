<?php

use App\Actions\Deliveries\AttachVideo;
use App\Actions\Deliveries\OpenDeliverySession;
use App\Actions\Deliveries\RecordDelivery;
use App\Actions\Payments\RecordPayment;
use App\Actions\Sponsorships\CreateSponsorship;
use App\Enums\Role;
use App\Models\Delivery;
use App\Models\ExchangeRate;
use App\Models\Orphan;
use App\Models\Payment;
use App\Models\Sponsor;
use App\Models\Sponsorship;
use App\Models\User;
use App\Models\Video;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(function () {
        $this->seed(RolesSeeder::class);
        Storage::fake('local');
    })
    ->in('Feature', 'Unit');

function userWithRole(Role $role, array $attrs = []): User
{
    return User::factory()->create($attrs)->assignRole($role->value);
}

function admin(): User
{
    return userWithRole(Role::Admin);
}

function officer(): User
{
    return userWithRole(Role::Officer);
}

function agent(): User
{
    return userWithRole(Role::Agent);
}

/**
 * A complete, consistent fixture: agent → orphan (reviewed) → sponsor (with app login) → sponsorship → USD rate → payment.
 *
 * @return array{agent: User, sponsorUser: User, sponsor: Sponsor, orphan: Orphan, sponsorship: Sponsorship, payment: Payment, month: string}
 */
function kafalaScenario(array $orphanAttrs = []): array
{
    $agent = agent();
    $sponsorUser = userWithRole(Role::Sponsor);
    $sponsor = Sponsor::factory()->create(['user_id' => $sponsorUser->id, 'preferred_currency' => 'USD']);
    $orphan = Orphan::factory()->create(['agent_id' => $agent->id] + $orphanAttrs);
    if (! ExchangeRate::query()->where('from_currency', 'USD')->exists()) {
        ExchangeRate::factory()->create(['from_currency' => 'USD', 'rate' => '3.700000', 'date' => now()->subYear()->toDateString()]);
    }
    $month = now('Asia/Gaza')->format('Y-m');
    $sponsorship = app(CreateSponsorship::class)->handle([
        'orphan_id' => $orphan->id, 'sponsor_id' => $sponsor->id, 'amount_minor' => 5000, 'currency' => 'USD',
        'frequency' => 'monthly', 'start_date' => now()->subMonths(3)->startOfMonth()->toDateString(),
    ]);
    $payment = app(RecordPayment::class)->handle([
        'sponsorship_id' => $sponsorship->id, 'amount_minor' => 5000, 'currency' => 'USD',
        'period_month' => $month, 'paid_at' => now()->toDateString(), 'method' => 'bank_transfer',
    ]);

    return compact('agent', 'sponsorUser', 'sponsor', 'orphan', 'sponsorship', 'payment', 'month');
}

function signaturePng(): string
{
    return base64_encode(base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
}

/** Records a delivery for the scenario's payment through the API-level action, optionally with an uploaded video. */
function recordDelivery(array $s, bool $withVideo = true): Delivery
{
    $session = app(OpenDeliverySession::class)->handle($s['agent'], [
        'client_uuid' => (string) Str::uuid(), 'date' => now()->toDateString(), 'region' => 'غزة',
    ]);
    $delivery = app(RecordDelivery::class)->handle($s['agent'], [
        'client_uuid' => (string) Str::uuid(), 'session_uuid' => $session->client_uuid,
        'payment_id' => $s['payment']->id, 'delivered_at' => now()->toDateTimeString(), 'signature_png' => signaturePng(),
    ]);
    if ($withVideo) {
        $video = Video::create([
            'upload_id' => (string) Str::uuid(), 'uploaded_by' => $s['agent']->id,
            'upload_length' => 10, 'upload_offset' => 10, 'path' => 'videos/test.mp4', 'mime' => 'video/mp4',
            'processing_status' => 'ready',
        ]);
        Storage::disk('local')->put('videos/test.mp4', '0123456789');
        app(AttachVideo::class)->handle($s['agent'], $delivery, $video->upload_id);
    }

    return $delivery->refresh();
}
