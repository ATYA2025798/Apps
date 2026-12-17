<?php

use App\Actions\Batches\AdvanceBatch;
use App\Actions\Batches\SaveAllocations;
use App\Actions\Claims\SyncClaims;
use App\Enums\BatchStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\CookingBatch;
use App\Models\DistributionPoint;

it('refuses allocations whose total exceeds the cooked portions', function () {
    $batch = CookingBatch::factory()->create(['portions_cooked' => 100]);
    [$a, $b] = DistributionPoint::factory()->count(2)->create();

    expect(fn () => app(SaveAllocations::class)->handle($batch, [$a->id => 60, $b->id => 41]))
        ->toThrow(BusinessRuleException::class);

    app(SaveAllocations::class)->handle($batch, [$a->id => 60, $b->id => 40]);
    expect($batch->allocations()->sum('portions'))->toBe(100);
});

it('replaces allocations and drops points set to zero', function () {
    $batch = CookingBatch::factory()->create(['portions_cooked' => 100]);
    [$a, $b] = DistributionPoint::factory()->count(2)->create();
    app(SaveAllocations::class)->handle($batch, [$a->id => 50, $b->id => 50]);
    app(SaveAllocations::class)->handle($batch, [$a->id => 70, $b->id => 0]);

    expect($batch->allocations()->pluck('portions', 'point_id')->all())->toBe([$a->id => 70]);
});

it('rejects unknown points in allocations', function () {
    $batch = CookingBatch::factory()->create(['portions_cooked' => 100]);
    expect(fn () => app(SaveAllocations::class)->handle($batch, [99999 => 10]))->toThrow(BusinessRuleException::class);
});

it('moves batches only forward one step at a time', function () {
    $batch = CookingBatch::factory()->create();
    expect(fn () => app(AdvanceBatch::class)->handle($batch, BatchStatus::Distributing))->toThrow(BusinessRuleException::class);
    app(AdvanceBatch::class)->handle($batch, BatchStatus::Cooking);
    expect($batch->status)->toBe(BatchStatus::Cooking)
        ->and(fn () => app(AdvanceBatch::class)->handle($batch, BatchStatus::Planned))->toThrow(BusinessRuleException::class);
});

it('needs allocations before distribution starts', function () {
    $batch = CookingBatch::factory()->create(['status' => 'cooking']);
    expect(fn () => app(AdvanceBatch::class)->handle($batch, BatchStatus::Distributing))->toThrow(BusinessRuleException::class);
});

it('does not allow editing allocations of a closed batch', function () {
    $f = field();
    app(AdvanceBatch::class)->handle($f['batch'], BatchStatus::Closed);
    expect(fn () => app(SaveAllocations::class)->handle($f['batch'], [$f['point']->id => 10]))->toThrow(BusinessRuleException::class);
});

it('computes cooked, distributed, remaining and cost per portion when closing', function () {
    $f = field();
    $f['batch']->update(['portions_cooked' => 300, 'total_cost_minor' => 150000]);
    // members 2 → 1 portion, 5 → 2, 9 → 3
    app(SyncClaims::class)->handle($f['distributor'], $f['households']->map(fn ($h) => claimPayload($f, $h))->all());

    $batch = app(AdvanceBatch::class)->handle($f['batch']->refresh(), BatchStatus::Closed);

    expect($batch->portions_distributed)->toBe(6)
        ->and($batch->portions_remaining)->toBe(294)
        ->and($batch->cost_per_portion_minor)->toBe(500)
        ->and($batch->closed_at)->not->toBeNull();
});
