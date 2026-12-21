<?php

/*
 * Regression tests for the issues found in the independent review (2026-12-21):
 * client-set prices, racing duplicate client_uuids, price changes through a receipt, a stalled catalog cursor,
 * late exchange steps on an expiring lot, the Gaza-midnight expiry boundary, deactivated tokens and offer scoping.
 */

use App\Actions\Dispense\RecordDispense;
use App\Actions\Exchange\CreateOffer;
use App\Actions\Exchange\TransferFlow;
use App\Exceptions\BusinessRuleException;
use App\Filament\Resources\ExchangeOffers\ExchangeOfferResource;
use App\Models\Batch;
use App\Models\Dispense;
use App\Support\Clock;
use Carbon\CarbonImmutable;
use Illuminate\Database\Events\TransactionRolledBack;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

beforeEach(function () {
    $this->n = network();
});

it('prices every line from the batch, never from the price the app sent', function () {
    receive($this->n['pharmA'], $this->n['panadolish'], 10);
    $payload = dispensePayload([[$this->n['panadolish'], 2]]);
    $payload['items'][0]['unit_price_minor'] = 0;

    $d = app(RecordDispense::class)->handle($this->n['pharmA'], $payload)['dispense'];

    expect($d->total_minor)->toBe(2 * 1500)->and($d->items->first()->unit_price_minor)->toBe(1500);
});

it('answers a racing duplicate client_uuid as a duplicate instead of failing', function () {
    receive($this->n['pharmA'], $this->n['panadolish'], 10);
    $payload = dispensePayload([[$this->n['panadolish'], 1]], ['created_offline' => true]);

    // Simulate the other request winning the race: our pre-check saw nothing, then the competitor's row appears.
    // Inside our transaction it makes the insert hit the unique index; after our rollback it is put back,
    // as the competitor's committed row would be.
    $row = null;
    Dispense::creating(function (Dispense $d) use (&$row) {
        if ($row !== null) {
            return;
        }
        $row = array_merge($d->getAttributes(), ['number' => 'RACE-1', 'total_minor' => 0, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('dispenses')->insert($row);
    });
    $restored = false;
    Event::listen(TransactionRolledBack::class, function () use (&$row, &$restored) {
        if ($row !== null && ! $restored) {
            $restored = true;
            DB::table('dispenses')->insert($row);
        }
    });

    $res = app(RecordDispense::class)->handle($this->n['pharmA'], $payload);

    expect($res['duplicate'])->toBeTrue()
        ->and($res['dispense']->number)->toBe('RACE-1')
        ->and(Dispense::query()->where('client_uuid', $payload['client_uuid'])->count())->toBe(1);
});

it('lets only the owner change prices when topping up an existing lot', function () {
    $b = receive($this->n['pharmA'], $this->n['panadolish'], 5, 200, ['batch_no' => 'LOT-1']);

    receive($this->n['pharmA'], $this->n['panadolish'], 1, $b->expiry_date->toDateString(),
        ['batch_no' => 'LOT-1', 'purchase_price_minor' => 1, 'sale_price_minor' => 1]);
    expect($b->fresh()->sale_price_minor)->toBe(1500)->and($b->fresh()->quantity)->toBe(6);

    receive($this->n['ownerA'], $this->n['panadolish'], 1, $b->expiry_date->toDateString(),
        ['batch_no' => 'LOT-1', 'purchase_price_minor' => 1100, 'sale_price_minor' => 1700]);
    expect($b->fresh()->sale_price_minor)->toBe(1700)->and($b->fresh()->quantity)->toBe(7);
});

it('pages the catalog through many rows that share one updated_at without looping', function () {
    $stamp = now()->subHour()->startOfSecond();
    $batches = Batch::factory()->count(130)->create(['pharmacy_id' => $this->n['a']->id, 'medicine_id' => $this->n['panadolish']->id]);
    Batch::query()->whereKey($batches->pluck('id'))->update(['updated_at' => $stamp]);
    $this->actingAs($this->n['pharmA'], 'sanctum');

    $seen = [];
    $cursor = null;
    for ($page = 0; $page < 10; $page++) {
        $res = $this->getJson('/api/v1/pharmacy/catalog?limit=50'.($cursor ? '&cursor='.$cursor : ''))->assertOk();
        $seen = array_merge($seen, array_column($res->json('batches'), 'id'));
        $cursor = $res->json('next_cursor');
        if (! $res->json('has_more')) {
            break;
        }
    }

    expect($page)->toBeLessThan(5)
        ->and(array_values(array_unique($seen)))->toEqualCanonicalizing($batches->pluck('id')->all());
});

it('rejects a malformed catalog cursor', function () {
    $this->actingAs($this->n['pharmA'], 'sanctum');
    $this->getJson('/api/v1/pharmacy/catalog?cursor=not-json')->assertStatus(422);
});

it('refuses to accept a request once the lot is closer than 30 days to expiry', function () {
    $batch = receive($this->n['pharmA'], $this->n['amox'], 20, 60);
    $offer = app(CreateOffer::class)->handle($this->n['ownerA'], ['batch_id' => $batch->id, 'quantity' => 10, 'price_minor' => 800, 'reason' => 'surplus']);
    $t = app(TransferFlow::class)->request($this->n['ownerB'], $offer, 4);

    $this->travel(25)->days(); // offer ends after 30 days, lot now 35 days out → still fine
    $this->travel(10)->days(); // lot now 25 days out

    expect(fn () => app(TransferFlow::class)->accept($this->n['ownerA'], $t))->toThrow(BusinessRuleException::class);
    expect($batch->fresh()->reserved_qty)->toBe(0);
});

it('refuses to ship an accepted transfer whose lot has expired', function () {
    $batch = receive($this->n['pharmA'], $this->n['amox'], 20, 40);
    $offer = app(CreateOffer::class)->handle($this->n['ownerA'], ['batch_id' => $batch->id, 'quantity' => 10, 'price_minor' => 800, 'reason' => 'surplus']);
    $flow = app(TransferFlow::class);
    $t = $flow->accept($this->n['ownerA'], $flow->request($this->n['ownerB'], $offer, 4));

    $this->travel(45)->days();

    expect(fn () => $flow->ship($this->n['ownerA'], $t))->toThrow(BusinessRuleException::class);
    expect($batch->fresh()->quantity)->toBe(20);
});

it('uses the Gaza calendar date for expiry, not the UTC one', function () {
    // 23:30 UTC on 20 Dec is already 01:30 on 21 Dec in Gaza.
    $this->travelTo(CarbonImmutable::parse('2026-12-20 23:30:00', 'UTC'));
    $b = Batch::factory()->create(['pharmacy_id' => $this->n['a']->id, 'medicine_id' => $this->n['panadolish']->id,
        'expiry_date' => '2026-12-20', 'quantity' => 5]);

    expect(Clock::today()->toDateString())->toBe('2026-12-21')
        ->and($b->fresh()->isExpired())->toBeTrue()
        ->and(Batch::query()->whereKey($b->id)->fefo()->exists())->toBeFalse();
});

it('revokes every API token when an account is deactivated', function () {
    $u = $this->n['pharmA'];
    $u->createToken('app');
    $u->createToken('tablet');
    expect($u->tokens()->count())->toBe(2);

    $u->update(['is_active' => false]);

    expect($u->tokens()->count())->toBe(0);
});

it('shows an owner only open offers plus their own in the dashboard list', function () {
    $mine = receive($this->n['pharmB'], $this->n['amox'], 20, 90);
    $theirs = receive($this->n['pharmA'], $this->n['amox'], 20, 90);
    $myOffer = app(CreateOffer::class)->handle($this->n['ownerB'], ['batch_id' => $mine->id, 'quantity' => 5, 'price_minor' => 1, 'reason' => 'surplus']);
    $open = app(CreateOffer::class)->handle($this->n['ownerA'], ['batch_id' => $theirs->id, 'quantity' => 5, 'price_minor' => 1, 'reason' => 'surplus']);
    $closed = app(CreateOffer::class)->handle($this->n['ownerA'], ['batch_id' => $theirs->id, 'quantity' => 5, 'price_minor' => 1, 'reason' => 'surplus']);
    $closed->update(['status' => 'closed']);
    $myOffer->update(['status' => 'closed']);

    $this->actingAs($this->n['ownerB']);
    $ids = ExchangeOfferResource::getEloquentQuery()->pluck('id')->all();

    expect($ids)->toContain($myOffer->id)->toContain($open->id)->not->toContain($closed->id);
});
