<?php

namespace App\Policies;

use App\Models\User;

/**
 * Base for dashboard entities: admin can do everything; reception reads, and writes what $receptionWrites lists.
 * Trainers and members never use the dashboard (their API access is checked per endpoint).
 */
abstract class StaffPolicy
{
    /** @var list<string> abilities reception may perform besides viewAny/view */
    protected array $receptionWrites = [];

    public function before(User $user): ?bool
    {
        if (! $user->is_active) {
            return false;
        }

        return $user->isAdmin() ? true : null;
    }

    public function viewAny(User $user): bool
    {
        return $user->isReception();
    }

    public function view(User $user, mixed $model): bool
    {
        return $user->isReception();
    }

    public function create(User $user): bool
    {
        return $this->reception($user, 'create');
    }

    public function update(User $user, mixed $model): bool
    {
        return $this->reception($user, 'update');
    }

    public function delete(User $user, mixed $model): bool
    {
        return $this->reception($user, 'delete');
    }

    public function deleteAny(User $user): bool
    {
        return $this->reception($user, 'delete');
    }

    public function restore(User $user, mixed $model): bool
    {
        return false;
    }

    public function forceDelete(User $user, mixed $model): bool
    {
        return false;
    }

    protected function reception(User $user, string $ability): bool
    {
        return $user->isReception() && in_array($ability, $this->receptionWrites, true);
    }
}
