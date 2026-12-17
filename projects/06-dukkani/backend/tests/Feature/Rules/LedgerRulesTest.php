<?php

use App\Actions\Ledger\RecordAdjustment;
use App\Actions\Ledger\RecordPayment;
use App\Actions\Ledger\ReverseEntry;
use App\Actions\Sales\RecordSale;
use App\Enums\LedgerType;
use App\Exceptions\BusinessRuleException;
use App\Models\Customer;
use App\Models\LedgerEntry;
use Illuminate\Support\Str;

beforeEach(fn () => $this->s = store());

it('records a payment as a negative ledger entry and lowers the balance', function () {
    $c = $this->s['customer'];
    app(RecordAdjustment::class)->handle($c, $this->s['owner'], 5000, 'رصيد افتتاحي');
    $r = app(RecordPayment::class)->handle($c, $this->s['cashier'], ['amount_minor' => 2000]);

    expect($r['entry']->type)->toBe(LedgerType::Payment)
        ->and($r['entry']->amount_minor)->toBe(-2000)
        ->and($c->balanceMinor())->toBe(3000);
});

it('converts a USD payment at the given rate and keeps the snapshot', function () {
    $c = $this->s['customer'];
    $e = app(RecordPayment::class)->handle($c, $this->s['cashier'], ['amount_minor' => 1000, 'currency' => 'USD', 'exchange_rate' => '3.62'])['entry'];

    expect($e->amount_minor)->toBe(-3620)
        ->and($e->foreign_amount_minor)->toBe(1000)
        ->and((string) $e->exchange_rate)->toStartWith('3.62');
    expect(fn () => app(RecordPayment::class)->handle($c, $this->s['cashier'], ['amount_minor' => 1000, 'currency' => 'USD']))
        ->toThrow(BusinessRuleException::class);
});

it('rejects zero or negative payments', function () {
    expect(fn () => app(RecordPayment::class)->handle($this->s['customer'], $this->s['cashier'], ['amount_minor' => 0]))
        ->toThrow(BusinessRuleException::class);
});

it('is idempotent on the payment client_uuid', function () {
    $uuid = (string) Str::uuid();
    $a = app(RecordPayment::class)->handle($this->s['customer'], $this->s['cashier'], ['amount_minor' => 500, 'client_uuid' => $uuid]);
    $b = app(RecordPayment::class)->handle($this->s['customer'], $this->s['cashier'], ['amount_minor' => 500, 'client_uuid' => $uuid]);

    expect($b['duplicate'])->toBeTrue()->and($b['entry']->id)->toBe($a['entry']->id)
        ->and(LedgerEntry::count())->toBe(1);
});

it('requires a note for adjustments and a non-zero amount', function () {
    expect(fn () => app(RecordAdjustment::class)->handle($this->s['customer'], $this->s['owner'], 100, '  '))->toThrow(BusinessRuleException::class)
        ->and(fn () => app(RecordAdjustment::class)->handle($this->s['customer'], $this->s['owner'], 0, 'x'))->toThrow(BusinessRuleException::class);
});

it('never edits or deletes an entry: corrections are reversing entries', function () {
    $e = app(RecordAdjustment::class)->handle($this->s['customer'], $this->s['owner'], 4000, 'خطأ إدخال');

    expect(fn () => $e->update(['amount_minor' => 1]))->toThrow(LogicException::class)
        ->and(fn () => $e->delete())->toThrow(LogicException::class);

    $e = $e->fresh();
    $rev = app(ReverseEntry::class)->handle($e, $this->s['owner'], 'تصحيح');
    expect($rev->amount_minor)->toBe(-4000)->and($rev->reverses_id)->toBe($e->id)
        ->and($this->s['customer']->balanceMinor())->toBe(0)
        ->and(LedgerEntry::count())->toBe(2);
});

it('cannot reverse an entry twice nor reverse a reversal', function () {
    $e = app(RecordAdjustment::class)->handle($this->s['customer'], $this->s['owner'], 4000, 'x');
    $rev = app(ReverseEntry::class)->handle($e, $this->s['owner'], 'y');

    expect(fn () => app(ReverseEntry::class)->handle($e->fresh(), $this->s['owner'], 'again'))->toThrow(BusinessRuleException::class)
        ->and(fn () => app(ReverseEntry::class)->handle($rev, $this->s['owner'], 'z'))->toThrow(BusinessRuleException::class);
});

it('keeps balance = Σ entries for random sequences of sales, payments, adjustments and reversals (property test)', function () {
    $s = $this->s;
    $customers = Customer::factory()->count(5)->create(['shop_id' => $s['shop']->id, 'credit_limit_minor' => null]);
    mt_srand(42);
    $expected = array_fill_keys($customers->pluck('id')->all(), 0);
    $entries = [];
    for ($i = 0; $i < 150; $i++) {
        $c = $customers->random();
        switch (mt_rand(1, 4)) {
            case 1: // credit sale
                $sale = app(RecordSale::class)->handle($s['cashier'], salePayload([[$s['milk'], mt_rand(1, 3)]], ['payment_method' => 'debt', 'customer_id' => $c->id]))['sale'];
                $expected[$c->id] += $sale->debt_minor;
                $entries[] = $sale->debtEntry;
                break;
            case 2: // payment
                $amt = mt_rand(1, 3000);
                $entries[] = app(RecordPayment::class)->handle($c, $s['cashier'], ['amount_minor' => $amt])['entry'];
                $expected[$c->id] -= $amt;
                break;
            case 3: // adjustment ±
                $amt = mt_rand(-2000, 2000) ?: 1;
                $entries[] = app(RecordAdjustment::class)->handle($c, $s['owner'], $amt, 'adj');
                $expected[$c->id] += $amt;
                break;
            case 4: // reverse a random earlier entry if possible
                $candidates = array_values(array_filter($entries, fn ($e) => $e && $e->reverses_id === null && ! LedgerEntry::where('reverses_id', $e->id)->exists()));
                if ($candidates) {
                    $e = $candidates[array_rand($candidates)];
                    app(ReverseEntry::class)->handle($e, $s['owner'], 'rev');
                    $expected[$e->customer_id] -= $e->amount_minor;
                }
        }
    }
    foreach ($customers as $c) {
        $sum = (int) LedgerEntry::where('customer_id', $c->id)->sum('amount_minor');
        expect($c->balanceMinor())->toBe($expected[$c->id])->toBe($sum)
            ->and((int) Customer::query()->withBalance()->find($c->id)->balance_minor)->toBe($sum);
    }
});
