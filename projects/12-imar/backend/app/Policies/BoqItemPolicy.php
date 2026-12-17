<?php

namespace App\Policies;

use App\Models\AssessmentItem;
use App\Models\BoqItem;
use App\Models\User;

class BoqItemPolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->dashboard($user);
    }

    public function view(User $user, BoqItem $item): bool
    {
        return $this->dashboard($user);
    }

    public function create(User $user): bool
    {
        return $this->admin($user);
    }

    public function update(User $user, BoqItem $item): bool
    {
        return $this->admin($user);
    }

    /** Items used in an assessment are deactivated, not deleted. */
    public function delete(User $user, BoqItem $item): bool
    {
        return $this->admin($user) && ! AssessmentItem::query()->where('boq_item_id', $item->id)->exists();
    }
}
