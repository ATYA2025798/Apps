<?php

use App\Actions\Orders\CancelOrder;
use App\Actions\Settlements\CloseDriverSettlement;
use App\Actions\Settlements\CreateMerchantSettlement;
use App\Enums\DriverStatus;
use App\Enums\OrderStatus;
use App\Exceptions\BusinessRuleException;
use App\Filament\Resources\DriverSettlements\Pages\ListDriverSettlements;
use App\Filament\Resources\MerchantSettlements\Pages\ListMerchantSettlements;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Models\Driver;
use App\Queries\Reports;
use App\Support\Clock;
use Livewire\Livewire;

// Flaws found by living a working day as the courier, the dispatcher and the merchant (2026-12-22).

function closeCustody(array $w, ?int $received = null)
{
    $s = $w['driver']->openSettlement()->first();

    return app(CloseDriverSettlement::class)->handle($s, $received ?? $s->expected_handover, $w['dispatcher']);
}

it('a delivery synced after the cash was handed over is not asked from the driver twice', function () {
    $w = wassel();
    advance($w, makeOrder($w, 5000), OrderStatus::Delivered);           // to hand over 5600
    $late = advance($w, makeOrder($w, 3000), OrderStatus::OnTheWay);    // delivered offline at 10:00: 3600 more
    $at = now()->toIso8601String();
    $this->travel(30)->minutes();
    $closed = closeCustody($w, 9200);
    expect($closed->difference)->toBe(3600);

    advance($w, $late, OrderStatus::Delivered, ['happened_at' => $at]);

    expect($closed->refresh()->difference)->toBe(0)
        ->and($closed->orders_count)->toBe(2)
        ->and($w['driver']->openSettlement()->first())->toBeNull();
});

it('a late delivery whose cash was not handed over opens a new custody', function () {
    $w = wassel();
    advance($w, makeOrder($w, 5000), OrderStatus::Delivered);
    $late = advance($w, makeOrder($w, 3000), OrderStatus::OnTheWay);
    $at = now()->toIso8601String();
    $this->travel(30)->minutes();
    $closed = closeCustody($w);

    advance($w, $late, OrderStatus::Delivered, ['happened_at' => $at]);
    expect($closed->refresh()->difference)->toBe(0)
        ->and($w['driver']->openSettlement()->first()->expected_handover)->toBe(3600);
});

it('an order whose cash arrived after its week was settled is paid with the next settlement', function () {
    $w = wassel();
    $late = advance($w, makeOrder($w, 7000), OrderStatus::Delivered);
    $day1 = Clock::today();
    $this->travel(1)->days();
    closeCustody($w);

    $s = app(CreateMerchantSettlement::class)->handle($w['merchant'], Clock::today(), Clock::today(), $w['admin']);
    expect($s->payable)->toBe(7000)->and($late->refresh()->merchant_settlement_id)->toBe($s->id)->and($day1)->not->toBe(Clock::today());
});

it('warns the admin about older orders the chosen dates skipped', function () {
    $w = wassel();
    advance($w, makeOrder($w, 7000), OrderStatus::Delivered);
    closeCustody($w);
    $this->travel(3)->days();
    advance($w, makeOrder($w, 1000), OrderStatus::Delivered);
    closeCustody($w);

    Livewire::actingAs($w['admin'])->test(ListMerchantSettlements::class)
        ->callAction('createSettlement', ['merchant_id' => $w['merchant']->id, 'from' => Clock::today(), 'to' => Clock::today()])
        ->assertHasNoActionErrors()
        ->assertNotified(__('admin.notify.merchant_left_behind', ['count' => 1, 'name' => $w['merchant']->name, 'from' => Clock::today(), 'amount' => '70.00 ₪']));
});

it('a day of prepaid orders: the company pays the driver and the settlement matches', function () {
    $w = wassel();
    advance($w, makeOrder($w, 0, ['fee_payer' => 'merchant']), OrderStatus::Delivered);
    $s = $w['driver']->openSettlement()->first();
    expect(fn () => app(CloseDriverSettlement::class)->handle($s, -401, $w['dispatcher']))->toThrow(BusinessRuleException::class);

    Livewire::actingAs($w['dispatcher'])->test(ListDriverSettlements::class)
        ->callTableAction('close', $s, ['received' => -4])->assertHasNoTableActionErrors();
    expect($s->refresh()->difference)->toBe(0)->and($s->received_amount)->toBe(-400);
});

it('a cash amount that does not match needs a reason (one zero too many)', function () {
    $w = wassel();
    advance($w, makeOrder($w, 5000), OrderStatus::Delivered);
    $s = $w['driver']->openSettlement()->first();
    $page = fn () => Livewire::actingAs($w['dispatcher'])->test(ListDriverSettlements::class);

    $page()->callTableAction('close', $s, ['received' => 560])->assertHasTableActionErrors(['notes']);
    expect($s->refresh()->isOpen())->toBeTrue();
    $page()->callTableAction('close', $s, ['received' => 56])->assertHasNoTableActionErrors();
    expect($s->refresh()->isOpen())->toBeFalse();
});

it('the settlement page shows the order that was paid short and why', function () {
    $w = wassel();
    advance($w, makeOrder($w, 5000), OrderStatus::Delivered, ['collected_amount' => 4000, 'note' => 'لم يكن معه غيرها']);
    $this->actingAs($w['dispatcher'])->get('/admin/driver-settlements/'.$w['driver']->openSettlement()->first()->id)
        ->assertOk()->assertSee('60.00 ₪')->assertSee('لم يكن معه غيرها');
});

it('a failed attempt is counted on the driver who made it, not on the one who delivered later', function () {
    $w = wassel();
    $o = advance($w, makeOrder($w), OrderStatus::Failed);
    $second = Driver::factory()->withUser()->create(['name' => 'سائق ثانٍ', 'commission_percent' => 40]);
    advance(['driver' => $second, 'driverUser' => $second->user] + $w, $o, OrderStatus::Delivered);

    $rows = collect((new Reports(Clock::today(), Clock::today()))->byDriver())->keyBy('name');
    expect($rows[$w['driver']->name]['failed_attempts'])->toBe(1)
        ->and($rows['سائق ثانٍ']['failed_attempts'])->toBe(0)
        ->and($rows['سائق ثانٍ']['delivered'])->toBe(1);
});

it('cancelling frees the driver and tells the customer the order was cancelled', function () {
    $w = wassel();
    $o = advance($w, makeOrder($w), OrderStatus::Assigned);
    Livewire::actingAs($w['dispatcher'])->test(ListOrders::class)->callTableAction('delete', $o);

    expect($o->refresh()->trashed())->toBeTrue()->and($w['driver']->refresh()->status)->toBe(DriverStatus::Available);
    $this->withHeader('Accept-Language', 'ar')->get('/t/'.$o->tracking_token)->assertOk()->assertSee('أُلغي هذا الطلب');
    $d = $this->getJson('/api/v1/track/'.$o->tracking_token)->assertOk()->json('data');
    expect($d['status'])->toBe('cancelled')->and($d['driver'])->toBeNull()->and($d['amount_to_pay'])->toBeNull();
});

it('an order the driver picked up meanwhile cannot be cancelled from a stale screen', function () {
    $w = wassel();
    $stale = advance($w, makeOrder($w), OrderStatus::Assigned);
    advance($w, $stale->fresh(), OrderStatus::PickedUp);
    expect(fn () => app(CancelOrder::class)->handle($stale))->toThrow(BusinessRuleException::class);
});

it('the WhatsApp text does not claim the order is on the way', function () {
    expect(__('wassel.share_text', [], 'ar'))->not->toContain('في الطريق');
});
