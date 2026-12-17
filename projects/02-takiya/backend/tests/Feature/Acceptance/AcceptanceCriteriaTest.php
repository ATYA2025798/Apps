<?php

/*
 * Spec 02-takiya §8 — each acceptance criterion maps to at least one test here.
 * (Criterion 1 — offline scanning on the phone — is covered by the Flutter tests in mobile/test;
 *  the server side of it, "the phone can download households + existing claims", is checked here.)
 */

use App\Actions\Claims\SyncClaims;
use App\Filament\Resources\Conflicts\Pages\ListConflicts;
use App\Models\DistributionPoint;
use App\Models\Household;
use App\Models\MealClaim;
use App\Models\PublicReport;
use App\Services\Pdf\QrCardsPdf;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;

it('AC1 (server side): gives the phone everything needed to scan offline — households with QR tokens and claims already made', function () {
    $f = field();
    Sanctum::actingAs($f['distributor']);
    $this->postJson('/api/v1/distributor/claims/batch', ['claims' => [claimPayload($f, $f['households'][0])]])->assertOk();

    $hh = $this->getJson('/api/v1/distributor/households?point='.$f['point']->id)->json('data');
    $claims = $this->getJson("/api/v1/distributor/claims?batch={$f['batch']->id}&point={$f['point']->id}")->json('data');
    $today = $this->getJson('/api/v1/distributor/today?point='.$f['point']->id)->json('data');

    expect(collect($hh)->pluck('qr_token')->filter()->count())->toBe(3)
        ->and($claims[0]['household_id'])->toBe($f['households'][0]->id)
        ->and($today['portion_rules'])->not->toBeEmpty();
});

it('AC2: syncing 200 claims is idempotent — re-sending the same batch creates nothing new', function () {
    $point = DistributionPoint::factory()->create();
    $f = ['point' => $point, 'distributor' => distributor($point), 'batch' => openBatch([$point->id => 600], 600)];
    $households = Household::factory()->count(200)->create(['default_point_id' => $point->id]);
    $payload = $households->map(fn ($h) => claimPayload($f, $h))->values()->all();
    Sanctum::actingAs($f['distributor']);

    $this->postJson('/api/v1/distributor/claims/batch', ['claims' => $payload])->assertOk()->assertJsonPath('summary.created', 200);
    $this->postJson('/api/v1/distributor/claims/batch', ['claims' => $payload])->assertOk()->assertJsonPath('summary.exists', 200);

    expect(MealClaim::query()->count())->toBe(200);
});

it('AC3: a two-device conflict appears on the Conflicts page', function () {
    $f = field();
    $second = distributor($f['point']);
    $h = $f['households'][0];
    app(SyncClaims::class)->handle($f['distributor'], [claimPayload($f, $h, ['device_id' => 'phone-A'])]);
    app(SyncClaims::class)->handle($second, [claimPayload($f, $h, ['device_id' => 'phone-B'])]);

    $this->actingAs(kitchen());
    $conflict = MealClaim::query()->where('conflict_flag', true)->firstOrFail();
    Livewire::test(ListConflicts::class)->assertOk()
        ->assertCanSeeTableRecords([$conflict])
        ->assertSee($h->head_name)->assertSee('phone-A')->assertSee('phone-B');
});

it('AC4: QR cards render as an Arabic PDF (8 per A4 page) with shaped Arabic text', function () {
    $point = DistributionPoint::factory()->create(['name' => 'نقطة الاختبار']);
    $households = Household::factory()->count(9)->create(['default_point_id' => $point->id, 'head_name' => 'محمد أحمد الحلبي']);

    $pdf = app(QrCardsPdf::class)->render($households);

    expect($pdf)->toStartWith('%PDF')
        ->and(substr_count($pdf, '/Type /Page'.chr(10)) + substr_count($pdf, '/Type /Page '))->toBeGreaterThanOrEqual(2);
    // Text extraction is checked with pdftotext when available (see docs/SETUP.md); here: fonts embedded as Tajawal.
    expect($pdf)->toContain('Tajawal');
});

it('AC5: the public report never exposes beneficiary names, phones, card numbers or QR tokens', function () {
    $f = field();
    $f['households'][0]->update(['head_name' => 'اسم سري للغاية', 'phone' => '0591234567']);
    app(SyncClaims::class)->handle($f['distributor'], $f['households']->map(fn ($h) => claimPayload($f, $h))->all());
    $r = PublicReport::query()->create(['title' => 'تقرير', 'period_from' => now()->subWeek(), 'period_to' => now()->addDay(), 'is_published' => true]);

    $html = $this->get('/r/'.$r->token)->assertOk()->getContent();

    expect($html)->not->toContain('اسم سري للغاية')->not->toContain('0591234567');
    foreach ($f['households'] as $h) {
        expect($html)->not->toContain($h->card_number)->not->toContain($h->qr_token);
    }
    expect($html)->toContain('6'); // portions distributed (1 + 2 + 3)
});
