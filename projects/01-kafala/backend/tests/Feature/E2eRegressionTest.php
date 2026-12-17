<?php

/*
 * Regression tests for the bugs found in the end-to-end run of a full sponsorship cycle (docs/E2E_REPORT.ar.md).
 */

use App\Actions\Deliveries\RecordDelivery;
use App\Actions\Deliveries\ReviewDelivery;
use App\Actions\Payments\RecordPayment;
use App\Actions\Reports\GenerateQuarterlyReport;
use App\Actions\Sponsorships\CreateSponsorship;
use App\Enums\DeliveryStatus;
use App\Enums\Role;
use App\Enums\SessionStatus;
use App\Exceptions\BusinessRuleException;
use App\Filament\Resources\Orphans\Pages\ViewOrphan;
use App\Filament\Resources\Orphans\RelationManagers\DocumentsRelationManager;
use App\Filament\Resources\Orphans\RelationManagers\UpdatesRelationManager;
use App\Filament\Resources\Sponsors\Pages\ManageSponsors;
use App\Models\Orphan;
use App\Models\Sponsor;
use App\Models\Sponsorship;
use App\Services\Pdf\PdfRenderer;
use App\Support\Period;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;

/** Shared sponsorship: the scenario sponsor holds 60%, a second sponsor 40%; both paid this month. */
function sharedScenario(): array
{
    $s = kafalaScenario();
    Sponsorship::query()->whereKey($s['sponsorship']->id)->update(['share_percent' => 60]);
    $coUser = userWithRole(Role::Sponsor);
    $co = Sponsor::factory()->create(['user_id' => $coUser->id, 'name' => 'كافلة مشاركة وهمية']);
    $coSponsorship = app(CreateSponsorship::class)->handle([
        'orphan_id' => $s['orphan']->id, 'sponsor_id' => $co->id, 'amount_minor' => 7000, 'currency' => 'USD',
        'frequency' => 'monthly', 'start_date' => now()->subMonths(3)->startOfMonth()->toDateString(), 'share_percent' => 40,
    ]);
    // an extra payment first, so payment ids no longer coincide with sponsorship ids
    app(RecordPayment::class)->handle([
        'sponsorship_id' => $s['sponsorship']->id, 'amount_minor' => 5000, 'currency' => 'USD',
        'period_month' => now('Asia/Gaza')->subMonth()->format('Y-m'), 'paid_at' => now()->toDateString(), 'method' => 'cash',
    ]);
    $coPayment = app(RecordPayment::class)->handle([
        'sponsorship_id' => $coSponsorship->id, 'amount_minor' => 7000, 'currency' => 'USD',
        'period_month' => $s['month'], 'paid_at' => now()->toDateString(), 'method' => 'cash',
    ]);

    return $s + compact('coUser', 'co', 'coSponsorship', 'coPayment');
}

it('generates a separate quarterly report per sponsor without the co-sponsors data', function () {
    $s = sharedScenario();
    $captured = [];
    app()->instance(PdfRenderer::class, new class($captured) extends PdfRenderer
    {
        public function __construct(private array &$captured) {}

        public function render(string $view, array $data): string
        {
            $this->captured[] = $data;

            return '%PDF-1.4 fake';
        }
    });

    $reports = app(GenerateQuarterlyReport::class)->handleAll($s['orphan'], Period::quarter(now()));

    expect($reports)->toHaveCount(3); // staff copy + 2 sponsors
    $coData = collect($captured)->firstWhere('sponsors', 'كافلة مشاركة وهمية');
    expect($coData)->not->toBeNull()
        ->and($coData['payments']->pluck('receipt_number')->all())->toBe([$s['coPayment']->receipt_number])
        ->and($coData['sponsors'])->not->toContain($s['sponsor']->name);

    // each sponsor lists and opens only his own copy; the staff copy is hidden from sponsors
    $staff = $reports->firstWhere('sponsor_id', null);
    $mine = $reports->firstWhere('sponsor_id', $s['sponsor']->id);
    $theirs = $reports->firstWhere('sponsor_id', $s['co']->id);
    Sanctum::actingAs($s['sponsorUser']);
    expect(collect($this->getJson('/api/v1/sponsor/reports')->json('data'))->pluck('id')->all())->toBe([$mine->id]);
    $this->get("/api/v1/sponsor/reports/{$theirs->id}.pdf")->assertForbidden();
    $this->get("/api/v1/sponsor/reports/{$staff->id}.pdf")->assertForbidden();
});

it('returns the real payment id and receipt url in the sponsor payments list', function () {
    $s = sharedScenario();
    Sanctum::actingAs($s['coUser']);
    $res = $this->getJson('/api/v1/sponsor/payments')->assertOk();

    expect($s['coPayment']->id)->not->toBe($s['coSponsorship']->id);
    expect($res->json('data.0.id'))->toBe($s['coPayment']->id)
        ->and($res->json('data.0.receipt_url'))->toEndWith("/receipts/{$s['coPayment']->id}.pdf");
    $this->get($res->json('data.0.receipt_url'))->assertOk();
});

it('keeps accepting deliveries in a session after the officer reviewed its earlier deliveries', function () {
    $s = sharedScenario();
    $first = recordDelivery($s);
    app(ReviewDelivery::class)->approve($first, officer());
    expect($first->session->fresh()->status)->toBe(SessionStatus::Reviewed);

    // the mobile app keeps using today's session for the next family
    Sanctum::actingAs($s['agent']);
    $this->postJson('/api/v1/agent/deliveries', [
        'client_uuid' => (string) Str::uuid(), 'session_uuid' => $first->session->client_uuid,
        'payment_id' => $s['coPayment']->id, 'delivered_at' => now()->toIso8601String(), 'signature_png' => signaturePng(),
    ])->assertCreated()->assertJsonPath('data.status', 'pending_upload');
    expect($first->session->fresh()->status)->toBe(SessionStatus::Open);
});

it('lets the agent redo a rejected delivery in the same session', function () {
    $s = kafalaScenario();
    $d = recordDelivery($s);
    app(ReviewDelivery::class)->reject($d, officer(), 'الفيديو غير واضح');

    $redo = app(RecordDelivery::class)->handle($s['agent'], [
        'client_uuid' => (string) Str::uuid(), 'session_uuid' => $d->session->client_uuid,
        'payment_id' => $s['payment']->id, 'delivered_at' => now()->toDateTimeString(), 'signature_png' => signaturePng(),
    ]);
    expect($redo->status)->toBe(DeliveryStatus::PendingUpload);
});

it('refuses to approve a delivery whose video file is unreadable', function () {
    $s = kafalaScenario();
    $d = recordDelivery($s);
    $d->video->update(['processing_status' => 'failed']);

    expect(fn () => app(ReviewDelivery::class)->approve($d->fresh(), officer()))->toThrow(BusinessRuleException::class);
    expect($d->fresh()->status)->toBe(DeliveryStatus::Uploaded);
    app(ReviewDelivery::class)->reject($d->fresh(), officer(), 'الملف تالف');
    expect($d->fresh()->status)->toBe(DeliveryStatus::Rejected);
});

it('creates a sponsor from the dashboard (country upper-cased)', function () {
    $this->actingAs(officer());
    Livewire::test(ManageSponsors::class)
        ->callAction('create', data: ['name' => 'كافل من اللوحة', 'country' => 'sa', 'phone' => '+966500000777',
            'preferred_currency' => 'USD', 'contact_method' => 'whatsapp'])
        ->assertHasNoActionErrors();
    expect(Sponsor::query()->where('phone', '+966500000777')->value('country'))->toBe('SA');
});

it('does not approve orphan documents when none were uploaded', function () {
    $this->actingAs(officer());
    $o = Orphan::factory()->unreviewed()->create();
    Livewire::test(ViewOrphan::class, ['record' => $o->getRouteKey()])->callAction('markReviewed');
    expect($o->fresh()->documents_reviewed_at)->toBeNull();
});

it('lets staff add documents and updates from the orphan view page', function (string $manager) {
    $this->actingAs(officer());
    $o = Orphan::factory()->unreviewed()->create();
    Livewire::test($manager, ['ownerRecord' => $o, 'pageClass' => ViewOrphan::class])
        ->assertOk()->assertSee($manager === DocumentsRelationManager::class ? 'إضافة وثيقة' : 'إضافة تحديث');
})->with(['documents' => [DocumentsRelationManager::class], 'updates' => [UpdatesRelationManager::class]]);

it('returns Arabic validation messages', function () {
    Sanctum::actingAs(agent());
    $this->withHeader('Accept-Language', 'ar')->postJson('/api/v1/agent/sessions', [])
        ->assertUnprocessable()->assertJsonPath('errors.client_uuid.0', 'حقل المعرف المحلي مطلوب.');
});
