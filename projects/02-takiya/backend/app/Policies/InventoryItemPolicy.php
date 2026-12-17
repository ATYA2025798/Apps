<?php

namespace App\Policies;

/** Admins and kitchen managers manage InventoryItem records; only admins delete. */
class InventoryItemPolicy extends StaffPolicy {}
