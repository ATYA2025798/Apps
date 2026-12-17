<?php

namespace App\Policies;

use App\Models\Invoice;
use App\Models\User;

/** Invoices are created through IssueInvoice (ticket page), never from an empty form; never deleted. */
class InvoicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && ($user->isFrontDesk());
    }

    public function view(User $user, Invoice $record): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->is_active && (false);
    }

    /** Unpaid invoices can be revised by the front desk; paid ones are locked. */
    public function update(User $user, Invoice $record): bool
    {
        return $user->is_active && $user->isFrontDesk() && ! $record->isPaid();
    }

    public function delete(User $user, Invoice $record): bool
    {
        return $user->is_active && (false);
    }

    public function deleteAny(User $user): bool
    {
        return $user->is_active && (false);
    }
}
