<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** The credit book is append-only: no edit, no delete — only the owner may post a reversing entry. */
class LedgerEntryPolicy extends ShopPolicy
{
    public function update(User $user, Model $model): bool
    {
        return false;
    }

    public function delete(User $user, Model $model): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function reverse(User $user, Model $model): bool
    {
        return $this->owner($user) && $this->sameShop($user, $model) && $model->getAttribute('reverses_id') === null;
    }
}
