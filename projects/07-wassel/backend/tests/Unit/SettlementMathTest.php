<?php

use App\Actions\Settlements\CreateMerchantSettlement;
use App\Actions\Settlements\DriverCustody;
use App\Enums\FeePayer;
use App\Enums\OrderStatus;
use App\Models\Order;

/** Build an in-memory order (no database) with the fields the settlement math reads. */
function memOrder(string $status, int $cod, int $fee, string $payer, ?int $collected = null, int $returnFee = 0, int $commission = 0): Order
{
    $o = new Order;
    $o->forceFill([
        'status' => OrderStatus::from($status), 'cod_amount' => $cod, 'delivery_fee' => $fee, 'fee_payer' => FeePayer::from($payer),
        'collected_amount' => $collected, 'return_fee' => $returnFee, 'driver_commission' => $commission,
    ]);

    return $o;
}

it('amount to collect adds the fee only when the customer pays it', function () {
    expect(memOrder('assigned', 5000, 1000, 'customer')->amountToCollect())->toBe(6000)
        ->and(memOrder('assigned', 5000, 1000, 'merchant')->amountToCollect())->toBe(5000)
        ->and(memOrder('assigned', 0, 1000, 'customer')->amountToCollect())->toBe(1000);
});

it('merchant net per order', function () {
    expect(memOrder('delivered', 5000, 1000, 'customer', 6000)->merchantNet())->toBe(5000)
        ->and(memOrder('delivered', 5000, 1000, 'merchant', 5000)->merchantNet())->toBe(4000)
        ->and(memOrder('returned', 5000, 1000, 'customer', 0, 500)->merchantNet())->toBe(-500)
        ->and(memOrder('failed', 5000, 1000, 'customer')->merchantNet())->toBe(0)
        ->and(memOrder('on_the_way', 5000, 1000, 'customer')->merchantNet())->toBe(0);
});

it('company charge per order', function () {
    expect(memOrder('delivered', 1, 1000, 'merchant', 1)->companyCharge())->toBe(1000)
        ->and(memOrder('returned', 1, 1000, 'merchant', 0, 500)->companyCharge())->toBe(500)
        ->and(memOrder('failed', 1, 1000, 'merchant')->companyCharge())->toBe(0);
});

it('driver custody totals ignore unfinished orders', function () {
    $t = DriverCustody::totals([
        memOrder('delivered', 5000, 1000, 'customer', 6000, 0, 400),
        memOrder('delivered', 2000, 1000, 'merchant', 2000, 0, 400),
        memOrder('returned', 9000, 1000, 'customer', 0, 500, 200),
        memOrder('failed', 3000, 1000, 'customer'),
    ]);
    expect($t)->toBe(['orders' => 3, 'delivered' => 2, 'returned' => 1, 'collected' => 8000, 'fees' => 2500, 'commission' => 1000, 'expected' => 7000]);
});

it('a short collection lowers what the driver must hand over', function () {
    $t = DriverCustody::totals([memOrder('delivered', 5000, 1000, 'customer', 5500, 0, 400)]);
    expect($t['expected'])->toBe(5100);
});

it('merchant settlement totals', function () {
    $t = CreateMerchantSettlement::totals([
        memOrder('delivered', 5000, 1000, 'customer', 6000),
        memOrder('delivered', 3000, 1000, 'merchant', 3000),
        memOrder('returned', 8000, 1000, 'customer', 0, 500),
        memOrder('assigned', 100, 1000, 'customer'),
    ]);
    expect($t)->toBe(['orders' => 3, 'cod' => 8000, 'fees' => 1000, 'return_fees' => 500, 'payable' => 6500]);
});

it('a prepaid order with merchant-paid fee makes the merchant owe the fee', function () {
    expect(CreateMerchantSettlement::totals([memOrder('delivered', 0, 1200, 'merchant', 0)])['payable'])->toBe(-1200);
});
