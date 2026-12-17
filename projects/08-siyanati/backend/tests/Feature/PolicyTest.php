<?php

use App\Actions\Billing\IssueInvoice;
use App\Enums\PaymentMethod;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Part;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Warranty;

beforeEach(function () {
    $this->s = shop();
    $this->t = intake(['technician_id' => $this->s['tech']->id, 'lock_type' => 'pin', 'lock_code' => '1111']);
});

it('applies the ticket policy per role', function () {
    [$owner, $rec, $tech, $tech2] = [$this->s['owner'], $this->s['reception'], $this->s['tech'], $this->s['tech2']];
    $t = $this->t;

    expect($owner->can('view', $t))->toBeTrue()->and($rec->can('view', $t))->toBeTrue()
        ->and($tech->can('view', $t))->toBeTrue()->and($tech2->can('view', $t))->toBeFalse()
        ->and($rec->can('create', $t::class))->toBeTrue()->and($tech->can('create', $t::class))->toBeFalse()
        ->and($tech->can('work', $t))->toBeTrue()->and($tech2->can('work', $t))->toBeFalse()
        ->and($rec->can('bill', $t))->toBeTrue()->and($tech->can('bill', $t))->toBeFalse()
        ->and($tech->can('revealLock', $t))->toBeTrue()
        ->and($owner->can('revealLock', $t))->toBeFalse()->and($rec->can('revealLock', $t))->toBeFalse()->and($tech2->can('revealLock', $t))->toBeFalse()
        ->and($owner->can('delete', $t))->toBeTrue()->and($rec->can('delete', $t))->toBeFalse();

    $tech->update(['is_active' => false]);
    expect($tech->fresh()->can('view', $t))->toBeFalse();
});

it('scopes ticket queries: technicians only see their own', function () {
    intake(['technician_id' => $this->s['tech2']->id]);
    intake();
    expect(Ticket::query()->visibleTo($this->s['tech'])->count())->toBe(1)
        ->and(Ticket::query()->visibleTo($this->s['reception'])->count())->toBe(3);
});

it('applies the other policies per role', function () {
    [$owner, $rec, $tech] = [$this->s['owner'], $this->s['reception'], $this->s['tech']];
    $c = Customer::first();
    $p = part();

    expect($rec->can('update', $c))->toBeTrue()->and($tech->can('viewAny', Customer::class))->toBeFalse()
        ->and($rec->can('delete', $c))->toBeFalse()->and($owner->can('delete', $c))->toBeTrue()
        ->and($tech->can('viewAny', Part::class))->toBeTrue()->and($tech->can('update', $p))->toBeFalse()->and($rec->can('update', $p))->toBeTrue()
        ->and($rec->can('viewAny', Invoice::class))->toBeTrue()->and($tech->can('viewAny', Invoice::class))->toBeFalse()
        ->and($owner->can('create', Invoice::class))->toBeFalse()
        ->and($rec->can('viewAny', Warranty::class))->toBeTrue()->and($owner->can('create', Warranty::class))->toBeFalse()
        ->and($owner->can('viewAny', User::class))->toBeTrue()->and($rec->can('viewAny', User::class))->toBeFalse()
        ->and($owner->can('delete', $owner))->toBeFalse()->and($owner->can('delete', $rec))->toBeTrue();
});

it('locks paid invoices against edits', function () {
    app(IssueInvoice::class)->handle($this->t, 1000, 0, 1000, PaymentMethod::Cash);
    expect($this->s['reception']->can('update', $this->t->invoice()->first()))->toBeFalse();
});
