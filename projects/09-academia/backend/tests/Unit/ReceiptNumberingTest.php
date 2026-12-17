<?php

use App\Actions\Payments\RecordPayment;
use App\Enums\PaymentMethod;
use App\Models\Installment;
use Carbon\CarbonImmutable;
use Database\Seeders\RolesSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Date;

// No RefreshDatabase wrapper transaction here: RecordPayment must be the outermost transaction,
// exactly as in production (a Filament action / API request), so the deadlock retry can be exercised.
uses(DatabaseMigrations::class);

beforeEach(function () {
    $this->seed(RolesSeeder::class);
    Date::setTestNow(CarbonImmutable::parse('2026-12-19 15:55', 'Asia/Gaza'));
    $this->a = academy();
});
afterEach(fn () => Date::setTestNow());

it('E2E: retries the payment transaction when MySQL picks it as deadlock victim (first receipt of a year)', function () {
    $failures = 0;
    Installment::updating(function () use (&$failures) {
        if ($failures++ === 0) {
            throw new QueryException('mysql', 'update installments ...', [], new PDOException(
                'SQLSTATE[40001]: Serialization failure: 1213 Deadlock found when trying to get lock; try restarting transaction'
            ));
        }
    });

    $paid = app(RecordPayment::class)->handle($this->a['enrollment']->installments[0], PaymentMethod::Cash, $this->a['registrar']);

    expect($failures)->toBe(2)->and($paid->receipt_no)->toBe('RC-2026-000001')
        ->and(Installment::whereNotNull('receipt_no')->count())->toBe(1);
});

it('E2E: numbers receipts by the local (Gaza) year, not the UTC year', function () {
    // 2027-01-01 00:30 in Gaza is still 2026-12-31 22:30 UTC.
    $paid = app(RecordPayment::class)->handle(
        $this->a['enrollment']->installments[0], PaymentMethod::Cash, $this->a['registrar'],
        CarbonImmutable::parse('2027-01-01 00:30', 'Asia/Gaza')->utc(),
    );
    expect($paid->receipt_no)->toBe('RC-2027-000001');
});
