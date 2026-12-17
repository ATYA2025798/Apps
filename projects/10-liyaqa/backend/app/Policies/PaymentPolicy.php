<?php

namespace App\Policies;

class PaymentPolicy extends StaffPolicy
{
    protected array $receptionWrites = ['create'];
}
