<?php

use App\Actions\Dispense\RecordDispense;
use App\Actions\Dispense\ResolveConflict;
use App\Actions\Dispense\SyncDispensesBatch;
use App\Enums\ConflictKind;
use App\Exceptions\BusinessRuleException;
use App\Models\Dispense;
use App\Models\StockConflict;
use App\Models\StockMovement;

beforeEach(function () {
    $this->n = network();
    $this->record = app(RecordDispense::class);
});

it('dispenses FEFO: earliest expiry first, then the next batch', function () {
    $late = receive($this->n['pharmA'], $this->n['panadolish'], 10, 300, ['batch_no' => 'LATE']);
    $early = receive($this->n['pharmA'], $this->n['panadolish'], 4, 40, ['batch_no' => 'EARLY']);

    $d = $this->record->handle($this->n['pharmA'], dispensePayload([[$this->n['panadolish'], 6]]))['dispense'];

    expect($early->fresh()->quantity)->toBe(0)->and($late->fresh()->quantity)->toBe(8)
        ->and($d->items->pluck('batch_id')->all())->toBe([$early->id, $late->id])
        ->and($d->items->pluck('quantity')->all())->toBe([4, 2])
        ->and($d->total_minor)->toBe(6 * 1500)
        ->and($d->has_conflict)->toBeFalse();
});

it('never dispenses from an expired batch even when it expires first', function () {
    $expired = expiredBatch($this->n['a'], $this->n['panadolish'], 20);
    $valid = receive($this->n['pharmA'], $this->n['panadolish'], 5, 100);

    $this->record->handle($this->n['pharmA'], dispensePayload([[$this->n['panadolish'], 3]]));

    expect($expired->fresh()->quantity)->toBe(20)->and($valid->fresh()->quantity)->toBe(2);
});

it('skips batches reserved for an exchange transfer', function () {
    $b1 = receive($this->n['pharmA'], $this->n['panadolish'], 5, 60);
    $b2 = receive($this->n['pharmA'], $this->n['panadolish'], 5, 200);
    $b1->update(['reserved_qty' => 5]);

    $this->record->handle($this->n['pharmA'], dispensePayload([[$this->n['panadolish'], 2]]));

    expect($b1->fresh()->quantity)->toBe(5)->and($b2->fresh()->quantity)->toBe(3);
});

it('rejects an ONLINE dispense that exceeds valid stock, changing nothing', function () {
    $b = receive($this->n['pharmA'], $this->n['panadolish'], 3);

    expect(fn () => $this->record->handle($this->n['pharmA'], dispensePayload([[$this->n['panadolish'], 5]])))
        ->toThrow(BusinessRuleException::class);
    expect($b->fresh()->quantity)->toBe(3)->and(Dispense::count())->toBe(0);
});

it('rejects an ONLINE dispense pinned to an expired batch', function () {
    $expired = expiredBatch($this->n['a'], $this->n['panadolish'], 5);
    receive($this->n['pharmA'], $this->n['panadolish'], 5);

    expect(fn () => $this->record->handle($this->n['pharmA'], dispensePayload([[$this->n['panadolish'], 1, $expired->id]])))
        ->toThrow(BusinessRuleException::class);
});

it('accepts an OFFLINE over-sale down to zero and records an "insufficient" conflict', function () {
    $b = receive($this->n['pharmA'], $this->n['panadolish'], 3);

    $d = $this->record->handle($this->n['pharmA'], dispensePayload([[$this->n['panadolish'], 5]], ['created_offline' => true]))['dispense'];

    $c = StockConflict::sole();
    expect($b->fresh()->quantity)->toBe(0)
        ->and($d->has_conflict)->toBeTrue()
        ->and($c->kind)->toBe(ConflictKind::Insufficient)
        ->and($c->requested_qty)->toBe(5)->and($c->fulfilled_qty)->toBe(3)->and($c->shortfall())->toBe(2)
        ->and($d->total_minor)->toBe(5 * 1500); // what the patient paid is kept
});

it('records an OFFLINE line pinned to an expired batch as a conflict without touching that batch', function () {
    $expired = expiredBatch($this->n['a'], $this->n['panadolish'], 5);
    $valid = receive($this->n['pharmA'], $this->n['panadolish'], 5);

    $d = $this->record->handle($this->n['pharmA'], dispensePayload([[$this->n['panadolish'], 2, $expired->id]], ['created_offline' => true]))['dispense'];

    expect($expired->fresh()->quantity)->toBe(5)->and($valid->fresh()->quantity)->toBe(5)
        ->and(StockConflict::sole()->kind)->toBe(ConflictKind::ExpiredBatch)
        ->and($d->has_conflict)->toBeTrue();
});

it('is idempotent by client_uuid', function () {
    receive($this->n['pharmA'], $this->n['panadolish'], 10);
    $payload = dispensePayload([[$this->n['panadolish'], 2]]);

    $first = $this->record->handle($this->n['pharmA'], $payload);
    $again = $this->record->handle($this->n['pharmA'], $payload);

    expect($again['duplicate'])->toBeTrue()->and($again['dispense']->id)->toBe($first['dispense']->id)
        ->and(Dispense::count())->toBe(1)
        ->and((int) StockMovement::where('type', 'dispense')->sum('quantity'))->toBe(-2);
});

it('refuses a client_uuid already used by another pharmacy', function () {
    receive($this->n['pharmA'], $this->n['panadolish'], 10);
    receive($this->n['pharmB'], $this->n['panadolish'], 10);
    $payload = dispensePayload([[$this->n['panadolish'], 1]]);
    $this->record->handle($this->n['pharmA'], $payload);

    expect(fn () => $this->record->handle($this->n['pharmB'], $payload))->toThrow(BusinessRuleException::class);
});

it('merges the same medicine twice in one cart', function () {
    $b = receive($this->n['pharmA'], $this->n['panadolish'], 10);
    $d = $this->record->handle($this->n['pharmA'], dispensePayload([[$this->n['panadolish'], 2], [$this->n['panadolish'], 3]]))['dispense'];

    expect($d->items)->toHaveCount(1)->and($b->fresh()->quantity)->toBe(5);
});

it('numbers dispenses sequentially per pharmacy', function () {
    receive($this->n['pharmA'], $this->n['panadolish'], 10);
    receive($this->n['pharmB'], $this->n['panadolish'], 10);
    $a1 = $this->record->handle($this->n['pharmA'], dispensePayload([[$this->n['panadolish'], 1]]))['dispense'];
    $a2 = $this->record->handle($this->n['pharmA'], dispensePayload([[$this->n['panadolish'], 1]]))['dispense'];
    $b1 = $this->record->handle($this->n['pharmB'], dispensePayload([[$this->n['panadolish'], 1]]))['dispense'];

    expect($a1->number)->toEndWith('-000001')->and($a2->number)->toEndWith('-000002')->and($b1->number)->toEndWith('-000001');
});

it('batch sync reports created / duplicate / rejected per item without blocking the rest', function () {
    receive($this->n['pharmA'], $this->n['panadolish'], 10);
    $ok = dispensePayload([[$this->n['panadolish'], 1]], ['created_offline' => true]);
    $bad = ['client_uuid' => 'not-a-uuid', 'items' => []];

    $res = app(SyncDispensesBatch::class)->handle($this->n['pharmA'], [$ok, $bad, $ok]);

    expect(array_column($res, 'status'))->toBe(['created', 'rejected', 'duplicate']);
});

it('lets the owner resolve a conflict and clears the dispense flag', function () {
    receive($this->n['pharmA'], $this->n['panadolish'], 1);
    $d = $this->record->handle($this->n['pharmA'], dispensePayload([[$this->n['panadolish'], 3]], ['created_offline' => true]))['dispense'];

    app(ResolveConflict::class)->handle($this->n['ownerA'], StockConflict::sole(), 'جرد');

    expect(StockConflict::sole()->resolved_at)->not->toBeNull()->and($d->fresh()->has_conflict)->toBeFalse();
});
