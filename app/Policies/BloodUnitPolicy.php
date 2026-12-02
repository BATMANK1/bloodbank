<?php

namespace App\Policies;

use App\Models\BloodUnit;
use App\Models\User;

/**
 * Inventory: inventory.view to see units and stock, inventory.manage to
 * discard units and change their storage location.
 */
class BloodUnitPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('inventory.view');
    }

    public function view(User $user, BloodUnit $bloodUnit): bool
    {
        return $user->can('inventory.view');
    }

    public function update(User $user, BloodUnit $bloodUnit): bool
    {
        return $user->can('inventory.manage');
    }

    /**
     * Only units that are not final (issued, expired, discarded) can be discarded.
     */
    public function discard(User $user, BloodUnit $bloodUnit): bool
    {
        return $user->can('inventory.manage') && ! $bloodUnit->status->isFinal();
    }
}
