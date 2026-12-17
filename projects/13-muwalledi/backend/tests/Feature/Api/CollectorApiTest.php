<?php

use App\Actions\Service\CreateServiceOrder;
use App\Enums\BillingType;
use App\Enums\BillStatus;
use App\Enums\ServiceOrderType;
use App\Enums\SubscriberStatus;
use App\Models\Bill;
use App\Models\MeterReading;
use App\Models\Payment;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->me = collector();
    $this->other = collector();
    $this->myLine = line($this->me);
    $this->otherLine = line($this->other);
    $this->mine = subscriber($this->myLine, ['route_order' => 2]);
    $this->mine2 = subscriber($this->myLine, ['route_order' => 1, 'billing_type' => BillingType::Flat]);
    $this->theirs = subscriber($this->otherLine);
    Sanctum::actingAs($this->me);
    $this->withHeader('Accept-Language', 'ar');
});

function readingItem(int $subscriberId, int $value, array $over = []): array
{
    return $over + ['client_uuid' => (string) Str::uuid(), 'subscriber_id' => $subscriberId, 'value' => $value,
        'read_at' => now()->subMinutes(30)->toIso8601String(), 'photo_taken' => true, 'lat' => 31.5, 'lng' => 34.45];
}

function paymentItem(int $subscriberId, int $amount, array $over = []): array
{
    return $over + ['client_uuid' => (string) Str::uuid(), 'subscriber_id' => $subscriberId, 'amount_minor' => $amount,
        'method' => 'cash', 'paid_at' => now()->subMinutes(10)->toIso8601String()];
}

it('returns only the subscribers on my lines, in route order, with meter, last reading and balance', function () {
    reading($this->mine, 1100, daysAgo(2));

    $res = $this->getJson('/api/v1/collector/route')->assertOk();

    expect(collect($res->json('data'))->pluck('id')->all())->toBe([$this->mine2->id, $this->mine->id])
        ->and($res->json('data.1.last_reading.value'))->toBe(1100)
        ->and($res->json('data.1.meter.serial'))->toBe($this->mine->activeMeter->serial)
        ->and($res->json('data.1.balance_minor'))->toBe(0)
        ->and($res->json('meta.server_time'))->toBeString();
});

it('filters the route by updated_since (new readings / ledger entries count as changes)', function () {
    $since = now()->addSecond();
    $this->travel(5)->seconds();
    reading($this->mine, 1100);

    $res = $this->getJson('/api/v1/collector/route?updated_since='.urlencode($since->toIso8601String()))->assertOk();
    expect(collect($res->json('data'))->pluck('id')->all())->toBe([$this->mine->id]);
});

it('syncs a readings batch with per-item results and flags', function () {
    reading($this->mine, 1020, daysAgo(14));
    reading($this->mine, 1040, daysAgo(7));
    $items = [
        readingItem($this->mine->id, 1300),               // 260 > 3×20 → anomaly_high
        readingItem($this->mine->id, 1200),               // lower than previous → error
        readingItem($this->theirs->id, 5000),             // not my line → error
        readingItem($this->mine->id, 1400, ['photo_taken' => false]), // photo required
    ];

    $res = $this->postJson('/api/v1/collector/readings/batch', ['items' => $items])->assertOk()->json('results');

    expect($res[0]['status'])->toBe('created')->and($res[0]['flag'])->toBe('anomaly_high')->and($res[0]['needs_photo'])->toBeTrue()
        ->and($res[1]['status'])->toBe('error')->and($res[1]['error'])->toContain('أقل')
        ->and($res[2]['status'])->toBe('error')
        ->and($res[3]['status'])->toBe('error')->and($res[3]['error'])->toBe(__('muwalledi.errors.photo_required'));
    expect(MeterReading::query()->where('subscriber_id', $this->theirs->id)->count())->toBe(0);
});

it('is idempotent: resending the same batch creates nothing new', function () {
    $items = [readingItem($this->mine->id, 1010)];
    $this->postJson('/api/v1/collector/readings/batch', ['items' => $items])->assertJsonPath('results.0.status', 'created');
    $this->postJson('/api/v1/collector/readings/batch', ['items' => $items])->assertJsonPath('results.0.status', 'duplicate');

    expect(MeterReading::query()->count())->toBe(1);
});

it('validates the batch envelope', function () {
    $this->postJson('/api/v1/collector/readings/batch', ['items' => []])->assertStatus(422);
    $this->postJson('/api/v1/collector/readings/batch', ['items' => array_fill(0, 201, [])])->assertStatus(422);
});

it('uploads the meter photo of a synced reading; another collector cannot', function () {
    $uuid = (string) Str::uuid();
    $this->postJson('/api/v1/collector/readings/batch', ['items' => [readingItem($this->mine->id, 1010, ['client_uuid' => $uuid])]]);

    $res = $this->post("/api/v1/collector/readings/$uuid/photo", ['photo' => UploadedFile::fake()->image('m.jpg', 640, 480)], ['Accept' => 'application/json'])->assertOk();
    expect($res->json('data.needs_photo'))->toBeFalse();
    Storage::disk('public')->assertExists(MeterReading::first()->photo_path);

    Sanctum::actingAs($this->other);
    $this->post("/api/v1/collector/readings/$uuid/photo", ['photo' => UploadedFile::fake()->image('m.jpg')], ['Accept' => 'application/json'])->assertForbidden();
    $this->post('/api/v1/collector/readings/'.Str::uuid().'/photo', ['photo' => UploadedFile::fake()->image('m.jpg')], ['Accept' => 'application/json'])->assertNotFound();
});

it('syncs payments idempotently, applies them to the oldest bill and returns receipt + balance', function () {
    tariff(BillingType::Flat, 3000);
    issue(period(14));
    issue(period(7));
    $item = paymentItem($this->mine2->id, 4000);

    $first = $this->postJson('/api/v1/collector/payments/batch', ['items' => [$item, paymentItem($this->theirs->id, 100)]])->assertOk()->json('results');
    $again = $this->postJson('/api/v1/collector/payments/batch', ['items' => [$item]])->json('results');

    expect($first[0]['status'])->toBe('created')->and($first[0]['receipt_no'])->toStartWith('R')
        ->and($first[0]['balance_minor'])->toBe(2000)->and($first[1]['status'])->toBe('error')
        ->and($again[0]['status'])->toBe('duplicate')->and($again[0]['id'])->toBe($first[0]['id'])
        ->and(Payment::query()->count())->toBe(1);
    $bills = Bill::query()->where('subscriber_id', $this->mine2->id)->orderBy('id')->get();
    expect($bills[0]->status)->toBe(BillStatus::Paid)->and($bills[1]->status)->toBe(BillStatus::Partial);
});

it('validates payment items (method, positive amount)', function () {
    $res = $this->postJson('/api/v1/collector/payments/batch', ['items' => [
        paymentItem($this->mine->id, 0), paymentItem($this->mine->id, 100, ['method' => 'cheque']),
    ]])->json('results');
    expect($res[0]['status'])->toBe('error')->and($res[1]['status'])->toBe('error');
});

it('lists my pending service orders and completes one; not other lines', function () {
    $admin = admin();
    $mineOrder = app(CreateServiceOrder::class)->handle($this->mine, ServiceOrderType::Disconnect, $admin);
    $theirOrder = app(CreateServiceOrder::class)->handle($this->theirs, ServiceOrderType::Disconnect, $admin);

    $list = $this->getJson('/api/v1/collector/service-orders')->assertOk()->json('data');
    expect(collect($list)->pluck('id')->all())->toBe([$mineOrder->id]);

    $this->postJson("/api/v1/collector/service-orders/{$mineOrder->id}/done", ['notes' => 'تم فصل القاطع'])->assertOk()->assertJsonPath('data.status', 'done');
    $this->postJson("/api/v1/collector/service-orders/{$mineOrder->id}/done")->assertOk(); // idempotent
    expect($this->mine->fresh()->status)->toBe(SubscriberStatus::Disconnected);

    $this->postJson("/api/v1/collector/service-orders/{$theirOrder->id}/done")->assertForbidden();
});

it('previews and closes the day with the difference', function () {
    $this->postJson('/api/v1/collector/payments/batch', ['items' => [paymentItem($this->mine->id, 5000), paymentItem($this->mine2->id, 2500, ['method' => 'wallet'])]]);
    $day = now('Asia/Gaza')->toDateString();

    $this->getJson('/api/v1/collector/session')->assertOk()->assertJsonPath('data.collected_cash_minor', 5000)->assertJsonPath('data.session', null);
    $this->postJson('/api/v1/collector/sessions/close', ['day' => $day, 'handed_over_minor' => 4800, 'client_uuid' => (string) Str::uuid()])
        ->assertSuccessful()->assertJsonPath('data.difference_minor', -200)->assertJsonPath('data.payments_count', 1);
    $this->postJson('/api/v1/collector/sessions/close', ['day' => 'yesterday', 'handed_over_minor' => 1])->assertStatus(422);
});

it('keeps subscribers out of collector endpoints', function () {
    Sanctum::actingAs(subscriberUser($this->mine));
    $this->getJson('/api/v1/collector/route')->assertForbidden();
});
