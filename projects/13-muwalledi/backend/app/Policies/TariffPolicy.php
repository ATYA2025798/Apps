<?php

namespace App\Policies;

use App\Policies\Concerns\StaffPolicy;

/** Tariffs are the owner's decision (admin); accountant reads. */
class TariffPolicy extends StaffPolicy
{
}
