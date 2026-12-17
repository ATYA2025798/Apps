<?php

use App\Actions\Ledger\RecordAdjustment;
use App\Actions\Sales\RecordSale;
use App\Models\CashSession;
use App\Models\Category;
use App\Models\Customer;
use App\Models\ExchangeRate;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\User;

beforeEach(fn () => $this->s = store());

it('lets the owner manage everything in his shop', function () {
    $o = $this->s['owner'];
    foreach ([Product::class, Category::class, Customer::class, Supplier::class, Purchase::class, ExchangeRate::class, User::class] as $m) {
        expect($o->can('viewAny', $m))->toBeTrue()->and($o->can('create', $m))->toBeTrue();
    }
    expect($o->can('update', $this->s['milk']))->toBeTrue()
        ->and($o->can('viewCost', Product::class))->toBeTrue()
        ->and($o->can('view-reports'))->toBeTrue();
    expect($o->canAccessPanel(filament()->getPanel('admin')))->toBeTrue();
});

it('limits the cashier to selling, customers and his own drawer', function () {
    $c = $this->s['cashier'];
    expect($c->can('viewAny', Product::class))->toBeTrue()
        ->and($c->can('view', $this->s['milk']))->toBeTrue()
        ->and($c->can('update', $this->s['milk']))->toBeFalse()
        ->and($c->can('create', Product::class))->toBeFalse()
        ->and($c->can('viewCost', Product::class))->toBeFalse()
        ->and($c->can('adjustStock', $this->s['milk']))->toBeFalse()
        ->and($c->can('create', Sale::class))->toBeTrue()
        ->and($c->can('create', Customer::class))->toBeTrue()
        ->and($c->can('update', $this->s['customer']))->toBeFalse()
        ->and($c->can('recordPayment', $this->s['customer']))->toBeTrue()
        ->and($c->can('adjust', $this->s['customer']))->toBeFalse()
        ->and($c->can('viewAny', Purchase::class))->toBeFalse()
        ->and($c->can('viewAny', Supplier::class))->toBeFalse()
        ->and($c->can('viewAny', User::class))->toBeFalse()
        ->and($c->can('viewAny', ExchangeRate::class))->toBeFalse()
        ->and($c->can('create', CashSession::class))->toBeTrue()
        ->and($c->can('view-reports'))->toBeFalse()
        ->and($c->canAccessPanel(filament()->getPanel('admin')))->toBeFalse();
});

it('isolates shops: an owner has no rights on another shop\'s records', function () {
    $other = store();
    $o = $this->s['owner'];
    foreach ([$other['milk'], $other['customer']] as $record) {
        expect($o->can('view', $record))->toBeFalse()->and($o->can('update', $record))->toBeFalse()->and($o->can('delete', $record))->toBeFalse();
    }
    expect($o->can('view', $other['owner']))->toBeFalse();
});

it('never allows editing or deleting sales, ledger entries or purchases', function () {
    $sale = app(RecordSale::class)->handle($this->s['cashier'], salePayload([[$this->s['milk'], 1]], ['payment_method' => 'debt', 'customer_id' => $this->s['customer']->id]))['sale'];
    $entry = $sale->debtEntry;
    $o = $this->s['owner'];

    expect($o->can('update', $sale))->toBeFalse()->and($o->can('delete', $sale))->toBeFalse()
        ->and($o->can('update', $entry))->toBeFalse()->and($o->can('delete', $entry))->toBeFalse()
        ->and($o->can('reverse', $entry))->toBeTrue()
        ->and($this->s['cashier']->can('reverse', $entry))->toBeFalse()
        ->and($o->can('review', $sale))->toBeTrue()
        ->and($this->s['cashier']->can('review', $sale))->toBeFalse();
});

it('only lets the cashier see his own receipts and sessions', function () {
    $mine = app(RecordSale::class)->handle($this->s['cashier'], salePayload([[$this->s['milk'], 1]]))['sale'];
    $other = cashier($this->s['shop']);
    $theirs = app(RecordSale::class)->handle($other, salePayload([[$this->s['milk'], 1]]))['sale'];

    expect($this->s['cashier']->can('view', $mine))->toBeTrue()
        ->and($this->s['cashier']->can('view', $theirs))->toBeFalse()
        ->and($this->s['owner']->can('view', $theirs))->toBeTrue();
});

it('refuses to delete a customer who has ledger history, or the owner himself', function () {
    $fresh = customer($this->s['shop']);
    app(RecordAdjustment::class)->handle($this->s['customer'], $this->s['owner'], 100, 'x');

    expect($this->s['owner']->can('delete', $fresh))->toBeTrue()
        ->and($this->s['owner']->can('delete', $this->s['customer']))->toBeFalse()
        ->and($this->s['owner']->can('delete', $this->s['owner']))->toBeFalse()
        ->and($this->s['owner']->can('delete', $this->s['cashier']))->toBeTrue();
});
