<?php

/*
 * Spec 11 §8 — each acceptance criterion maps to a test here.
 */

use App\Actions\Dispense\RecordDispense;
use App\Actions\Exchange\CreateOffer;
use App\Actions\Exchange\TransferFlow;
use App\Models\AvailabilityAlert;
use App\Models\Batch;
use App\Models\Dispense;
use App\Models\Pharmacy;
use App\Models\StockConflict;
use App\Models\StockMovement;
use App\Queries\ExpiryReport;

beforeEach(fn () => $this->n = network());

it('AC1: a dispense covering two batches takes the earliest expiry first, and an expired batch is never dispensed', function () {
    $expired = expiredBatch($this->n['a'], $this->n['panadolish'], 50);
    $first = receive($this->n['pharmA'], $this->n['panadolish'], 3, 20);
    $second = receive($this->n['pharmA'], $this->n['panadolish'], 10, 200);

    $d = app(RecordDispense::class)->handle($this->n['pharmA'], dispensePayload([[$this->n['panadolish'], 5]]))['dispense'];

    expect($first->fresh()->quantity)->toBe(0)->and($second->fresh()->quantity)->toBe(8)->and($expired->fresh()->quantity)->toBe(50)
        ->and($d->items->pluck('batch_id')->all())->toBe([$first->id, $second->id]);
});

it('AC2: 200 offline dispenses sync idempotently with no negative quantities, and over-sales show as conflicts', function () {
    $b1 = receive($this->n['pharmA'], $this->n['panadolish'], 100, 60);
    $b2 = receive($this->n['pharmA'], $this->n['panadolish'], 50, 300);
    $amox = receive($this->n['pharmA'], $this->n['amox'], 20, 300);
    $this->actingAs($this->n['pharmA'], 'sanctum');

    $payloads = [];
    for ($i = 0; $i < 200; $i++) {
        $items = $i % 2 ? [[$this->n['panadolish'], 1], [$this->n['amox'], 1]] : [[$this->n['panadolish'], 1]];
        $payloads[] = dispensePayload($items, ['created_offline' => true, 'dispensed_at' => now()->subMinutes(300 - $i)->toIso8601String()]);
    }
    // demand: 200 panadolish (stock 150) + 100 amox (stock 20)
    $first = $this->postJson('/api/v1/pharmacy/dispenses/batch', ['dispenses' => array_slice($payloads, 0, 120)])->assertOk();
    $second = $this->postJson('/api/v1/pharmacy/dispenses/batch', ['dispenses' => $payloads])->assertOk(); // retry everything

    expect(collect($first->json('results'))->pluck('status')->unique()->all())->toBe(['created'])
        ->and(collect($second->json('results'))->countBy('status')->all())->toBe(['duplicate' => 120, 'created' => 80])
        ->and(Dispense::count())->toBe(200)
        ->and(Batch::where('quantity', '<', 0)->count())->toBe(0)
        ->and($b1->fresh()->quantity + $b2->fresh()->quantity)->toBe(0)
        ->and($amox->fresh()->quantity)->toBe(0)
        ->and(StockConflict::where('kind', 'insufficient')->sum(DB::raw('requested_qty - fulfilled_qty')))->toEqual(50 + 80)
        ->and(Dispense::where('has_conflict', true)->count())->toBeGreaterThan(0);
    // ledger: every batch quantity equals the sum of its movements
    foreach (Batch::all() as $b) {
        expect((int) StockMovement::where('batch_id', $b->id)->sum('quantity'))->toBe($b->quantity);
    }
});

it('AC3: public search reveals no quantities and no hidden pharmacies, and alternatives share ingredient and strength', function () {
    // Distinctive quantities: short numbers like 37 can appear by chance in a random phone number or coordinate.
    receive($this->n['pharmA'], $this->n['panadolish'], 7319);
    receive($this->n['ownerC'], $this->n['panadolish'], 8642);
    receive($this->n['pharmB'], $this->n['generic'], 2);

    // The factory's random phones can hold 37 or 99 themselves.
    Pharmacy::query()->update(['phone' => '082000000']);

    $avail = $this->getJson("/api/v1/medicines/{$this->n['panadolish']->id}/availability")->assertOk();
    $body = $avail->getContent();
    expect($avail->json('data'))->toHaveCount(1)
        ->and($body)->not->toContain('7319')->not->toContain('8642')->not->toContain('"quantity"')->not->toContain($this->n['hidden']->name)
        ->and($avail->json('data.0.availability'))->toBe('available');

    $search = $this->getJson('/api/v1/medicines/search?q=سيفاليكس')->getContent();
    expect($search)->not->toContain('"quantity"')->not->toContain('price');

    $alts = $this->getJson("/api/v1/medicines/{$this->n['panadolish']->id}/alternatives")->assertOk()->json('data');
    foreach ($alts as $alt) {
        expect($alt['active_ingredient']['id'])->toBe($this->n['panadolish']->active_ingredient_id)
            ->and(str_replace(' ', '', $alt['strength']))->toBe('500mg');
    }
    expect(collect($alts)->pluck('id'))->not->toContain($this->n['other_strength']->id)->not->toContain($this->n['amox']->id);
});

it('AC4: a full exchange cycle moves the quantity between two pharmacies keeping batch number and expiry', function () {
    $src = receive($this->n['pharmA'], $this->n['amox'], 30, 150, ['batch_no' => 'LOT-2027']);
    $offer = app(CreateOffer::class)->handle($this->n['ownerA'], ['batch_id' => $src->id, 'quantity' => 12, 'price_minor' => 650, 'reason' => 'near_expiry']);
    $flow = app(TransferFlow::class);
    $t = $flow->request($this->n['ownerB'], $offer, 12);
    $flow->accept($this->n['ownerA'], $t);
    $flow->ship($this->n['ownerA'], $t);
    $flow->receive($this->n['ownerB'], $t);

    $dest = Batch::where('pharmacy_id', $this->n['b']->id)->sole();
    expect($src->fresh()->quantity)->toBe(18)->and($dest->quantity)->toBe(12)
        ->and($dest->batch_no)->toBe('LOT-2027')->and($dest->expiry_date->equalTo($src->expiry_date))->toBeTrue()
        ->and($src->fresh()->quantity + $dest->quantity)->toBe(30);
});

it('AC5: the at-risk (expiring) report is correct in value', function () {
    receive($this->n['pharmA'], $this->n['amox'], 10, 20, ['purchase_price_minor' => 1200, 'sale_price_minor' => 1500]);  // d30: 12,000
    receive($this->n['pharmA'], $this->n['amox'], 4, 75, ['purchase_price_minor' => 2500, 'sale_price_minor' => 3000]);   // d90: 10,000
    receive($this->n['pharmA'], $this->n['amox'], 50, 200, ['purchase_price_minor' => 900, 'sale_price_minor' => 1100]);  // outside window
    receive($this->n['pharmB'], $this->n['amox'], 7, 10, ['purchase_price_minor' => 1000, 'sale_price_minor' => 1000]);   // other pharmacy

    $s = app(ExpiryReport::class)->summary($this->n['ownerA'], 90);
    expect($s['at_risk_cost_minor'])->toBe(22_000)->and($s['d30_cost_minor'])->toBe(12_000)->and($s['d90_cost_minor'])->toBe(10_000)
        ->and($s['at_risk_sale_minor'])->toBe(10 * 1500 + 4 * 3000)->and($s['at_risk_packs'])->toBe(14)->and($s['batches'])->toBe(2);
    expect(app(ExpiryReport::class)->summary($this->n['admin'], 90)['at_risk_cost_minor'])->toBe(29_000);
});

it('AC6: a pharmacist never sees another pharmacy\'s data, and a patient only their own alerts', function () {
    $bA = receive($this->n['pharmA'], $this->n['amox'], 10);
    receive($this->n['pharmB'], $this->n['amox'], 10);
    app(RecordDispense::class)->handle($this->n['pharmB'], dispensePayload([[$this->n['amox'], 1]]));
    $theirAlert = AvailabilityAlert::query()->create(['user_id' => patient()->id, 'medicine_id' => $this->n['amox']->id]);
    AvailabilityAlert::query()->create(['user_id' => $this->n['patient']->id, 'medicine_id' => $this->n['amox']->id]);

    $this->actingAs($this->n['pharmA'], 'sanctum');
    expect(collect($this->getJson('/api/v1/pharmacy/catalog')->json('batches'))->pluck('id')->all())->toBe([$bA->id]);
    $this->getJson('/api/v1/pharmacy/dispenses')->assertJsonCount(0, 'data');
    $this->getJson('/api/v1/pharmacy/dispenses/'.Dispense::sole()->id)->assertForbidden();
    $this->getJson('/api/v1/pharmacy/expiry-alerts')->assertJsonCount(0, 'data');

    $this->actingAs($this->n['patient'], 'sanctum');
    $this->getJson('/api/v1/availability-alerts')->assertOk()->assertJsonCount(1, 'data');
    $this->deleteJson("/api/v1/availability-alerts/{$theirAlert->id}")->assertForbidden();
    $this->getJson('/api/v1/pharmacy/catalog')->assertForbidden();
});
