<?php

namespace App\Policies;

/** Admins and kitchen managers manage CookingBatch records; only admins delete. */
class CookingBatchPolicy extends StaffPolicy {}
