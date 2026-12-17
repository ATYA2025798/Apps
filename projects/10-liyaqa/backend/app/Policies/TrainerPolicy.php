<?php

namespace App\Policies;

class TrainerPolicy extends StaffPolicy
{
    protected array $receptionWrites = [];
}
