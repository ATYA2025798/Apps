<?php

namespace App\Policies;

use App\Policies\Concerns\StaffPolicy;

/** Readings come from the field; the admin may add/correct one from the dashboard. */
class MeterReadingPolicy extends StaffPolicy
{
}
