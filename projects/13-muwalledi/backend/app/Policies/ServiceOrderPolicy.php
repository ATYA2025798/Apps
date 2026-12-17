<?php

namespace App\Policies;

use App\Policies\Concerns\StaffPolicy;

/** Approving a disconnect/reconnect is the admin's decision. */
class ServiceOrderPolicy extends StaffPolicy
{
}
