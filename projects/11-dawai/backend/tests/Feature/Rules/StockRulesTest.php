<?php

use App\Actions\Stock\AdjustStock;
use App\Actions\Stock\ExpireBatches;
use App\Actions\Stock\ReceiveBatch;
use App\Actions\Stock\SendExpiryWarnings;
use App\Enums\MovementType;
use App\Exceptions\BusinessRuleException;
use App\Models\Batch;
use App\Notifications\ExpiryWarning;
use App\Support\Clock;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

beforeEach(fn () => $this->n = network());

it('receives a new batch with a receive movement', function () {
    $b = receive($this->n['pharmA'], $this->n['amox'], 24, 200, ['batch_no' => 'AMX1']);

    expect($b->pharmacy_id)->toBe($this->n['a']->id)->and($b->quantity)->toBe(24)
        ->and($b->movements()->sole()->type)->toBe(MovementType::Receive);
});

it('tops up the same batch number + expiry instead of duplicating it', function () {
    $date = Clock::today()->addDays(200)->toDateString();
    $b1 = receive($this->n['pharmA'], $this->n['amox'], 10, $date, ['batch_no' => 'SAME']);
    $b2 = receive($this->n['pharmA'], $this->n['amox'], 5, $date, ['batch_no' => 'SAME']);

    expect($b2->id)->toBe($b1->id)->and($b2->quantity)->toBe(15)->and(Batch::count())->toBe(1);
});

it('refuses to receive expired goods', function () {
    expect(fn () => receive($this->n['pharmA'], $this->n['amox'], 10, Clock::today()->subDay()->toDateString()))
        ->toThrow(BusinessRuleException::class);
});

it('makes receipts idempotent by client_uuid', function () {
    $uuid = (string) Str::uuid();
    receive($this->n['pharmA'], $this->n['amox'], 10, 200, ['client_uuid' => $uuid, 'batch_no' => 'X']);
    $again = app(ReceiveBatch::class)->handle($this->n['pharmA'], ['medicine_id' => $this->n['amox']->id, 'batch_no' => 'X',
        'expiry_date' => Clock::today()->addDays(200)->toDateString(), 'quantity' => 10, 'purchase_price_minor' => 1, 'sale_price_minor' => 2, 'client_uuid' => $uuid]);

    expect($again['duplicate'])->toBeTrue()->and(Batch::sole()->quantity)->toBe(10);
});

it('never lets an adjustment make stock negative or drop below the reserved packs', function () {
    $b = receive($this->n['pharmA'], $this->n['amox'], 5);
    $adjust = app(AdjustStock::class);

    expect(fn () => $adjust->handle($this->n['ownerA'], $b, -6, 'جرد'))->toThrow(BusinessRuleException::class);
    $b->update(['reserved_qty' => 3]);
    expect(fn () => $adjust->handle($this->n['ownerA'], $b, -3, 'جرد'))->toThrow(BusinessRuleException::class);
    expect($adjust->handle($this->n['ownerA'], $b, -2, 'تالف')->quantity)->toBe(3);
});

it('requires a reason for an adjustment', function () {
    $b = receive($this->n['pharmA'], $this->n['amox'], 5);
    expect(fn () => app(AdjustStock::class)->handle($this->n['ownerA'], $b, 1, ' '))->toThrow(BusinessRuleException::class);
});

it('daily job writes expired batches off to zero with an "expire" movement', function () {
    $expired = expiredBatch($this->n['a'], $this->n['amox'], 7);
    $valid = receive($this->n['pharmA'], $this->n['amox'], 4);

    expect(app(ExpireBatches::class)->handle())->toBe(1);
    expect($expired->fresh()->quantity)->toBe(0)->and($valid->fresh()->quantity)->toBe(4)
        ->and($expired->movements()->where('type', 'expire')->sole()->quantity)->toBe(-7);
    expect(app(ExpireBatches::class)->handle())->toBe(0); // idempotent
});

it('sends 90- and 30-day expiry warnings to the pharmacy staff only', function () {
    Notification::fake();
    receive($this->n['pharmA'], $this->n['amox'], 4, 90);
    receive($this->n['pharmA'], $this->n['panadolish'], 4, 30);
    receive($this->n['pharmA'], $this->n['generic'], 4, 45); // no warning today

    app(SendExpiryWarnings::class)->handle();

    Notification::assertSentTo($this->n['ownerA'], ExpiryWarning::class, fn ($n) => $n->days === 90 && count($n->batches) === 1);
    Notification::assertSentTo($this->n['pharmA'], ExpiryWarning::class, fn ($n) => $n->days === 30);
    Notification::assertNotSentTo($this->n['ownerB'], ExpiryWarning::class);
});

it('runs the scheduled artisan command', function () {
    expiredBatch($this->n['a'], $this->n['amox'], 2);
    $this->artisan('dawai:expire-batches')->assertSuccessful();
    expect(Batch::sole()->quantity)->toBe(0);
});
