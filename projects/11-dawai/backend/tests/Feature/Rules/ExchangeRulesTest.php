<?php

use App\Actions\Exchange\CloseOffer;
use App\Actions\Exchange\CreateOffer;
use App\Actions\Exchange\TransferFlow;
use App\Actions\Stock\ExpireBatches;
use App\Enums\OfferStatus;
use App\Enums\TransferStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Batch;
use App\Models\StockMovement;
use App\Support\Clock;

beforeEach(function () {
    $this->n = network();
    $this->flow = app(TransferFlow::class);
    $this->batch = receive($this->n['pharmA'], $this->n['amox'], 20, 60, ['batch_no' => 'EX-777']);
    $this->offer = fn (int $qty = 10, array $over = []) => app(CreateOffer::class)->handle($this->n['ownerA'],
        $over + ['batch_id' => $this->batch->id, 'quantity' => $qty, 'price_minor' => 800, 'reason' => 'near_expiry']);
});

it('only offers stock expiring at least 30 days from today', function () {
    $soon = receive($this->n['pharmA'], $this->n['amox'], 10, 29);
    expect(fn () => app(CreateOffer::class)->handle($this->n['ownerA'], ['batch_id' => $soon->id, 'quantity' => 5, 'price_minor' => 1, 'reason' => 'near_expiry']))
        ->toThrow(BusinessRuleException::class);
    expect(($this->offer)(5)->expires_on->toDateString())->toBe(Clock::today()->addDays(30)->toDateString());
});

it('cannot offer more than the free stock, nor another pharmacy\'s batch', function () {
    ($this->offer)(15);
    expect(fn () => ($this->offer)(6))->toThrow(BusinessRuleException::class);
    expect(fn () => app(CreateOffer::class)->handle($this->n['ownerB'], ['batch_id' => $this->batch->id, 'quantity' => 1, 'price_minor' => 1, 'reason' => 'surplus']))
        ->toThrow(BusinessRuleException::class);
});

it('runs the full cycle: request → accept (reserve) → ship → receive with the same batch number and expiry', function () {
    $offer = ($this->offer)(10);
    $t = $this->flow->request($this->n['ownerB'], $offer, 6);
    expect($t->status)->toBe(TransferStatus::Requested);

    $this->flow->accept($this->n['ownerA'], $t);
    expect($this->batch->fresh()->reserved_qty)->toBe(6)->and($this->batch->fresh()->quantity)->toBe(20)
        ->and($offer->fresh()->quantity)->toBe(4)->and($offer->fresh()->status)->toBe(OfferStatus::Open);

    $this->flow->ship($this->n['pharmA'], $t);
    expect($this->batch->fresh()->quantity)->toBe(14)->and($this->batch->fresh()->reserved_qty)->toBe(0);

    $t = $this->flow->receive($this->n['pharmB'], $t->fresh());
    $received = Batch::query()->where('pharmacy_id', $this->n['b']->id)->sole();
    expect($t->status)->toBe(TransferStatus::Received)
        ->and($received->batch_no)->toBe('EX-777')
        ->and($received->expiry_date->toDateString())->toBe($this->batch->expiry_date->toDateString())
        ->and($received->quantity)->toBe(6)
        ->and($received->purchase_price_minor)->toBe(800)
        ->and(StockMovement::where('type', 'transfer_out')->sole()->quantity)->toBe(-6)
        ->and(StockMovement::where('type', 'transfer_in')->sole()->quantity)->toBe(6);
});

it('marks an offer reserved when fully accepted and closed once everything is received', function () {
    $offer = ($this->offer)(5);
    $t = $this->flow->request($this->n['ownerB'], $offer, 5);
    $this->flow->accept($this->n['ownerA'], $t);
    expect($offer->fresh()->status)->toBe(OfferStatus::Reserved);
    $this->flow->ship($this->n['ownerA'], $t);
    $this->flow->receive($this->n['ownerB'], $t);
    expect($offer->fresh()->status)->toBe(OfferStatus::Closed);
});

it('enforces who can do each step', function () {
    $offer = ($this->offer)(10);
    expect(fn () => $this->flow->request($this->n['ownerA'], $offer, 1))->toThrow(BusinessRuleException::class); // own offer
    expect(fn () => $this->flow->request($this->n['patient'], $offer, 1))->toThrow(BusinessRuleException::class);
    $t = $this->flow->request($this->n['ownerB'], $offer, 2);
    expect(fn () => $this->flow->accept($this->n['ownerB'], $t))->toThrow(BusinessRuleException::class);   // buyer cannot accept
    expect(fn () => $this->flow->ship($this->n['ownerA'], $t))->toThrow(BusinessRuleException::class);    // not accepted yet
    $this->flow->accept($this->n['ownerA'], $t);
    expect(fn () => $this->flow->receive($this->n['ownerB'], $t))->toThrow(BusinessRuleException::class); // not shipped yet
    expect(fn () => $this->flow->ship($this->n['ownerC'], $t))->toThrow(BusinessRuleException::class);    // unrelated pharmacy
});

it('releases the reservation when the buyer cancels an accepted request', function () {
    $offer = ($this->offer)(10);
    $t = $this->flow->request($this->n['ownerB'], $offer, 10);
    $this->flow->accept($this->n['ownerA'], $t);
    $this->flow->cancel($this->n['ownerB'], $t);

    expect($this->batch->fresh()->reserved_qty)->toBe(0)->and($offer->fresh()->quantity)->toBe(10)
        ->and($offer->fresh()->status)->toBe(OfferStatus::Open)->and($t->fresh()->status)->toBe(TransferStatus::Cancelled);
});

it('cannot request more than the offer has, nor a closed offer', function () {
    $offer = ($this->offer)(3);
    expect(fn () => $this->flow->request($this->n['ownerB'], $offer, 4))->toThrow(BusinessRuleException::class);
    app(CloseOffer::class)->handle($this->n['ownerA'], $offer);
    expect(fn () => $this->flow->request($this->n['ownerB'], $offer->fresh(), 1))->toThrow(BusinessRuleException::class);
});

it('closing an offer rejects its pending requests', function () {
    $offer = ($this->offer)(5);
    $t = $this->flow->request($this->n['ownerB'], $offer, 2);
    app(CloseOffer::class)->handle($this->n['ownerA'], $offer);
    expect($t->fresh()->status)->toBe(TransferStatus::Rejected);
});

it('the expiry job closes offers and cancels unshipped transfers of an expired batch', function () {
    $offer = ($this->offer)(5);
    $t = $this->flow->request($this->n['ownerB'], $offer, 2);
    $this->flow->accept($this->n['ownerA'], $t);
    $this->batch->update(['expiry_date' => Clock::today()->subDay()]);

    app(ExpireBatches::class)->handle();

    expect($offer->fresh()->status)->toBe(OfferStatus::Closed)->and($t->fresh()->status)->toBe(TransferStatus::Cancelled)
        ->and($this->batch->fresh()->quantity)->toBe(0)->and($this->batch->fresh()->reserved_qty)->toBe(0);
});
