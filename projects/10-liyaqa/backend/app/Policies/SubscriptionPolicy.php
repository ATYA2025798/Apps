<?php

namespace App\Policies;

class SubscriptionPolicy extends StaffPolicy
{
    protected array $receptionWrites = ['create', 'update'];
}
