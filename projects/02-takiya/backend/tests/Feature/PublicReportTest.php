<?php

use App\Actions\Claims\SyncClaims;
use App\Actions\Reports\BuildReportData;
use App\Models\CookingBatch;
use App\Models\DistributionPoint;
use App\Models\PublicReport;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('renders the public report page with numbers and counts views', function () {
    $f = field();
    app(SyncClaims::class)->handle($f['distributor'], $f['households']->map(fn ($h) => claimPayload($f, $h))->all());
    $r = PublicReport::query()->create(['title' => 'تقرير الأسبوع', 'period_from' => now()->subWeek(), 'period_to' => now(), 'is_published' => true]);

    $this->get('/r/'.$r->token)->assertOk()->assertSee('تقرير الأسبوع')->assertSee('حصة موزّعة')->assertSee('dir="rtl"', false);
    expect($r->refresh()->views_count)->toBe(1);
});

it('returns 404 for unknown or unpublished reports', function () {
    $r = PublicReport::query()->create(['title' => 'x', 'period_from' => now(), 'period_to' => now(), 'is_published' => false]);
    $this->get('/r/'.$r->token)->assertNotFound();
    $this->get('/r/nope')->assertNotFound();
});

it('serves batch photos only for batches inside the report period', function () {
    $f = field();
    Storage::disk('public')->put('batches/a.jpg', UploadedFile::fake()->image('a.jpg')->getContent());
    $f['batch']->update(['photos' => ['batches/a.jpg']]);
    $old = CookingBatch::factory()->create(['date' => now()->subYear(), 'photos' => ['batches/a.jpg']]);
    $r = PublicReport::query()->create(['title' => 'x', 'period_from' => now()->subDay(), 'period_to' => now()->addDay(), 'is_published' => true]);

    $this->get("/r/{$r->token}/photos/{$f['batch']->id}/0")->assertOk();
    $this->get("/r/{$r->token}/photos/{$old->id}/0")->assertNotFound();
    $this->get("/r/{$r->token}/photos/{$f['batch']->id}/5")->assertNotFound();
});

it('includes batches on the last day of the report period', function () {
    $point = DistributionPoint::factory()->create();
    openBatch([$point->id => 100], 100, ['date' => now()->subDay()->toDateString(), 'dish' => 'طبق اليوم الأخير']);
    $r = PublicReport::query()->create(['title' => 'x', 'period_from' => now()->subWeek(), 'period_to' => now()->subDay(), 'is_published' => true]);

    $this->get('/r/'.$r->token)->assertOk()->assertSee('طبق اليوم الأخير');
});

it('E2E regression: counts cooking days as distinct dates, not batches', function () {
    CookingBatch::factory()->count(2)->create(['date' => now()->toDateString(), 'status' => 'closed']);
    CookingBatch::factory()->create(['date' => now()->subDay()->toDateString(), 'status' => 'closed']);

    $data = app(BuildReportData::class)->handle(['from' => now()->subWeek()->toDateString(), 'to' => now()->toDateString()]);
    expect($data['batches'])->toBe(3)->and($data['cooking_days'])->toBe(2);
});
