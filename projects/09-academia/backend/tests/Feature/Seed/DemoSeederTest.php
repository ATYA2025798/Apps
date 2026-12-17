<?php

use App\Models\Certificate;
use App\Models\Enrollment;
use App\Models\Installment;
use Database\Seeders\AcademiaDemoSeeder;

it('E2E: seeds no payment, enrollment or certificate dated in the future', function () {
    // Found in the E2E run: a receipt RC-2027-… paid on 2027-01-09 existed on 2026-12-17, and enrollments dated 2027-01-10.
    $this->seed(AcademiaDemoSeeder::class);
    expect(Installment::where('paid_at', '>', now())->count())->toBe(0)
        ->and(Enrollment::where('enrolled_at', '>', now())->count())->toBe(0)
        ->and(Certificate::where('issued_at', '>', now())->count())->toBe(0)
        ->and(Installment::where('receipt_no', 'like', 'RC-2027-%')->count())->toBe(0);
});
