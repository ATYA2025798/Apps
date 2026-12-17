<?php

use App\Domain\Queue\QueueEntry;
use App\Domain\Queue\QueueOrder;
use Carbon\CarbonImmutable;

// Acceptance criterion §8: the merge algorithm is covered by tests (appointments + walk-ins + lateness).

function t(string $hm): CarbonImmutable
{
    return CarbonImmutable::parse('2026-12-19 '.$hm, 'Asia/Gaza');
}

function order(array $entries, int $n = 2, string $now = '09:00', int $avg = 10, int $since = 0): array
{
    return QueueOrder::order($entries, $n, 15, $avg, t($now), $since);
}

it('orders appointment holders by appointment time, not arrival', function () {
    $e = [
        QueueEntry::appointment(1, t('09:30'), t('08:50')),
        QueueEntry::appointment(2, t('09:00'), t('08:55')),
        QueueEntry::appointment(3, t('09:15'), t('08:40')),
    ];
    expect(order($e))->toBe([2, 3, 1]);
});

it('orders walk-ins by arrival time', function () {
    $e = [QueueEntry::walkIn(5, t('08:50')), QueueEntry::walkIn(4, t('08:40')), QueueEntry::walkIn(6, t('08:45'))];
    expect(order($e))->toBe([4, 6, 5]);
});

it('inserts one walk-in after every N appointments (N = 2)', function () {
    $e = [
        QueueEntry::appointment(1, t('09:00'), t('08:50')),
        QueueEntry::appointment(2, t('09:10'), t('08:50')),
        QueueEntry::appointment(3, t('09:20'), t('08:50')),
        QueueEntry::appointment(4, t('09:30'), t('08:50')),
        QueueEntry::walkIn(10, t('08:30')),
        QueueEntry::walkIn(11, t('08:35')),
    ];
    expect(order($e, n: 2))->toBe([1, 2, 10, 3, 4, 11]);
});

it('respects a configurable N (N = 3)', function () {
    $e = [
        QueueEntry::appointment(1, t('09:00'), t('08:50')),
        QueueEntry::appointment(2, t('09:10'), t('08:50')),
        QueueEntry::appointment(3, t('09:20'), t('08:50')),
        QueueEntry::appointment(4, t('09:30'), t('08:50')),
        QueueEntry::walkIn(10, t('08:30')),
    ];
    expect(order($e, n: 3))->toBe([1, 2, 3, 10, 4]);
});

it('keeps the 1-in-N rule fair across calls (appointments already called since the last walk-in)', function () {
    $e = [QueueEntry::appointment(1, t('09:00'), t('08:50')), QueueEntry::walkIn(10, t('08:30'))];
    expect(order($e, n: 2, since: 2))->toBe([10, 1])
        ->and(order($e, n: 2, since: 1))->toBe([1, 10]);
});

it('lets a walk-in fill a gap before the next appointment is due', function () {
    // Now 09:00, average visit 10 min, the only appointment is at 10:00 → three walk-ins fit before it.
    $e = [
        QueueEntry::appointment(1, t('10:00'), t('08:55')),
        QueueEntry::walkIn(10, t('08:40')),
        QueueEntry::walkIn(11, t('08:45')),
        QueueEntry::walkIn(12, t('08:50')),
        QueueEntry::walkIn(13, t('08:52')),
        QueueEntry::walkIn(14, t('08:53')),
        QueueEntry::walkIn(15, t('08:54')),
        QueueEntry::walkIn(16, t('08:56')),
    ];
    // clock 09:00 → gap (10:00 ≥ 09:10) walk-in … until clock reaches 09:50: 10:00 < 10:00? no → appointment.
    expect(order($e, avg: 10))->toBe([10, 11, 12, 13, 14, 15, 1, 16]);
});

it('treats an appointment holder who arrives after the grace period as a walk-in (delay)', function () {
    $e = [
        QueueEntry::appointment(1, t('09:00'), t('09:20')), // 20 min late > 15 grace → walk-in by arrival 09:20
        QueueEntry::appointment(2, t('09:10'), t('09:05')),
        QueueEntry::appointment(3, t('09:20'), t('09:10')),
        QueueEntry::walkIn(10, t('09:00')),
    ];
    expect(QueueOrder::isLate($e[0], 15))->toBeTrue()
        ->and(order($e, now: '09:21', avg: 10))->toBe([2, 3, 10, 1]);
});

it('keeps priority for an appointment holder within the grace period', function () {
    $e = [QueueEntry::appointment(1, t('09:00'), t('09:14')), QueueEntry::walkIn(10, t('08:30'))];
    expect(QueueOrder::isLate($e[0], 15))->toBeFalse()
        ->and(order($e, now: '09:14'))->toBe([1, 10]);
});

it('puts promoted tickets first, oldest promotion first', function () {
    $e = [
        QueueEntry::appointment(1, t('09:00'), t('08:50')),
        QueueEntry::walkIn(10, t('08:30'), promotedAt: t('09:05')),
        QueueEntry::appointment(2, t('09:10'), t('08:50'), promotedAt: t('09:01')),
    ];
    expect(order($e, now: '09:06'))->toBe([2, 10, 1]);
});

it('is deterministic and handles empty and walk-in-only queues', function () {
    expect(order([]))->toBe([])
        ->and(order([QueueEntry::walkIn(3, t('08:00')), QueueEntry::walkIn(2, t('08:00'))]))->toBe([2, 3]);
});
