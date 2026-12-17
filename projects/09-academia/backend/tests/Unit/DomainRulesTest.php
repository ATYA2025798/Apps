<?php

use App\Domain\Attendance\AttendanceRate;
use App\Domain\Certificates\Eligibility;
use App\Domain\Grades\FinalGrade;
use App\Domain\Payments\InstallmentSplitter;
use App\Domain\Schedule\ScheduleExpander;

describe('attendance rate', function () {
    it('is attended / held sessions as a percentage', function () {
        expect(AttendanceRate::percent(15, 20))->toBe(75.0)
            ->and(AttendanceRate::percent(2, 3))->toBe(66.67)
            ->and(AttendanceRate::percent(0, 0))->toBe(0.0)
            ->and(AttendanceRate::percent(5, 4))->toBe(100.0);
    });
});

describe('final grade', function () {
    it('weights each assessment by its weight and max score', function () {
        expect(FinalGrade::percent([
            ['weight' => 30, 'max' => 100, 'score' => 80],
            ['weight' => 30, 'max' => 50, 'score' => 25],
            ['weight' => 40, 'max' => 100, 'score' => 90],
        ]))->toBe(75.0); // 24 + 15 + 36
    });

    it('counts a missing score as zero and clamps out-of-range scores', function () {
        expect(FinalGrade::percent([['weight' => 50, 'max' => 100, 'score' => null], ['weight' => 50, 'max' => 100, 'score' => 150]]))->toBe(50.0);
    });

    it('is null when the group has no assessments', function () {
        expect(FinalGrade::percent([]))->toBeNull()
            ->and(FinalGrade::percent([['weight' => 0, 'max' => 100, 'score' => 10]]))->toBeNull();
    });
});

describe('schedule expander', function () {
    it('lists the dates of the selected weekdays inclusively', function () {
        // 2026-12-19 is a Saturday (ISO 6)
        expect(ScheduleExpander::dates('2026-12-19', '2026-12-31', [6, 3]))
            ->toBe(['2026-12-19', '2026-12-23', '2026-12-26', '2026-12-30']);
    });

    it('ignores invalid days and empty ranges', function () {
        expect(ScheduleExpander::dates('2026-12-19', '2026-12-25', [0, 9]))->toBe([])
            ->and(ScheduleExpander::dates('2026-12-25', '2026-12-19', [6]))->toBe([]);
    });
});

describe('installment splitter', function () {
    it('splits into whole units with the remainder on the first installment, monthly', function () {
        $rows = InstallmentSplitter::split(100050, 3, '2026-01-31');
        expect(array_column($rows, 'amount_minor'))->toBe([33450, 33300, 33300])
            ->and(array_sum(array_column($rows, 'amount_minor')))->toBe(100050)
            ->and(array_column($rows, 'due_date'))->toBe(['2026-01-31', '2026-02-28', '2026-03-31']);
    });

    it('returns a single installment for full payment', function () {
        expect(InstallmentSplitter::split(45000, 1, '2026-12-19'))->toBe([['sequence' => 1, 'amount_minor' => 45000, 'due_date' => '2026-12-19']]);
    });

    it('rejects a zero count', function () {
        InstallmentSplitter::split(1000, 0, '2026-12-19');
    })->throws(InvalidArgumentException::class);
});

describe('certificate eligibility', function () {
    it('is eligible when attendance, grade and payment all pass', function () {
        $e = Eligibility::evaluate(80, 75, 70, 60, true);
        expect($e->eligible())->toBeTrue()->and($e->reasons)->toBe([]);
    });

    it('lists every failed condition', function () {
        expect(Eligibility::evaluate(70, 75, 50, 60, false)->reasons)->toBe(['attendance', 'grade', 'payment']);
    });

    it('treats the minimum as inclusive and ignores grade when there are no assessments', function () {
        expect(Eligibility::evaluate(75, 75, 60, 60, true)->eligible())->toBeTrue()
            ->and(Eligibility::evaluate(90, 75, null, 60, true)->eligible())->toBeTrue();
    });

    it('blocks a second certificate and dropped students', function () {
        expect(Eligibility::evaluate(90, 75, 90, 60, true, hasActiveCertificate: true)->reasons)->toBe(['already_issued'])
            ->and(Eligibility::evaluate(90, 75, 90, 60, true, dropped: true)->reasons)->toBe(['dropped']);
    });
});
