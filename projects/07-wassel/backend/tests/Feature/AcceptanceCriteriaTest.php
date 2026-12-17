<?php

use App\Actions\Drivers\RecordDriverLocation;
use App\Actions\Settlements\CloseDriverSettlement;
use App\Actions\Settlements\CreateMerchantSettlement;
use App\Enums\FeePayer;
use App\Enums\OrderStatus;
use App\Support\Clock;

/*
 * docs/specs/07-wassel.md §8 — each acceptance criterion mapped to an end-to-end test.
 * (Detailed cases: tests/Feature/Rules/*, tests/Feature/Web/TrackingPageTest.php, tests/Unit/SettlementMathTest.php.)
 */

it('[AC1] settlements are computed for customer-paid fee, merchant-paid fee, failure and return', function () {
    config(['wassel.return_fee_percent' => 50]);
    $w = wassel(['default_fee_payer' => FeePayer::Customer]);
    advance($w, makeOrder($w, 5000), OrderStatus::Delivered);                                  // customer pays: collect 60, net 50
    advance($w, makeOrder($w, 4000, ['fee_payer' => 'merchant']), OrderStatus::Delivered);     // merchant pays: collect 40, net 30
    $failed = advance($w, makeOrder($w, 3000), OrderStatus::Failed);                            // failure: nothing
    $returned = advance($w, makeOrder($w, 9000), OrderStatus::Failed);
    advance($w, $returned, OrderStatus::Failed);                                                // return: −5 merchant

    $s = $w['driver']->openSettlement()->first();
    expect($s->collected_total)->toBe(10000)
        ->and($s->driver_commission)->toBe(400 + 400 + 200)
        ->and($s->expected_handover)->toBe(9000)
        ->and($failed->refresh()->driver_settlement_id)->toBeNull();

    $closed = app(CloseDriverSettlement::class)->handle($s, 8900, $w['dispatcher']);
    expect($closed->difference)->toBe(-100);

    $ms = app(CreateMerchantSettlement::class)->handle($w['merchant'], Clock::today(), Clock::today(), $w['admin']);
    expect($ms->orders_count)->toBe(3)->and($ms->cod_collected)->toBe(9000)->and($ms->fees_deducted)->toBe(1000)
        ->and($ms->return_fees)->toBe(500)->and($ms->payable)->toBe(7500);
});

it('[AC2] the tracking page does not reveal the customer phone or full address', function () {
    $w = wassel();
    $o = makeOrder($w, 1000, ['customer_phone' => '0597000123', 'address_description' => 'عمارة السرو، الطابق السابع، شقة 21']);
    $o = advance($w, $o, OrderStatus::OnTheWay);
    app(RecordDriverLocation::class)->handle($w['driver']->refresh(), 31.5, 34.45);

    foreach ([$this->get('/t/'.$o->tracking_token)->getContent(), $this->getJson('/api/v1/track/'.$o->tracking_token)->getContent()] as $body) {
        $decoded = json_decode($body) ? json_encode(json_decode($body), JSON_UNESCAPED_UNICODE) : $body;
        expect($decoded)->not->toContain('0597000123')->not->toContain('عمارة السرو')->not->toContain('شقة 21');
    }
});

it('[AC3] location tracking stops automatically outside on_the_way', function () {
    $w = wassel();
    $o = advance($w, makeOrder($w), OrderStatus::PickedUp);
    $record = app(RecordDriverLocation::class);
    expect($record->handle($w['driver']->refresh(), 31.5, 34.45)['tracking'])->toBeFalse();

    $o = advance($w, $o, OrderStatus::OnTheWay);
    expect($record->handle($w['driver']->refresh(), 31.5, 34.45)['tracking'])->toBeTrue();

    advance($w, $o, OrderStatus::Delivered);
    expect($record->handle($w['driver']->refresh(), 31.51, 34.46)['tracking'])->toBeFalse()
        ->and($w['driver']->refresh()->last_lat)->toBeNull();
});
