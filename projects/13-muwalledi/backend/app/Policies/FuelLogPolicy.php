<?php

namespace App\Policies;

use App\Policies\Concerns\StaffPolicy;


class FuelLogPolicy extends StaffPolicy
{
    protected function writers(): array
    {
        return ['admin', 'accountant'];
    }
}
