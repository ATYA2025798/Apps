<?php

namespace App\Policies;

use App\Policies\Concerns\StaffPolicy;

/** Sources and lines: admin writes, accountant reads. */
class PowerSourcePolicy extends StaffPolicy
{
}
