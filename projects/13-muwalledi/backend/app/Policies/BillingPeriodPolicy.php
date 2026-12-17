<?php

namespace App\Policies;

use App\Policies\Concerns\StaffPolicy;

/** The accountant opens and issues billing periods. */
class BillingPeriodPolicy extends StaffPolicy
{
    protected function writers(): array
    {
        return ['admin', 'accountant'];
    }
}
