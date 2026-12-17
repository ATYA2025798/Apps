<?php

namespace App\Policies;

class BookingPolicy extends StaffPolicy
{
    protected array $receptionWrites = ['create', 'update'];
}
