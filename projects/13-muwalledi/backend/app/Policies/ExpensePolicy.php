<?php

namespace App\Policies;

use App\Policies\Concerns\StaffPolicy;


class ExpensePolicy extends StaffPolicy
{
    protected function writers(): array
    {
        return ['admin', 'accountant'];
    }
}
