<?php

namespace App\Policies;

use App\Models\Room;
use App\Models\User;

class RoomPolicy
{
    use Concerns;

    public function viewAny(User $user): bool
    {
        return $this->office($user);
    }

    public function view(User $user, Room $model): bool
    {
        return $this->office($user);
    }

    public function create(User $user): bool
    {
        return $this->admin($user);
    }

    public function update(User $user, Room $model): bool
    {
        return $this->admin($user);
    }

    public function delete(User $user, Room $model): bool
    {
        return $this->admin($user);
    }
}
