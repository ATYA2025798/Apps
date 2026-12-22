<?php

use App\Enums\TicketStatus as S;

/** Acceptance: "الانتقال بين الحالات محكوم (state machine) مع اختبارات للانتقالات غير المسموحة". */
$allowed = [
    'received' => ['diagnosing', 'cannot_repair'],
    'diagnosing' => ['waiting_approval', 'cannot_repair'],
    'waiting_approval' => ['approved', 'rejected_by_customer'],
    'approved' => ['waiting_parts', 'repairing'],
    'waiting_parts' => ['repairing', 'cannot_repair'],
    'repairing' => ['testing', 'waiting_parts', 'diagnosing', 'cannot_repair'],   // second fault → new quote
    'testing' => ['ready', 'repairing'],
    'ready' => ['delivered', 'repairing'],   // tried at the counter: not fixed
    'delivered' => [],
    'rejected_by_customer' => ['delivered', 'diagnosing'],
    'cannot_repair' => ['delivered', 'diagnosing'],
];

it('allows exactly the transitions of the spec', function () use ($allowed) {
    foreach (S::cases() as $from) {
        expect(array_map(fn (S $s) => $s->value, $from->next()))->toEqualCanonicalizing($allowed[$from->value]);
    }
});

it('refuses every transition that is not listed', function () use ($allowed) {
    $refused = 0;
    foreach (S::cases() as $from) {
        foreach (S::cases() as $to) {
            if (! in_array($to->value, $allowed[$from->value], true)) {
                expect($from->canMoveTo($to))->toBeFalse("{$from->value} → {$to->value} must be refused");
                $refused++;
            }
        }
    }
    expect($refused)->toBe(121 - 22);
});

it('never lets a technician approve, reject or hand over', function () {
    foreach (S::cases() as $from) {
        foreach ([S::Approved, S::RejectedByCustomer, S::Delivered] as $to) {
            expect($from->technicianMayMoveTo($to))->toBeFalse();
        }
    }
    expect(S::Repairing->technicianMayMoveTo(S::Testing))->toBeTrue()
        ->and(S::Testing->technicianMayMoveTo(S::Ready))->toBeTrue();
});

it('treats only delivered as closed and offers WhatsApp whenever the customer must act', function () {
    expect(S::Delivered->isOpen())->toBeFalse()
        ->and(S::open())->toHaveCount(10)
        ->and(collect(S::cases())->filter->notifiesCustomer()->map->value->values()->all())->toBe(['waiting_approval', 'ready', 'rejected_by_customer', 'cannot_repair']);
});

it('maps every status to a tracking step and a brand colour', function () {
    foreach (S::cases() as $s) {
        expect($s->step())->toBeBetween(1, 6)->and($s->hex())->toMatch('/^#[0-9A-F]{6}$/');
    }
});
