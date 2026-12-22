<?php

use App\Actions\Dispense\SyncDispensesBatch;
use App\Enums\ConflictKind;
use App\Models\Dispense;
use App\Models\SearchLog;
use App\Models\StockConflict;
use App\Models\StockMovement;
use App\Support\Clock;

/** Real days in a pharmacy: a phone with a wrong clock, days without internet, a patient typing without hamza. */
beforeEach(function () {
    $this->n = network();
    $this->sync = fn (array $payload) => app(SyncDispensesBatch::class)->handle($this->n['pharmA'], [$payload])[0];
});

it('a sale from a phone whose clock is ahead is recorded as now, not refused', function () {
    $b = receive($this->n['pharmA'], $this->n['panadolish'], 10);
    $res = ($this->sync)(dispensePayload([[$this->n['panadolish'], 2]], ['created_offline' => true, 'dispensed_at' => now()->addHours(3)->toIso8601String()]));

    expect($res['status'])->toBe('created')->and($b->fresh()->quantity)->toBe(8)
        ->and(Dispense::sole()->dispensed_at->isFuture())->toBeFalse();
});

it('a sale made before the expiry date and synced days later is not reported as an expired medicine', function () {
    $b = receive($this->n['pharmA'], $this->n['panadolish'], 10, 1);
    $other = receive($this->n['pharmA'], $this->n['panadolish'], 10, 200);
    $payload = dispensePayload([[$this->n['panadolish'], 3, $b->id]], ['created_offline' => true]);

    $this->travel(4)->days();
    $this->artisan('dawai:expire-batches');
    $res = ($this->sync)($payload);

    expect($res['has_conflict'])->toBeFalse()->and(StockConflict::count())->toBe(0)
        ->and(Dispense::sole()->items->sole()->batch_id)->toBe($b->id)
        ->and($b->fresh()->quantity)->toBe(0)->and($other->fresh()->quantity)->toBe(10)
        ->and((int) StockMovement::where('batch_id', $b->id)->sum('quantity'))->toBe(0)
        ->and((int) StockMovement::where('batch_id', $b->id)->where('type', 'dispense')->sum('quantity'))->toBe(-3);
});

it('packs sold before the expiry date never exceed what the batch had; the rest is still a conflict', function () {
    $b = receive($this->n['pharmA'], $this->n['panadolish'], 2, 1);
    $payload = dispensePayload([[$this->n['panadolish'], 5, $b->id]], ['created_offline' => true]);

    $this->travel(4)->days();
    $this->artisan('dawai:expire-batches');
    ($this->sync)($payload);

    $c = StockConflict::sole();
    expect($c->kind)->toBe(ConflictKind::Insufficient)->and($c->requested_qty)->toBe(5)->and($c->fulfilled_qty)->toBe(2);
});

it('a batch already expired on the day of the sale is still reported', function () {
    $expired = expiredBatch($this->n['a'], $this->n['panadolish'], 5);
    ($this->sync)(dispensePayload([[$this->n['panadolish'], 2, $expired->id]], ['created_offline' => true]));

    expect(StockConflict::sole()->kind)->toBe(ConflictKind::ExpiredBatch)->and($expired->fresh()->quantity)->toBe(5)
        ->and($expired->fresh()->expiry_date->lt(Clock::today()))->toBeTrue();
});

it('a patient finds a medicine without typing the hamza or the ta marbuta', function (string $q) {
    receive($this->n['pharmA'], $this->n['amox'], 10);
    $this->n['amox']->update(['name_ar' => 'أموكسال مُضغة']);

    $this->getJson('/api/v1/medicines/search?q='.urlencode($q))->assertOk()->assertJsonPath('data.0.id', $this->n['amox']->id);
    expect(SearchLog::where('found', false)->count())->toBe(0); // no false entry in the unmet demand report
})->with(['اموكسال', 'إموكسال', 'اموكسيسيلين', 'مُضغه']);
