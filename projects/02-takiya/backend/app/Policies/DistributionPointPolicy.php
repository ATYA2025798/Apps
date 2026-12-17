<?php

namespace App\Policies;

/** Admins and kitchen managers manage DistributionPoint records; only admins delete. */
class DistributionPointPolicy extends StaffPolicy {}
