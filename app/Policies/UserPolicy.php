<?php

namespace App\Policies;

use App\Models\User;

/**
 * Who may manage user accounts (users.manage), with the self-protection rules.
 */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('users.manage');
    }

    public function create(User $user): bool
    {
        return $user->can('users.manage');
    }

    public function update(User $user, User $model): bool
    {
        return $user->can('users.manage');
    }

    /**
     * Activate or deactivate. Nobody can deactivate their own account.
     */
    public function toggleActive(User $user, User $model): bool
    {
        return $user->can('users.manage') && ! $user->is($model);
    }

    public function resetPassword(User $user, User $model): bool
    {
        return $user->can('users.manage');
    }
}
