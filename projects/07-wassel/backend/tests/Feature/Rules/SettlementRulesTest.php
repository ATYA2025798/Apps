<?php

use App\Actions\Orders\ReturnOrder;
use App\Actions\Settlements\CloseDriverSettlement;
use App\Actions\Settlements\CreateMerchantSettlement;
use App\Actions\Settlements\DriverCustody;
use App\Actions\Settlements\MarkMerchantSettlementPaid;
use App\Enums\DriverSettlementStatus;
use App\Enums\FeePayer;
use App\Enums\MerchantSettlementStatus;
use App\Enums\OrderStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\DriverSettlement;
use App\Support\Clock;

// Acceptance criterion: "حساب التسويات مغطى باختبارات (رسوم على الزبون/المتجر، فشل، إرجاع)".

it('fee paid by the customer: driver collects COD + fee, merchant gets the full COD', function () {
    $w = wassel(['default_fee_payer' => FeePayer::Customer]);
    $o = advance($w, makeOrder($w, 5000), OrderStatus::Delivered);

    expect($o->amountToCollect())->toBe(6000)
        ->and($o->collected_amount)->toBe(6000)
        ->and($o->driver_commission)->toBe(400)       // 40 % of 10 ₪
        ->and($o->merchantNet())->toBe(5000);

    $s = $w['driver']->openSettlement()->first();
    expect($s->collected_total)->toBe(6000)
        ->and($s->fees_total)->toBe(1000)
        ->and($s->driver_commission)->toBe(400)
        ->and($s->expected_handover)->toBe(5600);
});

it('fee paid by the merchant: driver collects only the COD, the fee is deducted from the merchant', function () {
    $w = wassel(['default_fee_payer' => FeePayer::Merchant]);
    $o = advance($w, makeOrder($w, 5000), OrderStatus::Delivered);

    expect($o->amountToCollect())->toBe(5000)
        ->and($o->collected_amount)->toBe(5000)
        ->and($o->merchantNet())->toBe(4000);
    expect($w['driver']->openSettlement()->first()->expected_handover)->toBe(4600);
});

it('the order can override the merchant default payer', function () {
    $w = wassel(['default_fee_payer' => FeePayer::Merchant]);
    $o = makeOrder($w, 3000, ['fee_payer' => 'customer']);
    expect($o->fee_payer)->toBe(FeePayer::Customer)->and($o->amountToCollect())->toBe(4000);
});

it('uses the merchant agreed fee instead of the zone fee', function () {
    $w = wassel(['fee_override' => 700]);
    expect(makeOrder($w)->delivery_fee)->toBe(700);
});

it('a prepaid order (COD 0) with the fee on the merchant collects nothing and owes the merchant a negative net', function () {
    $w = wassel(['default_fee_payer' => FeePayer::Merchant]);
    $o = advance($w, makeOrder($w, 0), OrderStatus::Delivered);
    expect($o->collected_amount)->toBe(0)->and($o->merchantNet())->toBe(-1000);
    expect($w['driver']->openSettlement()->first()->expected_handover)->toBe(-400);
});

it('a failed attempt adds nothing to the custody', function () {
    $w = wassel();
    $o = advance($w, makeOrder($w, 5000), OrderStatus::Failed);

    expect($o->status)->toBe(OrderStatus::Failed)
        ->and($o->attempts)->toBe(1)
        ->and($o->collected_amount)->toBeNull()
        ->and($o->driver_settlement_id)->toBeNull()
        ->and($w['driver']->openSettlement()->first())->toBeNull();
});

it('a returned order charges the merchant the return fee and gives the driver commission on it', function () {
    config(['wassel.return_fee_percent' => 50]);
    $w = wassel(['default_fee_payer' => FeePayer::Customer]);
    $o = advance($w, makeOrder($w, 5000), OrderStatus::Failed);
    $o = advance($w, $o, OrderStatus::Failed); // 2nd attempt → returned automatically

    expect($o->status)->toBe(OrderStatus::Returned)
        ->and($o->return_fee)->toBe(500)
        ->and($o->collected_amount)->toBe(0)
        ->and($o->driver_commission)->toBe(200)
        ->and($o->merchantNet())->toBe(-500)
        ->and($o->companyCharge())->toBe(500);

    $s = $w['driver']->openSettlement()->first();
    expect($s->collected_total)->toBe(0)->and($s->driver_commission)->toBe(200)->and($s->expected_handover)->toBe(-200);
});

it('driver custody totals mix delivered and returned orders', function () {
    $w = wassel(['default_fee_payer' => FeePayer::Customer]);
    advance($w, makeOrder($w, 5000), OrderStatus::Delivered);                    // collect 6000, commission 400
    advance($w, makeOrder($w, 2000, ['fee_payer' => 'merchant']), OrderStatus::Delivered); // collect 2000, commission 400
    $r = advance($w, makeOrder($w, 9000), OrderStatus::Failed);
    $r = app(ReturnOrder::class)->handle($r, $w['dispatcher']);                  // return fee 500, commission 200

    $s = $w['driver']->openSettlement()->first();
    expect($s->orders_count)->toBe(3)
        ->and($s->collected_total)->toBe(8000)
        ->and($s->fees_total)->toBe(2500)
        ->and($s->driver_commission)->toBe(1000)
        ->and($s->expected_handover)->toBe(7000);
});

it('closing the settlement records received cash and computes the shortage', function () {
    $w = wassel();
    advance($w, makeOrder($w, 5000), OrderStatus::Delivered);
    $s = $w['driver']->openSettlement()->first();

    $closed = app(CloseDriverSettlement::class)->handle($s, 5000, $w['dispatcher'], 'نقص 6 شيكل');
    expect($closed->status)->toBe(DriverSettlementStatus::Closed)
        ->and($closed->received_amount)->toBe(5000)
        ->and($closed->difference)->toBe(-600)
        ->and($closed->closed_by)->toBe($w['dispatcher']->id);

    expect(fn () => app(CloseDriverSettlement::class)->handle($closed, 5600, $w['dispatcher']))->toThrow(BusinessRuleException::class);
});

it('a surplus is a positive difference', function () {
    $w = wassel();
    advance($w, makeOrder($w, 5000), OrderStatus::Delivered);
    $closed = app(CloseDriverSettlement::class)->handle($w['driver']->openSettlement()->first(), 6000, $w['dispatcher']);
    expect($closed->difference)->toBe(400);
});

it('after closing, the next delivery opens a new settlement', function () {
    $w = wassel();
    advance($w, makeOrder($w), OrderStatus::Delivered);
    $first = $w['driver']->openSettlement()->first();
    app(CloseDriverSettlement::class)->handle($first, $first->expected_handover, $w['dispatcher']);

    advance($w, makeOrder($w, 1000), OrderStatus::Delivered);
    $second = $w['driver']->openSettlement()->first();
    expect($second->id)->not->toBe($first->id)->and($second->orders_count)->toBe(1)
        ->and(DriverSettlement::query()->count())->toBe(2);
});

it('an unclosed custody carries over to the next day', function () {
    $w = wassel();
    advance($w, makeOrder($w), OrderStatus::Delivered);
    $this->travel(1)->days();
    advance($w, makeOrder($w, 1000), OrderStatus::Delivered);

    $open = $w['driver']->openSettlement()->first();
    expect($open->orders_count)->toBe(2)->and($open->date->toDateString())->toBe('2026-12-17');
});

it('a collected amount different from the expected one needs a note', function () {
    $w = wassel();
    $o = advance($w, makeOrder($w, 5000), OrderStatus::OnTheWay);
    expect(fn () => advance($w, $o, OrderStatus::Delivered, ['collected_amount' => 5500]))->toThrow(BusinessRuleException::class);

    $o = advance($w, $o->refresh(), OrderStatus::Delivered, ['collected_amount' => 5500, 'note' => 'الزبون دفع 55 فقط']);
    expect($o->collected_amount)->toBe(5500);
    expect($w['driver']->openSettlement()->first()->collected_total)->toBe(5500);
});

it('merchant settlement includes only orders whose driver cash reached the company', function () {
    $w = wassel(['default_fee_payer' => FeePayer::Merchant]);
    advance($w, makeOrder($w, 5000), OrderStatus::Delivered);
    $today = Clock::today();

    expect(fn () => app(CreateMerchantSettlement::class)->handle($w['merchant'], $today, $today, $w['admin']))
        ->toThrow(BusinessRuleException::class);

    $s = $w['driver']->openSettlement()->first();
    app(CloseDriverSettlement::class)->handle($s, $s->expected_handover, $w['dispatcher']);

    $ms = app(CreateMerchantSettlement::class)->handle($w['merchant'], $today, $today, $w['admin']);
    expect($ms->orders_count)->toBe(1)
        ->and($ms->cod_collected)->toBe(5000)
        ->and($ms->fees_deducted)->toBe(1000)
        ->and($ms->return_fees)->toBe(0)
        ->and($ms->payable)->toBe(4000)
        ->and($ms->status)->toBe(MerchantSettlementStatus::Pending);
});

it('merchant settlement: customer-paid fees are not deducted, return fees are', function () {
    config(['wassel.return_fee_percent' => 50]);
    $w = wassel(['default_fee_payer' => FeePayer::Customer]);
    advance($w, makeOrder($w, 5000), OrderStatus::Delivered);
    advance($w, makeOrder($w, 3000, ['fee_payer' => 'merchant']), OrderStatus::Delivered);
    $r = advance($w, makeOrder($w, 8000), OrderStatus::Failed);
    advance($w, $r, OrderStatus::Failed);
    $s = $w['driver']->openSettlement()->first();
    app(CloseDriverSettlement::class)->handle($s, $s->expected_handover, $w['dispatcher']);

    $ms = app(CreateMerchantSettlement::class)->handle($w['merchant'], Clock::today(), Clock::today(), $w['admin']);
    expect($ms->orders_count)->toBe(3)
        ->and($ms->cod_collected)->toBe(8000)
        ->and($ms->fees_deducted)->toBe(1000)
        ->and($ms->return_fees)->toBe(500)
        ->and($ms->payable)->toBe(6500);
});

it('an order is never settled twice with a merchant, and the period filter applies', function () {
    $w = wassel();
    advance($w, makeOrder($w, 5000), OrderStatus::Delivered);
    $s = $w['driver']->openSettlement()->first();
    app(CloseDriverSettlement::class)->handle($s, $s->expected_handover, $w['dispatcher']);

    $yesterday = Clock::now()->subDay()->toDateString();
    expect(fn () => app(CreateMerchantSettlement::class)->handle($w['merchant'], $yesterday, $yesterday, $w['admin']))
        ->toThrow(BusinessRuleException::class);

    app(CreateMerchantSettlement::class)->handle($w['merchant'], Clock::today(), Clock::today(), $w['admin']);
    expect(fn () => app(CreateMerchantSettlement::class)->handle($w['merchant'], Clock::today(), Clock::today(), $w['admin']))
        ->toThrow(BusinessRuleException::class);
});

it('marks a merchant settlement paid once', function () {
    $w = wassel();
    advance($w, makeOrder($w, 5000), OrderStatus::Delivered);
    $s = $w['driver']->openSettlement()->first();
    app(CloseDriverSettlement::class)->handle($s, $s->expected_handover, $w['dispatcher']);
    $ms = app(CreateMerchantSettlement::class)->handle($w['merchant'], Clock::today(), Clock::today(), $w['admin']);

    $paid = app(MarkMerchantSettlementPaid::class)->handle($ms, 'TRX-1');
    expect($paid->status)->toBe(MerchantSettlementStatus::Paid)->and($paid->payment_reference)->toBe('TRX-1');
    expect(fn () => app(MarkMerchantSettlementPaid::class)->handle($paid))->toThrow(BusinessRuleException::class);
});

it('rejects an invalid period', function () {
    $w = wassel();
    expect(fn () => app(CreateMerchantSettlement::class)->handle($w['merchant'], '2026-12-10', '2026-12-01'))->toThrow(BusinessRuleException::class);
});

it('custody summary for the app', function () {
    $w = wassel();
    advance($w, makeOrder($w, 5000), OrderStatus::Delivered);
    advance($w, makeOrder($w, 1000), OrderStatus::Assigned);

    $sum = app(DriverCustody::class)->summary($w['driver']->refresh());
    expect($sum['cash_on_hand'])->toBe(6000)
        ->and($sum['to_hand_over'])->toBe(5600)
        ->and($sum['commission'])->toBe(400)
        ->and($sum['active_orders'])->toBe(1);
});
