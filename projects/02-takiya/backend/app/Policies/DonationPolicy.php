<?php

namespace App\Policies;

/** Admins and kitchen managers manage Donation records; only admins delete. */
class DonationPolicy extends StaffPolicy {}
