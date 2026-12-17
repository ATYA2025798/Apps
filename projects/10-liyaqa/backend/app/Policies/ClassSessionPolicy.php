<?php

namespace App\Policies;

class ClassSessionPolicy extends StaffPolicy
{
    protected array $receptionWrites = ['update'];
}
