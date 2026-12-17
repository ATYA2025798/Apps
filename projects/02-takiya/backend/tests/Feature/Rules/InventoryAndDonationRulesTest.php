<?php

use App\Actions\Donations\RecordDonation;
use App\Actions\Inventory\RecordInventoryMovement;
use App\Enums\MovementSource;
use App\Exceptions\BusinessRuleException;
use App\Models\Donor;
use App\Models\InventoryItem;
use App\Models\Setting;

it('adds and removes stock through movements and keeps exact decimals', function () {
    $item = InventoryItem::factory()->create(['quantity' => '10.000']);
    $mv = app(RecordInventoryMovement::class);
    $mv->handle(['item_id' => $item->id, 'type' => 'in', 'source' => 'purchase', 'quantity' => '0.1']);
    $mv->handle(['item_id' => $item->id, 'type' => 'in', 'source' => 'purchase', 'quantity' => '0.2']);
    $mv->handle(['item_id' => $item->id, 'type' => 'out', 'source' => 'batch_usage', 'quantity' => '5.3']);

    expect($item->refresh()->quantity)->toBe('5.000')->and($item->movements()->count())->toBe(3);
});

it('refuses to take out more than is in stock', function () {
    $item = InventoryItem::factory()->create(['quantity' => '2.000']);
    expect(fn () => app(RecordInventoryMovement::class)->handle(['item_id' => $item->id, 'type' => 'out', 'source' => 'batch_usage', 'quantity' => 3]))
        ->toThrow(BusinessRuleException::class);
    expect($item->refresh()->quantity)->toBe('2.000');
});

it('validates movement direction against its source and quantity sign', function (string $type, string $source, $qty) {
    $item = InventoryItem::factory()->create();
    expect(fn () => app(RecordInventoryMovement::class)->handle(['item_id' => $item->id, 'type' => $type, 'source' => $source, 'quantity' => $qty]))
        ->toThrow(BusinessRuleException::class);
})->with([['in', 'batch_usage', 1], ['out', 'purchase', 1], ['out', 'donation', 1], ['in', 'purchase', 0], ['in', 'adjustment', -2]]);

it('flags items at or below their alert threshold', function () {
    $low = InventoryItem::factory()->create(['quantity' => '20.000', 'alert_threshold' => '20.000']);
    InventoryItem::factory()->create(['quantity' => '20.001', 'alert_threshold' => '20.000']);
    expect($low->isLow())->toBeTrue()->and(InventoryItem::query()->low()->pluck('id')->all())->toBe([$low->id]);
});

it('records cash donations with an ILS snapshot using the configured rate', function () {
    Setting::put('usd_to_ils', '3.650000');
    $d = app(RecordDonation::class)->handle(['donor_id' => Donor::factory()->create()->id, 'type' => 'cash', 'currency' => 'USD', 'amount_minor' => 10000]);
    expect($d->rate_to_ils)->toBe('3.650000')->and($d->amount_ils_minor)->toBe(36500);
});

it('turns an in-kind donation into a stock-in movement', function () {
    $item = InventoryItem::factory()->create(['quantity' => '1.000']);
    $d = app(RecordDonation::class)->handle(['donor_id' => Donor::factory()->create()->id, 'type' => 'in_kind', 'item_id' => $item->id, 'quantity' => '50']);

    expect($item->refresh()->quantity)->toBe('51.000')
        ->and($d->movement->source)->toBe(MovementSource::Donation)
        ->and($d->amount_ils_minor)->toBeNull();
});

it('rejects empty donations', function (array $data) {
    expect(fn () => app(RecordDonation::class)->handle($data + ['donor_id' => Donor::factory()->create()->id]))
        ->toThrow(BusinessRuleException::class);
})->with([[['type' => 'cash', 'currency' => 'ILS', 'amount_minor' => 0]], [['type' => 'in_kind', 'quantity' => 3]]]);
