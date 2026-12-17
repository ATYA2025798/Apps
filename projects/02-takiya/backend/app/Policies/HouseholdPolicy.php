<?php

namespace App\Policies;

/** Admins and kitchen managers manage Household records; only admins delete. */
class HouseholdPolicy extends StaffPolicy {}
